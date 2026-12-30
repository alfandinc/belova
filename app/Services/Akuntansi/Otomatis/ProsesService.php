<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Proses;
use App\Models\Akuntansi\TutupKasir;
use App\Models\User;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\KasService;
use App\Services\Akuntansi\Tolak;
use App\Services\Akuntansi\TutupKasirService;
use App\Services\Akuntansi\Uang;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Goes over every transaction since the books started: the safety net under Pemicu, and the source of Perlu Dicek. */
class ProsesService
{
    private const POTONG = 200;

    public function __construct(private JurnalService $jurnal, private KasService $kas, private TutupKasirService $tutupKasir)
    {
    }

    /**
     * @param bool $coba only report, write nothing
     * @return array{diperiksa: int, dibuat: int, dibalik: int, gagal: int, masalah: string[]}
     */
    public function semua(bool $coba = false, bool $ikutPemetaan = false, ?User $user = null): array
    {
        $ringkas = ['diperiksa' => 0, 'dibuat' => 0, 'dibalik' => 0, 'gagal' => 0, 'masalah' => []];
        Tolak::jika(!(int) DB::selectOne("SELECT GET_LOCK('akuntansi_proses', 0) AS dapat")->dapat, 'Proses jurnal sedang berjalan. Tunggu sebentar, lalu muat ulang halaman.');
        $proses = null;
        try {
            $proses = $coba ? null : Proses::create(['mulai' => now(), 'user_id' => $user?->id]);
            $selaras = new Selaras($this->jurnal, $ikutPemetaan);
            foreach (['invoice' => $this->invoice(...), 'paket' => $this->paket(...)] as $type => $cari) {
                foreach ($cari($selaras->peta()->mulai())->chunk(self::POTONG) as $ids) {
                    $ringkas['diperiksa'] += $ids->count();
                    foreach ($selaras->periksa($type, $ids->values()->all()) as $id => $perlu) {
                        if ($coba) {
                            $ringkas['dibuat'] += $perlu['dibuat'];
                            $ringkas['dibalik'] += $perlu['dibalik'];
                            array_push($ringkas['masalah'], ...array_values(array_map(fn ($kode, $pesan) => Cek::JENIS[$kode][0] . ': ' . $pesan, array_keys($perlu['masalah']), $perlu['masalah'])));
                            continue;
                        }
                        try {
                            foreach ($selaras->sumber($type, $id) as $k => $n) {
                                $ringkas[$k] += $n;
                            }
                        } catch (\Throwable $e) {
                            $ringkas['gagal']++;
                            Pemicu::gagal($type, $id, $e);
                        }
                    }
                }
            }
            $this->pengingat($selaras->peta()->mulai(), $coba, $ringkas['masalah']);
            $proses?->update(['selesai' => now()] + array_diff_key($ringkas, ['masalah' => 1]));
        } catch (\Throwable $e) {
            $proses?->update(['galat' => mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        } finally {
            DB::selectOne("SELECT RELEASE_LOCK('akuntansi_proses') AS lepas");
        }

        return $ringkas;
    }

    /** Invoices with anything that belongs in the books, or with journals or open issues already. */
    private function invoice(?string $mulai): Collection
    {
        if (!$mulai) {
            return collect();
        }

        return DB::table('finance_invoices')->where('transaction_date', '>=', $mulai)->pluck('id')
            ->concat(DB::table('finance_transactions')->where('tanggal', '>=', $mulai)->whereNotNull('invoice_id')->distinct()->pluck('invoice_id'))
            ->concat(DB::table('finance_retur_pembelian')->whereRaw('COALESCE(processed_date, created_at) >= ?', [$mulai])->where('status', 'approved')->pluck('invoice_id'))
            ->concat($this->sudahAda('invoice'))->unique()->sort()->values();
    }

    private function paket(?string $mulai): Collection
    {
        if (!$mulai) {
            return collect();
        }

        return DB::table('erm_multi_visit_usages as u')->join('finance_invoices as i', 'i.visitation_id', '=', 'u.first_visitation_id')->where('i.transaction_date', '>=', $mulai)->pluck('u.id')
            ->concat(DB::table('erm_riwayat_tindakan')->whereNotNull('multi_visit_usage_id')->where('tanggal_tindakan', '>=', $mulai)->distinct()->pluck('multi_visit_usage_id'))
            ->concat($this->sudahAda('paket'))->unique()->sort()->values();
    }

    private function sudahAda(string $type): Collection
    {
        return Jurnal::where('sumber_type', $type)->whereNotNull('sumber_aktif')->distinct()->pluck('sumber_id')
            ->concat(Cek::where('sumber_type', $type)->whereNull('selesai_at')->where('kode', '!=', 'bulan_tertutup')->pluck('sumber_id'));
    }

    /** Reminders that do not belong to one invoice. */
    private function pengingat(?string $mulai, bool $coba, array &$pesan): void
    {
        if (!$mulai) {
            return;
        }
        $unit = DB::table('akuntansi_unit')->whereNotNull('klinik_id')->pluck('badan_usaha_id', 'klinik_id');
        $ada = [];

        $lepas = DB::table('finance_transactions as t')->leftJoin('erm_visitations as v', 'v.id', '=', 't.visitation_id')->whereNull('t.invoice_id')->where('t.tanggal', '>=', $mulai)
            ->get(['t.id', 't.jumlah', 't.jenis_transaksi', 't.metode_bayar', 't.deskripsi', 'v.klinik_id', DB::raw(Revenue::cutoffDateSql('t.tanggal', 't.visitation_id') . ' as hari')]);
        foreach ($lepas as $t) {
            $ada['transaksi_lepas']['transaksi'][$t->id] = ['Uang ' . ($t->jenis_transaksi === 'out' ? 'keluar' : 'masuk') . ' ' . Uang::rupiah((int) round($t->jumlah * 100)) . " ({$t->metode_bayar}) " . Carbon::parse($t->hari)->format('d/m/Y')
                . ' tidak punya invoice: ' . ($t->deskripsi ?: '-') . '. Catat lewat Kas Masuk/Keluar, lalu Admin menandainya Diterima.', $unit[$t->klinik_id] ?? null, $t->hari];
        }

        $piutang = DB::table('finance_piutangs as p')->leftJoin('erm_visitations as v', 'v.id', '=', 'p.visitation_id')->whereNull('p.invoice_id')->where('p.paid_amount', '>', 0)->where('p.payment_date', '>=', $mulai)
            ->get(['p.id', 'p.paid_amount', 'p.payment_date', 'v.klinik_id']);
        foreach ($piutang as $p) {
            $hari = substr($p->payment_date, 0, 10);
            $ada['piutang_lepas']['piutang'][$p->id] = ['Piutang tanpa invoice dibayar ' . Uang::rupiah((int) round($p->paid_amount * 100)) . ' pada ' . Carbon::parse($hari)->format('d/m/Y') . '. Uangnya tidak ada di catatan kas; catat lewat Kas Masuk.', $unit[$p->klinik_id] ?? null, $hari];
        }

        foreach ($this->kas->belumCair() as $c) {
            if ($c['hari'] && $c['sen'] > 0 && $c['hari'] < now()->subDays(7)->toDateString()) {
                $ada['belum_cair']['cair'][crc32("{$c['badan_usaha_id']}|{$c['akun_id']}|{$c['unit_id']}|{$c['kunci']}")] = ["{$c['label']} " . Uang::rupiah($c['sen']) . ' belum dicatat cair.', $c['badan_usaha_id'], $c['hari']];
            }
        }

        foreach ($this->tutupKasir->laci() as $kas) {
            $hari = $this->tutupKasir->belumDihitung($kas);
            if ($hari) {
                $ada['tutup_kasir']['kas'][$kas->id] = ["{$kas->nama}: " . count($hari) . ' hari belum dihitung (' . implode(', ', array_map(fn ($h) => Carbon::parse($h)->format('d/m'), array_slice($hari, -8))) . (count($hari) > 8 ? ', dan sebelumnya' : '') . ').', $kas->badan_usaha_id, end($hari)];
            }
        }

        $lama = DB::table('erm_multi_visit_usages as u')->join('erm_visitations as v', 'v.id', '=', 'u.first_visitation_id')->leftJoin('erm_tindakan as t', 't.id', '=', 'u.tindakan_id')->leftJoin('erm_pasiens as p', 'p.id', '=', 'u.pasien_id')
            ->whereColumn('u.used', '<', 'u.total')->where('v.status_kunjungan', '!=', \App\Models\ERM\Visitation::STATUS_DIBATALKAN)
            ->whereRaw('(SELECT MAX(r.tanggal_tindakan) FROM erm_riwayat_tindakan r WHERE r.multi_visit_usage_id = u.id) < ?', [now()->subYear()->toDateString()])
            ->get(['u.id', 'u.used', 'u.total', 't.nama', 'p.nama as pasien', 'v.klinik_id']);
        foreach ($lama as $l) {
            $ada['paket_lama']['paket_lama'][$l->id] = ["Paket {$l->nama} milik {$l->pasien}: " . ($l->total - $l->used) . " dari {$l->total} sesi tidak dipakai lebih dari 12 bulan.", $unit[$l->klinik_id] ?? null, null];
        }

        foreach (['transaksi_lepas' => 'transaksi', 'piutang_lepas' => 'piutang', 'belum_cair' => 'cair', 'tutup_kasir' => 'kas', 'paket_lama' => 'paket_lama'] as $kode => $type) {
            $isi = $ada[$kode][$type] ?? [];
            foreach ($isi as $id => [$teks, $bu, $tanggal]) {
                $coba ? $pesan[] = Cek::JENIS[$kode][0] . ': ' . $teks : Cek::catat($kode, $type, $id, $teks, $bu, $tanggal);
            }
            if (!$coba) {
                Cek::where('kode', $kode)->whereNull('selesai_at')->whereNotIn('sumber_id', array_keys($isi))->update(['selesai_at' => now()]);
            }
        }
    }
}
