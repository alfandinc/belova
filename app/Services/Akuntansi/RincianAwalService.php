<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\RincianAwal;
use App\Models\Akuntansi\Riwayat;
use App\Models\ERM\Visitation;
use App\Models\User;
use App\Services\Akuntansi\Otomatis\Peta;
use App\Services\Akuntansi\Otomatis\PerhitunganPaket;
use App\Support\Akuntansi\KunciPemetaan;
use App\Support\Dashboard\Revenue;
use Illuminate\Support\Facades\DB;

/** What the opening balance of the receivables and packages is made of: unpaid invoices and unused sessions on the start date. */
class RincianAwalService
{
    public function __construct(private PemetaanService $pemetaan, private SaldoAwalService $saldoAwal)
    {
    }

    /** @return array{piutang: array, paket: array, banding: array, tanpa_invoice: int, disimpan: ?string} amounts in cents */
    public function hitung(BadanUsaha $bu): array
    {
        $piutang = $this->piutang($bu);
        $paket = $this->paket($bu);
        $jurnal = $this->saldoAwal->aktif($bu);
        $buku = $jurnal ? $jurnal->baris()->get()->groupBy('akun_id')->map(fn ($b) => $b->sum(fn ($x) => Uang::sen($x->debit) - Uang::sen($x->kredit))) : collect();

        $total = [];
        foreach ($piutang as $p) {
            $total[$p['akun_id']] = ($total[$p['akun_id']] ?? 0) + $p['nilai'];
        }
        $dimuka = $this->pemetaan->cari('paket_dimuka', '', $bu->id);
        if ($dimuka) {
            $total[$dimuka->id] = -array_sum(array_column($paket, 'nilai'));
        }
        $awal = array_filter(array_merge(array_keys($total), array_column($this->pilihan($bu), 'id')));
        $akun = Akun::whereIn('id', $awal)->orderBy('kode')->get();

        return [
            'piutang' => $piutang, 'paket' => $paket, 'pilihan' => $this->pilihan($bu),
            'banding' => $akun->map(fn ($a) => ['akun' => $a->label(), 'rincian' => abs($total[$a->id] ?? 0), 'saldo' => abs($buku[$a->id] ?? 0)])->all(),
            'tanpa_invoice' => (int) round(100 * (float) DB::table('finance_piutangs as p')->join('erm_visitations as v', 'v.id', '=', 'p.visitation_id')->whereIn('v.klinik_id', $this->klinik($bu))
                ->whereNull('p.invoice_id')->where('p.created_at', '<', $bu->tanggal_mulai)->selectRaw('SUM(GREATEST(p.amount - p.paid_amount, 0)) as n')->value('n')),
            'disimpan' => RincianAwal::where('badan_usaha_id', $bu->id)->max('updated_at'),
        ];
    }

    /** @param array<int, int> $akunPiutang invoice id => account picked by Finance */
    public function simpan(BadanUsaha $bu, array $akunPiutang, User $user): int
    {
        return DB::transaction(function () use ($bu, $akunPiutang, $user) {
            BadanUsaha::lockForUpdate()->findOrFail($bu->id);
            $boleh = array_column($this->pilihan($bu), 'id');
            $dimuka = $this->pemetaan->cari('paket_dimuka', '', $bu->id);
            $baris = [];
            foreach ($this->piutang($bu) as $p) {
                $akun = (int) ($akunPiutang[$p['id']] ?? $p['akun_id']);
                Tolak::jika(!in_array($akun, $boleh, true), "{$p['nomor']}: pilih akun piutangnya.");
                $baris[] = ['jenis' => 'piutang', 'sumber_id' => $p['id'], 'akun_id' => $akun, 'nilai' => Uang::desimal($p['nilai'])];
            }
            foreach ($this->paket($bu) as $p) {
                Tolak::jika(!$dimuka, 'Pilih dulu akun "Paket: sesi yang belum dijalani" di tab Pemetaan Akun.');
                $baris[] = ['jenis' => 'paket', 'sumber_id' => $p['id'], 'akun_id' => $dimuka->id, 'nilai' => Uang::desimal($p['nilai'])];
            }
            RincianAwal::where('badan_usaha_id', $bu->id)->delete();
            foreach (array_chunk($baris, 500) as $potong) {
                RincianAwal::insert(array_map(fn ($b) => $b + ['badan_usaha_id' => $bu->id, 'created_at' => now(), 'updated_at' => now()], $potong));
            }
            Riwayat::catat($bu, 'rincian_awal', $user, count($baris) . ' baris');

            return count($baris);
        }, 3);
    }

    /** Unpaid on the start date = unpaid now + what was paid or returned since. */
    private function piutang(BadanUsaha $bu): array
    {
        $mulai = $bu->tanggal_mulai->toDateString();
        $klinik = $this->klinik($bu);
        if (!$klinik) {
            return [];
        }
        $sisa = DB::table('finance_piutangs')->whereNotNull('invoice_id')->groupBy('invoice_id')->selectRaw('invoice_id, SUM(GREATEST(amount - paid_amount, 0)) as sisa');
        $masuk = DB::table('finance_transactions as ft')->whereNotNull('ft.invoice_id')->where('ft.tanggal', '>=', $mulai)->whereRaw(Revenue::cutoffDateSql('ft.tanggal', 'ft.visitation_id') . ' >= ?', [$mulai])
            ->groupBy('ft.invoice_id')->selectRaw('ft.invoice_id, SUM(' . Revenue::cashAmountSql() . ') as masuk');
        $retur = DB::table('finance_retur_pembelian as r')->join('finance_invoices as fi', 'fi.id', '=', 'r.invoice_id')->where('r.status', 'approved')->whereNull('r.deleted_at')
            ->whereRaw(Revenue::returDateSql() . ' >= ?', [$mulai])->groupBy('r.invoice_id')->selectRaw('r.invoice_id, SUM(r.total_amount) as retur');
        $rows = DB::table('finance_invoices as fi')->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')->leftJoin('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')->leftJoin('erm_metode_bayar as mb', 'mb.id', '=', 'v.metode_bayar_id')
            ->leftJoinSub($sisa, 's', 's.invoice_id', '=', 'fi.id')->leftJoinSub($masuk, 'm', 'm.invoice_id', '=', 'fi.id')->leftJoinSub($retur, 'r', 'r.invoice_id', '=', 'fi.id')
            ->whereIn('v.klinik_id', $klinik)->whereNotNull('fi.transaction_date')->whereRaw(Revenue::reportDateSql() . ' < ?', [$mulai])
            ->whereRaw('(s.invoice_id IS NOT NULL OR m.invoice_id IS NOT NULL OR r.invoice_id IS NOT NULL)')->orderBy('fi.transaction_date')
            ->get(['fi.id', 'fi.invoice_number', 'fi.payment_method', 'v.klinik_id', 'p.nama as pasien', 'mb.is_asuransi', DB::raw(Revenue::reportDateSql() . ' as hari'), DB::raw('COALESCE(s.sisa, 0) + COALESCE(m.masuk, 0) + COALESCE(r.retur, 0) as nilai')]);
        $dipilih = RincianAwal::where(['badan_usaha_id' => $bu->id, 'jenis' => 'piutang'])->pluck('akun_id', 'sumber_id');
        $unit = DB::table('akuntansi_unit')->whereIn('klinik_id', $klinik)->pluck('id', 'klinik_id');
        $cache = [];
        $akun = function (string $metode, int $klinikId) use (&$cache, $bu, $unit) {
            return $cache["{$metode}|{$klinikId}"] ??= $this->pemetaan->cari(KunciPemetaan::METODE_BAYAR, $metode, $bu->id, (int) $unit[$klinikId])?->id;
        };

        return $rows->map(fn ($r) => [
            'id' => $r->id, 'nomor' => $r->invoice_number, 'pasien' => (string) $r->pasien, 'tanggal' => $r->hari, 'nilai' => (int) round($r->nilai * 100),
            'akun_id' => $dipilih[$r->id] ?? $akun(str_starts_with((string) $r->payment_method, 'asuransi_') ? $r->payment_method : ($r->is_asuransi ? 'asuransi_inhealth' : 'piutang'), $r->klinik_id),
        ])->filter(fn ($r) => $r['nilai'] > 0)->values()->all();
    }

    private function paket(BadanUsaha $bu): array
    {
        $mulai = $bu->tanggal_mulai->toDateString();
        $klinik = $this->klinik($bu);
        $usage = $klinik ? DB::table('erm_multi_visit_usages as u')->join('erm_visitations as v', 'v.id', '=', 'u.first_visitation_id')->leftJoin('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')
            ->whereIn('v.klinik_id', $klinik)->where('v.status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)->where('v.tanggal_visitation', '<', $mulai)->pluck('p.nama', 'u.id') : collect();
        $hasil = [];
        foreach ($usage->keys()->chunk(500) as $ids) {
            foreach (app(PerhitunganPaket::class, ['peta' => new Peta()])->info($ids->values()->all()) as $id => $p) {
                $dijalani = array_filter($p['sesi'], fn ($s) => $s['tanggal'] < $mulai);
                $nilai = $p['nilai'] - array_sum(array_column($dijalani, 'sen'));
                if ($p['hari'] < $mulai && $nilai > 0) {
                    $hasil[] = ['id' => $id, 'nomor' => $p['nomor'], 'pasien' => (string) $usage[$id], 'nama' => $p['nama'], 'tanggal' => $p['hari'], 'sisa' => $p['total'] - count($dijalani), 'total' => $p['total'], 'nilai' => $nilai];
                }
            }
        }
        usort($hasil, fn ($a, $b) => $a['tanggal'] <=> $b['tanggal']);

        return $hasil;
    }

    /** Receivable accounts Finance can choose between. */
    private function pilihan(BadanUsaha $bu): array
    {
        $akun = [];
        foreach (['piutang' => 'Pasien', 'asuransi_inhealth' => 'Asuransi'] as $metode => $label) {
            if ($a = $this->pemetaan->cari(KunciPemetaan::METODE_BAYAR, $metode, $bu->id)) {
                $akun[$a->id] ??= ['id' => $a->id, 'label' => $a->nama];
            }
        }
        foreach (RincianAwal::where(['badan_usaha_id' => $bu->id, 'jenis' => 'piutang'])->distinct()->pluck('akun_id') as $id) {
            $akun[$id] ??= ['id' => $id, 'label' => Akun::whereKey($id)->value('nama')];
        }

        return array_values($akun);
    }

    /** @return int[] */
    private function klinik(BadanUsaha $bu): array
    {
        return $bu->unit()->whereNotNull('klinik_id')->pluck('klinik_id')->all();
    }
}
