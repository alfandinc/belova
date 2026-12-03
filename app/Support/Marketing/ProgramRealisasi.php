<?php

namespace App\Support\Marketing;

use App\Http\Controllers\EventsController;
use App\Http\Controllers\Marketing\ContentPlanController;
use App\Models\Marketing\ContentPlan;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramTarget;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Realisasi of a program's targets. Automatic metrics are counted inside the program period
 * (up to today) for the program's clinic; manual metrics use what the team typed in.
 * Omset is manual for now (invoices do not record which promo was used).
 */
class ProgramRealisasi
{
    /** Cancelled visit (erm_visitations.status_kunjungan). */
    private const BATAL = 7;

    /** brand value → erm_klinik.id (BCL has no clinic). */
    public static function klinikId(string $brand): ?int
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            $ids = DB::table('erm_klinik')->pluck('id', 'nama');
            foreach (ContentPlanController::brandOptions() as $b) {
                if (isset($ids[$b['title']])) {
                    $map[$b['value']] = (int) $ids[$b['title']];
                }
            }
        }

        return $map[$brand] ?? null;
    }

    /**
     * @return array<int, array{id:int, metrik:string, nama:string, satuan:?string, target:float, realisasi:?float, persen:?int, otomatis:bool, catatan:?string}>
     */
    public static function targets(Program $program): array
    {
        $program->loadMissing('targets', 'links');
        $from = $program->tanggal_mulai->copy()->startOfDay();
        $to = Carbon::today()->min($program->tanggal_selesai->copy()->startOfDay());
        $started = !$from->gt(Carbon::today());
        $klinikId = self::klinikId($program->brand);

        $out = [];
        foreach ($program->targets as $t) {
            $catatan = null;
            if ($t->isOtomatis()) {
                [$value, $catatan] = $started ? self::otomatis($t, $program, $klinikId, $from, $to) : [0.0, 'Program belum dimulai'];
            } else {
                $value = $t->realisasi_manual;
            }
            $out[] = [
                'id' => $t->id,
                'metrik' => $t->metrik,
                'nama' => $t->nama,
                'satuan' => $t->satuan ?: (ProgramTarget::METRIK[$t->metrik][1] ?? null),
                'target' => (float) $t->target,
                'realisasi' => $value,
                'persen' => $value !== null && $t->target > 0 ? (int) round($value / $t->target * 100) : null,
                'otomatis' => $t->isOtomatis(),
                'catatan' => $catatan,
            ];
        }

        return $out;
    }

    /** Average achievement over the targets that have a number (null when none). */
    public static function capaian(array $targets): ?int
    {
        $p = array_values(array_filter(array_column($targets, 'persen'), fn ($v) => $v !== null));

        return $p ? (int) round(array_sum(array_map(fn ($v) => min($v, 100), $p)) / count($p)) : null;
    }

    /** Visits (alias v) of patients whose first non-cancelled visit at this clinic falls inside the period. */
    private static function newPatients(int $klinikId, Carbon $from, Carbon $to)
    {
        return DB::table('erm_visitations as v')
            ->where('v.klinik_id', $klinikId)
            ->where('v.status_kunjungan', '!=', self::BATAL)
            ->whereBetween('v.tanggal_visitation', [$from->toDateString(), $to->toDateString()])
            ->whereNotExists(function ($q) use ($from) {
                $q->select(DB::raw(1))->from('erm_visitations as p')
                    ->whereColumn('p.pasien_id', 'v.pasien_id')
                    ->whereColumn('p.klinik_id', 'v.klinik_id')
                    ->where('p.status_kunjungan', '!=', self::BATAL)
                    ->where('p.tanggal_visitation', '<', $from->toDateString());
            });
    }

    /** Paid invoices (alias i) of this clinic dated inside the period (payment date, else transaction / created date). */
    private static function paidInvoices(int $klinikId, Carbon $from, Carbon $to)
    {
        return DB::table('finance_invoices as i')
            ->join('erm_visitations as iv', 'iv.id', '=', 'i.visitation_id')
            ->where('iv.klinik_id', $klinikId)
            ->where('i.status', 'paid')
            ->whereBetween(DB::raw('DATE(COALESCE(i.payment_date, i.transaction_date, i.created_at))'), [$from->toDateString(), $to->toDateString()]);
    }

    /** @return array{0: ?float, 1: ?string} value + note */
    private static function otomatis(ProgramTarget $target, Program $program, ?int $klinikId, Carbon $from, Carbon $to): array
    {
        $metrik = $target->metrik;
        try {
            switch ($metrik) {
                case 'kunjungan':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data kunjungan'];
                    }

                    return [(float) DB::table('erm_visitations')
                        ->where('klinik_id', $klinikId)
                        ->where('status_kunjungan', '!=', self::BATAL)
                        ->whereBetween('tanggal_visitation', [$from->toDateString(), $to->toDateString()])
                        ->count(), null];

                case 'pasien_baru':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data kunjungan'];
                    }
                    return [(float) self::newPatients($klinikId, $from, $to)->distinct()->count('v.pasien_id'), 'Pasien dengan kunjungan pertama di klinik ini selama periode'];

                case 'pasien_baru_sumber':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data kunjungan'];
                    }
                    // new patients (first visit at this clinic in the period) whose source on the patient record matches
                    return [(float) self::newPatients($klinikId, $from, $to)
                        ->join('erm_pasiens as ps', 'ps.id', '=', 'v.pasien_id')
                        ->where('ps.referral_type', (string) $target->label)
                        ->distinct()->count('v.pasien_id'), 'Sumber diambil dari data pasien saat pendaftaran'];

                case 'followers_ig':
                case 'reach_ig':
                    $accounts = DB::table('marketing_social_accounts')->where('brand', $program->brand)->pluck('id');
                    if ($accounts->isEmpty()) {
                        return [null, 'Akun Instagram unit bisnis ini belum terhubung (Content Plan › Akun Instagram)'];
                    }
                    $stats = DB::table('marketing_social_account_stats')->whereIn('social_account_id', $accounts)
                        ->whereBetween('tanggal', [$from->toDateString(), $to->toDateString()]);
                    $days = (clone $stats)->count();
                    $sum = (float) (clone $stats)->sum($metrik === 'followers_ig' ? 'new_followers' : 'reach');

                    return [$sum, $days ? 'Dari ' . $days . ' hari data insight' . ($metrik === 'reach_ig' ? ' (jumlah reach harian)' : '') : 'Belum ada data insight di periode ini — klik "Update insight" di Content Plan'];

                case 'omset_klinik':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data invoice'];
                    }

                    return [(float) self::paidInvoices($klinikId, $from, $to)
                        ->sum(DB::raw('i.total_amount - COALESCE(i.retur_amount, 0)')), 'Invoice lunas klinik ini selama periode, dikurangi retur'];

                case 'omset_promo':
                case 'item_promo':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data invoice'];
                    }
                    $promoIds = $program->links->where('linkable_type', 'promo')->pluck('linkable_id');
                    if ($promoIds->isEmpty()) {
                        return [0.0, 'Belum ada promo yang ditautkan'];
                    }
                    $items = DB::table('marketing_promo_items')->whereIn('promo_id', $promoIds)->get(['item_type', 'item_id']);
                    $tindakan = $items->where('item_type', 'tindakan')->pluck('item_id')->map(fn ($v) => (int) $v)->all();
                    $obat = $items->where('item_type', 'obat')->pluck('item_id')->map(fn ($v) => (int) $v)->all();
                    if (!$tindakan && !$obat) {
                        return [0.0, 'Promo yang ditautkan belum punya item'];
                    }
                    $q = self::paidInvoices($klinikId, $from, $to)
                        ->join('finance_invoice_items as it', 'it.invoice_id', '=', 'i.id')
                        ->leftJoin('erm_riwayat_tindakan as rt', function ($j) {
                            $j->on('rt.id', '=', 'it.billable_id')->where('it.billable_type', \App\Models\ERM\RiwayatTindakan::class);
                        })
                        ->leftJoin('erm_resepfarmasi as rf', function ($j) {
                            $j->on('rf.id', '=', 'it.billable_id')->where('it.billable_type', \App\Models\ERM\ResepFarmasi::class);
                        })
                        ->where(function ($w) use ($tindakan, $obat) {
                            if ($tindakan) {
                                $w->orWhere(fn ($x) => $x->where('it.billable_type', \App\Models\ERM\Tindakan::class)->whereIn('it.billable_id', $tindakan))
                                    ->orWhereIn('rt.tindakan_id', $tindakan);
                            }
                            if ($obat) {
                                $w->orWhere(fn ($x) => $x->where('it.billable_type', \App\Models\ERM\Obat::class)->whereIn('it.billable_id', $obat))
                                    ->orWhereIn('rf.obat_id', $obat);
                            }
                        });

                    return $metrik === 'omset_promo'
                        ? [(float) $q->sum('it.final_amount'), 'Perkiraan: semua penjualan item promo di klinik ini selama periode (invoice belum mencatat promo yang dipakai)']
                        : [(float) $q->sum('it.quantity'), 'Perkiraan: jumlah item promo yang terjual di klinik ini selama periode'];

                case 'konten_terbit':
                    $total = ContentPlan::where('program_id', $program->id)->where('status', '!=', 'Cancelled')->count();
                    $done = ContentPlan::where('program_id', $program->id)->where('status', 'Published')->count();

                    return [(float) $done, $total ? $done . ' dari ' . $total . ' konten terjadwal' : 'Belum ada konten Content Plan yang ditautkan'];

                case 'pasien_event':
                    $ids = $program->links->where('linkable_type', 'event')->pluck('linkable_id');
                    if ($ids->isEmpty()) {
                        return [0.0, 'Belum ada event yang ditautkan'];
                    }
                    $events = app(EventsController::class);
                    $n = 0;
                    foreach (MarketingEvent::whereIn('id', $ids)->get() as $event) {
                        $n += $events->eventVisitsQuery($event)->count();
                    }

                    return [(float) $n, null];
            }
        } catch (\Throwable $e) {
            report($e);

            return [null, 'Gagal menghitung'];
        }

        return [null, null];
    }
}
