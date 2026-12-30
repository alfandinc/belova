<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\RincianAwal;
use App\Models\Akuntansi\Unit;
use App\Models\Finance\Invoice;
use App\Services\Akuntansi\Uang;
use App\Support\Akuntansi\KunciPemetaan;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The journals an invoice should have: its sale, its payments, its returs and refunds. Every sale goes through the
 * receivable first and the payments lower it, so what is still owed per invoice can always be read from the books.
 * Days and categories are those of the omset report (Revenue). Read only.
 */
class PerhitunganInvoice
{
    private const PENDAPATAN = [
        'tindakan' => 'pendapatan_tindakan', 'obat' => 'pendapatan_obat', 'konsultasi' => 'pendapatan_konsultasi', 'lab' => 'pendapatan_lab', 'lain' => 'pendapatan_lain',
    ];

    /** The total is rounded up at the till, and again for items added later; anything above this is a real difference. */
    private const BATAS_BULAT = 500;

    /** Differences below Rp 1 come from that same rounding. */
    private const ABAIKAN = 100;

    public function __construct(private Peta $peta, private PerhitunganPaket $paket)
    {
    }

    /** @return array<int, Hasil> invoice id => result; an invoice that no longer exists has nothing */
    public function untuk(array $ids): array
    {
        $hasil = [];
        foreach ($ids as $id) {
            $hasil[$id] = new Hasil();
        }
        $mulaiAwal = $this->peta->mulai();
        if (!$ids || !$mulaiAwal) {
            return $hasil;
        }

        $invoice = DB::table('finance_invoices as fi')->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->leftJoin('erm_metode_bayar as mb', 'mb.id', '=', 'v.metode_bayar_id')->whereIn('fi.id', $ids)
            ->get(['fi.id', 'fi.invoice_number', 'fi.visitation_id', 'fi.subtotal', 'fi.discount', 'fi.tax', 'fi.total_amount', 'fi.amount_paid', 'fi.change_amount',
                'fi.payment_method', 'fi.transaction_date', 'v.klinik_id', 'mb.is_asuransi', 'mb.nama as metode_pasien', DB::raw(Revenue::reportDateSql('fi') . ' as hari')]);
        $item = DB::table('finance_invoice_items as fii')->whereIn('fii.invoice_id', $ids)
            ->get(['fii.id', 'fii.invoice_id', 'fii.quantity', 'fii.unit_price', 'fii.final_amount', DB::raw(Revenue::categorySql('fii') . ' as kategori')])->groupBy('invoice_id');
        $kas = DB::table('finance_transactions as ft')->whereIn('ft.invoice_id', $ids)->orderBy('ft.id')
            ->get(['ft.id', 'ft.invoice_id', 'ft.jumlah', 'ft.jenis_transaksi', 'ft.metode_bayar', 'ft.deskripsi', DB::raw(Revenue::cutoffDateSql('ft.tanggal', 'ft.visitation_id') . ' as hari')])->groupBy('invoice_id');
        $retur = DB::table('finance_retur_pembelian as r')->join('finance_invoices as fi', 'fi.id', '=', 'r.invoice_id')->whereIn('r.invoice_id', $ids)
            ->where('r.status', 'approved')->whereNull('r.deleted_at')->orderBy('r.id')
            ->get(['r.id', 'r.invoice_id', 'r.retur_number', 'r.total_amount', DB::raw(Revenue::returDateSql() . ' as hari')])->groupBy('invoice_id');
        $piutang = DB::table('finance_piutangs')->whereIn('invoice_id', $ids)->groupBy('invoice_id')
            ->selectRaw('invoice_id, SUM(GREATEST(amount - paid_amount, 0)) as sisa')->pluck('sisa', 'invoice_id');
        $log = DB::table('finance_invoice_edit_logs')->whereIn('invoice_id', $ids)->where('old_values', 'like', '%transaction_date%')->orderBy('id')->get(['invoice_id', 'old_values'])->groupBy('invoice_id');
        $akunJual = $this->akunPiutangTercatat($ids);
        $paketRetur = $this->paketDiretur($retur->flatten(1)->pluck('id')->all());
        $diterima = Cek::where('sumber_type', 'invoice')->whereIn('sumber_id', $ids)->whereNotNull('diterima_at')->get(['sumber_id', 'kode'])->groupBy('sumber_id');

        foreach ($invoice as $i) {
            $h = $hasil[$i->id];
            $h->diterima = $diterima->get($i->id, collect())->pluck('kode')->all();
            $barisKas = $kas->get($i->id, collect());
            $barisRetur = $retur->get($i->id, collect());
            $hariTerakhir = max(array_filter([$i->transaction_date ? $i->hari : null, $barisKas->max('hari'), $barisRetur->max('hari')]) ?: [null]);
            if (!$hariTerakhir || $hariTerakhir < $mulaiAwal) {
                continue;
            }
            $unit = $this->peta->unitKlinik->get($i->klinik_id);
            if (!$unit) {
                $h->masalah('unit', "Invoice {$i->invoice_number}: kliniknya belum menjadi unit di Pengaturan > Badan Usaha.", null, $hariTerakhir);
                continue;
            }
            $bu = $this->peta->badanUsaha->get($unit->badan_usaha_id);
            $mulai = $bu->tanggal_mulai->toDateString();
            if ($hariTerakhir < $mulai) {
                continue;
            }

            $piutangAkun = isset($akunJual[$i->id]) ? $akunJual[$i->id] : $this->akunPiutang($i, $unit, $h);
            $dijual = $i->transaction_date && $i->hari >= $mulai;
            if ($dijual) {
                $this->penjualan($i, $item->get($i->id, collect()), $unit, $bu, $piutangAkun, $h);
                $this->pernahDijual($i, $log->get($i->id, collect()), $mulai, $h);
            }
            $this->pembayaran($i, $barisKas->filter(fn ($k) => $k->hari >= $mulai), $unit, $bu, $piutangAkun, $h);
            foreach ($barisRetur as $r) {
                if ($r->hari >= $mulai) {
                    $this->retur($i, $r, $paketRetur[$r->id] ?? 0, $unit, $bu, $piutangAkun, $h);
                }
            }
            if ($dijual) {
                $this->cocokkan($i, $barisKas, $barisRetur, (float) ($piutang[$i->id] ?? 0), $bu, $h);
            }
            if ($h->menahan()) {
                $h->rencana = [];
            }
        }

        return $hasil;
    }

    private function penjualan(object $i, $item, Unit $unit, BadanUsaha $bu, ?Akun $piutang, Hasil $h): void
    {
        $total = self::sen($i->total_amount);
        $kotor = array_fill_keys(array_keys(self::PENDAPATAN), 0);
        $bersih = 0;
        foreach ($item as $it) {
            $final = self::sen($it->final_amount);
            $kotor[$it->kategori] += max($final, (int) round((float) $it->unit_price * (float) $it->quantity * 100));
            $bersih += $final;
        }
        $pajak = self::sen($i->tax);
        $bulat = $total - ($bersih - self::sen($i->discount) + $pajak);
        if (abs($bulat) > self::BATAS_BULAT) {
            $h->masalah('total', "Invoice {$i->invoice_number}: total " . Uang::rupiah($total) . ', tetapi menurut itemnya ' . Uang::rupiah($total - $bulat) . '. Periksa lewat Edit Invoice.', $bu->id, $i->hari);

            return;
        }
        $potongan = array_sum($kotor) - $bersih + self::sen($i->discount);
        $kotor['lain'] += $bulat;
        if ($total === 0 && !array_filter($kotor)) {
            return; // free session, nothing was sold
        }

        $baris = $piutang ? [Hasil::baris($piutang->id, $unit->id, $total)] : [];
        if ($potongan) {
            $akun = $this->peta->wajib('potongan_penjualan', '', $unit, $h, $i->hari);
            $baris[] = Hasil::baris($akun->id ?? 0, $unit->id, $potongan);
        }
        foreach (array_filter($kotor) as $kategori => $sen) {
            $akun = $this->peta->wajib(self::PENDAPATAN[$kategori], '', $unit, $h, $i->hari);
            $baris[] = Hasil::baris($akun->id ?? 0, $unit->id, -$sen);
        }
        if ($pajak) {
            $akun = $this->peta->wajib('ppn_keluaran', '', $unit, $h, $i->hari);
            $baris[] = Hasil::baris($akun->id ?? 0, $unit->id, -$pajak);
            if (!$bu->is_pkp) {
                $h->masalah('ppn', "Invoice {$i->invoice_number} memungut PPN " . Uang::rupiah($pajak) . ", padahal {$bu->nama} bukan PKP.", $bu->id, $i->hari);
            }
        }
        $h->tambah("jual:{$i->id}", $bu->id, $i->hari, "Penjualan {$i->invoice_number}", $i->invoice_number, ['jual', $total, $potongan, $kotor, $pajak], $baris);
    }

    /** One journal per day and method: what came in less the change, and separately what was handed back. */
    private function pembayaran(object $i, $kas, Unit $unit, BadanUsaha $bu, ?Akun $piutang, Hasil $h): void
    {
        $grup = [];
        foreach ($kas as $k) {
            $keluar = strtolower((string) $k->jenis_transaksi) === 'out';
            $kembalian = $keluar && str_starts_with((string) $k->deskripsi, 'Kembalian');
            $metode = strtolower(trim((string) $k->metode_bayar)) ?: 'cash';
            $jenis = $keluar && !$kembalian ? 'kembali' : 'bayar';
            $grup["{$jenis}|{$k->hari}|{$metode}"] = ($grup["{$jenis}|{$k->hari}|{$metode}"] ?? 0) + ($keluar ? -1 : 1) * self::sen($k->jumlah);
        }
        foreach ($grup as $kunci => $sen) {
            [$jenis, $hari, $metode] = explode('|', $kunci);
            if ($sen === 0) {
                continue;
            }
            $label = Invoice::PAYMENT_METHODS[$metode] ?? $metode;
            $akun = $this->peta->wajib(KunciPemetaan::METODE_BAYAR, $metode, $unit, $h, $hari);
            if (str_starts_with($metode, 'asuransi_')) {
                $h->masalah('asuransi_lunas', "Invoice {$i->invoice_number} ditandai dibayar {$label} " . Uang::rupiah(abs($sen)) . '. Uang dari asuransi dicatat lewat Kas Masuk saat diterima.', $bu->id, $hari);
            }
            if (!$akun || !$piutang || $akun->id === $piutang->id) {
                continue; // not mapped (reported), or paid "by" the receivable itself
            }

            $teks = ($jenis === 'kembali' ? 'Pengembalian ' : 'Pembayaran ') . "{$i->invoice_number} ({$label})";
            $nama = "{$jenis}:{$i->id}:{$hari}:" . mb_substr($metode, 0, 40);
            $pemilik = $akun->kasBank && $akun->kasBank->badan_usaha_id !== $bu->id ? $this->peta->badanUsaha->get($akun->kasBank->badan_usaha_id) : null;
            if (!$pemilik) {
                $h->tambah($nama, $bu->id, $hari, $teks, $i->invoice_number, [$jenis, $sen], [
                    // the note is what a payout ("Pencairan") is matched on
                    Hasil::baris($akun->id, $unit->id, $sen, $akun->kategori === 'piutang' ? self::kunciCair($metode, $hari) : null), Hasil::baris($piutang->id, $unit->id, -$sen),
                ]);
                continue;
            }

            // The money is in another company's account: it owes this company
            $punya = $this->peta->akunBu('piutang_antar', $bu->id);
            $utang = $this->peta->akunBu('hutang_antar', $pemilik->id);
            if (!$punya || !$utang) {
                $h->masalah('pemetaan', 'Akun piutang atau hutang antar perusahaan belum dipetakan.', $bu->id, $hari);
                continue;
            }
            if ($hari < $pemilik->tanggal_mulai->toDateString()) {
                $h->masalah('pemetaan', "{$akun->nama} milik {$pemilik->nama}, yang pembukuannya baru mulai " . $pemilik->tanggal_mulai->format('d/m/Y') . '.', $bu->id, $hari);
                continue;
            }
            $h->tambah($nama, $bu->id, $hari, "{$teks}, masuk ke {$akun->nama} milik {$pemilik->nama}", $i->invoice_number, [$jenis, $sen], [
                Hasil::baris($punya->id, $unit->id, $sen), Hasil::baris($piutang->id, $unit->id, -$sen),
            ], ['bu' => $pemilik->id, 'baris' => [Hasil::baris($akun->id, null, $sen), Hasil::baris($utang->id, null, -$sen)]]);
        }
    }

    /** $sisaPaket: value of the package sessions that end with this retur; that debt goes first, only the rest is a sales return. */
    private function retur(object $i, object $r, int $sisaPaket, Unit $unit, BadanUsaha $bu, ?Akun $piutang, Hasil $h): void
    {
        $total = self::sen($r->total_amount);
        if (($total === 0 && $sisaPaket === 0) || !$piutang) {
            return;
        }
        $baris = [Hasil::baris($piutang->id, $unit->id, -$total)];
        if ($sisaPaket) {
            $akun = $this->peta->wajib('paket_dimuka', '', $unit, $h, $r->hari);
            $baris[] = Hasil::baris($akun->id ?? 0, $unit->id, $sisaPaket);
        }
        if ($total > $sisaPaket) {
            $akun = $this->peta->wajib('retur_penjualan', '', $unit, $h, $r->hari);
            $baris[] = Hasil::baris($akun->id ?? 0, $unit->id, $total - $sisaPaket);
        } elseif ($total < $sisaPaket) { // the part the clinic keeps
            $akun = $this->peta->wajib('pendapatan_lain', '', $unit, $h, $r->hari);
            $baris[] = Hasil::baris($akun->id ?? 0, $unit->id, $total - $sisaPaket);
        }
        $h->tambah("retur:{$r->id}", $bu->id, $r->hari, "Retur {$r->retur_number} dari {$i->invoice_number}", $i->invoice_number, ['retur', $total, $sisaPaket], $baris);
    }

    /** What the invoice, its kas rows and the Piutang page say about the same money. */
    private function cocokkan(object $i, $kas, $retur, float $sisaPiutang, BadanUsaha $bu, Hasil $h): void
    {
        $bersih = $dikembalikan = $kelebihan = 0;
        foreach ($kas as $k) {
            $sen = self::sen($k->jumlah);
            if (strtolower((string) $k->jenis_transaksi) !== 'out') {
                $bersih += $sen;
            } elseif (str_starts_with((string) $k->deskripsi, 'Kembalian')) {
                $bersih -= $sen;
            } else {
                $dikembalikan += $sen;
                $kelebihan += str_starts_with((string) $k->deskripsi, 'Pengembalian kelebihan bayar') ? $sen : 0;
            }
        }
        $sisa = self::sen($i->total_amount) - self::sen($retur->sum('total_amount')) - $bersih + $dikembalikan;
        if ($sisa < -self::ABAIKAN) {
            $h->masalah('kelebihan', "Invoice {$i->invoice_number}: pasien membayar lebih " . Uang::rupiah(-$sisa) . ' dan belum dikembalikan (Edit Invoice > Konfirmasi Pengembalian).', $bu->id, $i->hari);

            return;
        }
        $menurutInvoice = self::sen($i->amount_paid) - self::sen($i->change_amount);
        if (abs($menurutInvoice - ($bersih - $kelebihan)) > self::ABAIKAN) {
            $h->masalah('uang_beda', "Invoice {$i->invoice_number}: dibayar " . Uang::rupiah($menurutInvoice) . ' menurut invoice, tetapi ' . Uang::rupiah($bersih - $kelebihan) . ' menurut catatan kas. Yang dibukukan catatan kas.', $bu->id, $i->hari);
        }
        if (abs(max(0, $sisa) - self::sen($sisaPiutang)) > self::ABAIKAN) {
            $h->masalah('piutang_beda', "Invoice {$i->invoice_number}: sisa tagihan " . Uang::rupiah(max(0, $sisa)) . ' menurut buku, ' . Uang::rupiah(self::sen($sisaPiutang)) . ' menurut halaman Piutang.', $bu->id, $i->hari);
        }
    }

    /** A sale from before the books started that came back with a new date (Batal Bayar and paid again, or its date was moved). */
    private function pernahDijual(object $i, $log, string $mulai, Hasil $h): void
    {
        foreach ($log as $l) {
            $lama = json_decode((string) $l->old_values, true)['transaction_date'] ?? null;
            $hari = $lama ? Carbon::parse($lama)->setTimezone(config('app.timezone')) : null;
            if ($hari && $hari->toDateString() < $mulai) {
                $h->masalah('jual_ulang', "Invoice {$i->invoice_number} semula bertanggal " . $hari->format('d/m/Y') . ', sebelum pembukuan dimulai. Mungkin sudah masuk Saldo Awal. Terima bila memang penjualan baru, atau kembalikan tanggalnya di Laporan Omset.', $this->peta->unitKlinik->get($i->klinik_id)->badan_usaha_id, $i->hari);

                return;
            }
        }
    }

    /**
     * The receivable an invoice was booked on. Asked from the books first: once it is paid off, the invoice carries
     * the method of the payment and no longer shows it was asuransi.
     * @return array<int, Akun>
     */
    private function akunPiutangTercatat(array $ids): array
    {
        $jual = DB::table('akuntansi_jurnal as j')->join('akuntansi_jurnal_baris as b', 'b.jurnal_id', '=', 'j.id')->join('akuntansi_akun as a', 'a.id', '=', 'b.akun_id')
            ->whereIn('j.sumber_aktif', array_map(fn ($id) => "jual:{$id}", $ids))->where('a.kategori', 'piutang')->pluck('b.akun_id', 'j.sumber_id');
        $awal = RincianAwal::where('jenis', 'piutang')->whereIn('sumber_id', $ids)->pluck('akun_id', 'sumber_id');
        $akun = Akun::whereIn('id', $jual->merge($awal)->unique()->values())->get()->keyBy('id');

        return $jual->union($awal)->map(fn ($id) => $akun[$id])->all();
    }

    private function akunPiutang(object $i, Unit $unit, Hasil $h): ?Akun
    {
        $metode = strtolower((string) $i->payment_method);
        if (!str_starts_with($metode, 'asuransi_')) {
            $metode = 'piutang';
            if ($i->is_asuransi && DB::table('finance_piutangs')->where('invoice_id', $i->id)->exists()) {
                // already paid off before it reached the books: go by how the patient was registered
                $nama = preg_replace('/[^a-z]/', '', strtolower((string) $i->metode_pasien));
                $metode = isset(Invoice::PAYMENT_METHODS["asuransi_{$nama}"]) ? "asuransi_{$nama}" : 'asuransi_inhealth';
            }
        }

        return $this->peta->wajib(KunciPemetaan::METODE_BAYAR, $metode, $unit, $h, $i->hari ?? now()->toDateString());
    }

    /** Unused package value that ends with a retur. @return array<int, int> retur id => cents */
    private function paketDiretur(array $returIds): array
    {
        if (!$returIds) {
            return [];
        }
        $baris = DB::table('finance_retur_pembelian_items as ri')->join('finance_invoice_items as ii', 'ii.id', '=', 'ri.invoice_item_id')
            ->join('erm_riwayat_tindakan as rt', 'rt.id', '=', 'ii.billable_id')->whereIn('ri.retur_pembelian_id', $returIds)
            ->where('ii.billable_type', 'like', '%RiwayatTindakan')->whereNotNull('rt.multi_visit_usage_id')->orderBy('ri.retur_pembelian_id')
            ->get(['ri.retur_pembelian_id', 'ri.invoice_item_id', 'ri.quantity_returned', 'ii.quantity', 'rt.multi_visit_usage_id']);
        $info = $this->paket->info($baris->pluck('multi_visit_usage_id')->unique()->values()->all());
        $hasil = $sudah = [];
        foreach ($baris as $b) {
            $p = $info[$b->multi_visit_usage_id] ?? null;
            if (!$p || $p['item_id'] !== $b->invoice_item_id) {
                continue; // the line of a free session
            }
            $sebelum = $sudah[$b->invoice_item_id] ?? 0;
            $sudah[$b->invoice_item_id] = $sebelum + (float) $b->quantity_returned;
            if ($sebelum < (float) $b->quantity && $sudah[$b->invoice_item_id] >= (float) $b->quantity) {
                $hasil[$b->retur_pembelian_id] = ($hasil[$b->retur_pembelian_id] ?? 0) + $p['nilai'] - array_sum(array_column($p['sesi'], 'sen'));
            }
        }

        return $hasil;
    }

    /** Names the money of one method and day while it waits to be paid out, e.g. "edc_bca 2027-01-05". */
    public static function kunciCair(string $metode, string $hari): string
    {
        return "{$metode} {$hari}";
    }

    private static function sen(mixed $nilai): int
    {
        return (int) round((float) $nilai * 100);
    }
}
