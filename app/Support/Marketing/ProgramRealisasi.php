<?php

namespace App\Support\Marketing;

use App\Http\Controllers\EventsController;
use App\Http\Controllers\Marketing\ContentPlanController;
use App\Models\Marketing\ContentPlan;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramTarget;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Realisasi of a program's targets. Automatic metrics are counted inside the program period
 * (up to today) for the program's clinic; manual metrics use what the team typed in.
 * Promo sales come from the promo noted on the invoice lines (CampaignHasil).
 */
class ProgramRealisasi
{
    /** Cancelled visit (erm_visitations.status_kunjungan). */
    private const BATAL = 7;

    /** Revenue::byKategoriItem per klinik + period, shared by the omset rows of one request. */
    private static array $omsetMemo = [];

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
        $program->loadMissing('targets');

        return self::rows($program->targets, RealisasiScope::forProgram($program));
    }

    /**
     * Realisasi rows for any set of targets over a scope (program, campaign or one item).
     *
     * @param iterable<ProgramTarget> $targets
     */
    public static function rows(iterable $targets, RealisasiScope $scope): array
    {
        $started = $scope->started();

        $out = [];
        foreach ($targets as $t) {
            $catatan = null;
            if ($t->isOtomatis()) {
                [$value, $catatan] = $started ? self::otomatis($t, $scope) : [0.0, 'Periode belum dimulai'];
            } else {
                $value = $t->realisasi_manual;
            }
            $out[] = [
                'id' => $t->id,
                'metrik' => $t->metrik,
                'label' => $t->label,
                'tujuan' => $t->tujuan,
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
    public static function paidInvoices(int $klinikId, Carbon $from, Carbon $to)
    {
        return DB::table('finance_invoices as i')
            ->join('erm_visitations as iv', 'iv.id', '=', 'i.visitation_id')
            ->where('iv.klinik_id', $klinikId)
            ->where('i.status', 'paid')
            ->whereBetween(DB::raw('DATE(COALESCE(i.payment_date, i.transaction_date, i.created_at))'), [$from->toDateString(), $to->toDateString()]);
    }

    /** Patients of the event(s) whose event visit is their first non-cancelled visit at that clinic. */
    private static function eventNewPatients(array $eventIds): array
    {
        if (!$eventIds) {
            return [0.0, 'Belum ada event yang ditautkan'];
        }
        $events = app(EventsController::class);
        $ids = [];
        foreach (MarketingEvent::whereIn('id', $eventIds)->get() as $event) {
            $ids = array_merge($ids, $events->eventVisitsQuery($event)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))->from('erm_visitations as p')
                        ->whereColumn('p.pasien_id', 'erm_visitations.pasien_id')
                        ->whereColumn('p.klinik_id', 'erm_visitations.klinik_id')
                        ->where('p.status_kunjungan', '!=', self::BATAL)
                        ->whereColumn('p.tanggal_visitation', '<', 'erm_visitations.tanggal_visitation');
                })
                ->pluck('pasien_id')->all());
        }

        return [(float) count(array_unique($ids)), 'Pasien event yang belum pernah berkunjung ke klinik sebelumnya'];
    }

    /** @return array{0: ?float, 1: ?string} value + note */
    private static function otomatis(ProgramTarget $target, RealisasiScope $s): array
    {
        $metrik = $target->metrik;
        $klinikId = $s->klinikId;
        $from = $s->from;
        $to = $s->to;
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
                    if ($s->itemType === 'event') {
                        return self::eventNewPatients($s->eventIds);
                    }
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
                    $accounts = DB::table('marketing_social_accounts')->where('brand', $s->brand)->pluck('id');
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

                    $label = (string) $target->label;
                    // older rows: a layanan (jenis kunjungan) in the label counts only invoices of that kind of visit
                    if (ctype_digit($label)) {
                        $q = self::paidInvoices($klinikId, $from, $to)->where('iv.jenis_kunjungan', (int) $label);

                        return [(float) $q->sum(DB::raw('i.total_amount - COALESCE(i.retur_amount, 0)')),
                            'Invoice lunas klinik ini selama periode, dikurangi retur · layanan ' . \App\Models\ERM\Visitation::typeLabel($label)];
                    }

                    // item category of the invoice lines (same split as the dashboard Sumber Omset); empty = every item
                    $key = $label !== '' && isset(Revenue::KATEGORI_ITEM[$label]) ? $label : 'semua';
                    $memo = $klinikId . '|' . $from->toDateString() . '|' . $to->toDateString();
                    self::$omsetMemo[$memo] ??= Revenue::byKategoriItem($from, $to, $klinikId);

                    return [self::$omsetMemo[$memo][$key],
                        'Omset invoice klinik ini selama periode, dikurangi retur' . ($key !== 'semua' ? ' · hanya item ' . Revenue::KATEGORI_ITEM[$key] : '')];

                case 'omset_promo':
                case 'item_promo':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data invoice'];
                    }
                    $promoIds = collect($s->promoIds);
                    if ($promoIds->isEmpty()) {
                        return [0.0, 'Belum ada promo yang ditautkan'];
                    }
                    [$q, $kira] = CampaignHasil::promoLines($klinikId, $promoIds->all(), $from, $to);
                    $catatan = $kira ? 'Sebagian perkiraan: invoice lama belum mencatat promonya, jadi dihitung dari penjualan item promo'
                        : 'Dari invoice lunas yang memakai promo ini selama periode';

                    return $metrik === 'omset_promo'
                        ? [(float) $q->sum(DB::raw(CampaignHasil::omsetSql())), $catatan . ', dikurangi retur']
                        : [(float) $q->sum('it.quantity'), $catatan];

                case 'konten_terbit':
                    $total = ContentPlan::whereIn('id', $s->kontenIds ?: [0])->where('status', '!=', 'Cancelled')->count();
                    $done = ContentPlan::whereIn('id', $s->kontenIds ?: [0])->where('status', 'Published')->count();

                    return [(float) $done, $total ? $done . ' dari ' . $total . ' konten terjadwal' : 'Belum ada konten Content Plan yang ditautkan'];

                case 'pasien_event':
                    $ids = collect($s->eventIds);
                    if ($ids->isEmpty()) {
                        return [0.0, 'Belum ada event yang ditautkan'];
                    }
                    $events = app(EventsController::class);
                    $n = 0;
                    foreach (MarketingEvent::whereIn('id', $ids)->get() as $event) {
                        $n += $events->eventVisitsQuery($event)->count();
                    }

                    return [(float) $n, null];

                case 'retensi':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data kunjungan'];
                    }
                    // patients seen in the 12 months before the period; how many came back during it
                    $base = DB::table('erm_visitations')
                        ->where('klinik_id', $klinikId)->where('status_kunjungan', '!=', self::BATAL)
                        ->whereBetween('tanggal_visitation', [$from->copy()->subYear()->toDateString(), $from->copy()->subDay()->toDateString()])
                        ->distinct()->pluck('pasien_id');
                    if ($base->isEmpty()) {
                        return [null, 'Belum ada pasien lama di 12 bulan sebelumnya'];
                    }
                    $back = 0;
                    foreach ($base->chunk(1000) as $chunk) {
                        $back += DB::table('erm_visitations')
                            ->where('klinik_id', $klinikId)->where('status_kunjungan', '!=', self::BATAL)
                            ->whereBetween('tanggal_visitation', [$from->toDateString(), $to->toDateString()])
                            ->whereIn('pasien_id', $chunk->all())
                            ->distinct()->count('pasien_id');
                    }

                    return [round($back / $base->count() * 100, 1), $back . ' dari ' . $base->count() . ' pasien lama (12 bulan sebelum periode) kembali'];

                case 'omset_produk':
                case 'item_produk':
                    if (!$klinikId) {
                        return [null, 'Unit bisnis ini tidak punya data invoice'];
                    }
                    $q = self::paidInvoices($klinikId, $from, $to)
                        ->join('finance_invoice_items as it', 'it.invoice_id', '=', 'i.id')
                        ->whereIn('it.billable_type', [\App\Models\ERM\Obat::class, \App\Models\ERM\ResepFarmasi::class]);

                    return $metrik === 'omset_produk'
                        ? [(float) $q->sum('it.final_amount'), 'Item obat / produk di invoice lunas klinik ini selama periode (sebelum retur)']
                        : [(float) $q->sum('it.quantity'), 'Jumlah obat / produk di invoice lunas klinik ini selama periode'];

                case 'reach_konten':
                case 'views_konten':
                case 'likes_konten':
                    if (!$s->kontenIds) {
                        return [0.0, 'Belum ada konten yang ditautkan'];
                    }
                    $col = ['reach_konten' => 'reach', 'views_konten' => 'views', 'likes_konten' => 'likes'][$metrik];
                    $q = DB::table('marketing_content_insights')->whereIn('content_plan_id', $s->kontenIds);
                    $n = (clone $q)->distinct()->count('content_plan_id');

                    return [(float) $q->sum($col), $n ? 'Dari insight ' . $n . ' konten' : 'Belum ada data insight'];
            }
        } catch (\Throwable $e) {
            report($e);

            return [null, 'Gagal menghitung'];
        }

        return [null, null];
    }
}
