<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\KasBank;
use App\Services\Akuntansi\Otomatis\Pemicu;
use App\Services\Akuntansi\PemetaanService;
use App\Services\Akuntansi\Uang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Transactions as the kasir pages write them, and short ways to read the books. */
abstract class TransaksiTestCase extends AkuntansiTestCase
{
    protected KasBank $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bank = $this->kasBank($this->bu, 'Bank Satu');
        $this->petakan(['metode_bayar|cash' => $this->kas->akun_id, 'metode_bayar|transfer' => $this->bank->akun_id]);
    }

    /** @param array<string, int> $isi "key|reference" => account id */
    protected function petakan(array $isi, ?int $bu = null, int $unit = 0): void
    {
        app(PemetaanService::class)->simpan($bu ?? $this->bu->id, $unit, collect($isi)->map(function ($akun, $k) {
            [$kunci, $rujukan] = explode('|', $k . '|');

            return ['kunci' => $kunci, 'rujukan' => $rujukan, 'akun_id' => $akun];
        })->values()->all(), $this->user);
    }

    protected function kunjungan(string $tanggal, ?int $klinikId = null, array $ganti = []): string
    {
        $id = 'TES' . Str::upper(Str::random(12));
        DB::table('erm_visitations')->insert($ganti + [
            'id' => $id, 'klinik_id' => $klinikId ?? $this->klinik->klinik_id, 'tanggal_visitation' => substr($tanggal, 0, 10), 'status_kunjungan' => 2, 'created_at' => $tanggal, 'updated_at' => $tanggal,
        ]);

        return $id;
    }

    /**
     * An invoice with one line per item: [category type, price, final].
     * @param array<int, array{0: string, 1: float, 2?: float}> $item
     */
    protected function invoice(string $waktu, array $item, array $ganti = [], ?string $kunjungan = null): int
    {
        $bersih = array_sum(array_map(fn ($i) => $i[2] ?? $i[1], $item));
        $isi = $ganti + ['subtotal' => $bersih, 'discount' => 0, 'tax' => 0, 'payment_method' => 'cash'];
        $total = $isi['total_amount'] ?? $bersih - $isi['discount'] + $isi['tax'];
        $id = DB::table('finance_invoices')->insertGetId($isi + [
            'visitation_id' => $kunjungan ?? $this->kunjungan($waktu), 'invoice_number' => 'TES-' . Str::upper(Str::random(10)), 'total_amount' => $total,
            'amount_paid' => $total, 'change_amount' => 0, 'shortage_amount' => 0, 'status' => 'paid', 'transaction_date' => $waktu, 'created_at' => $waktu, 'updated_at' => $waktu,
        ]);
        foreach ($item as $i) {
            DB::table('finance_invoice_items')->insert([
                'invoice_id' => $id, 'name' => $i[0], 'quantity' => 1, 'unit_price' => $i[1], 'discount' => 0, 'final_amount' => $i[2] ?? $i[1],
                'billable_type' => ['tindakan' => 'App\Models\ERM\Tindakan', 'obat' => 'App\Models\ERM\ResepFarmasi', 'konsultasi' => 'App\Models\ERM\Konsultasi', 'lab' => 'App\Models\ERM\LabPermintaan'][$i[0]] ?? null,
                'billable_id' => $i[3] ?? null,
            ]);
        }

        return $id;
    }

    protected function uang(int $invoice, string $waktu, float $jumlah, string $metode = 'cash', string $jenis = 'in', string $teks = 'Pembayaran invoice'): int
    {
        return DB::table('finance_transactions')->insertGetId([
            'tanggal' => $waktu, 'visitation_id' => DB::table('finance_invoices')->where('id', $invoice)->value('visitation_id'), 'invoice_id' => $invoice,
            'jumlah' => $jumlah, 'jenis_transaksi' => $jenis, 'metode_bayar' => $metode, 'deskripsi' => $teks, 'created_at' => $waktu, 'updated_at' => $waktu,
        ]);
    }

    protected function piutang(int $invoice, float $jumlah, string $metode = 'piutang'): void
    {
        DB::table('finance_piutangs')->insert(['visitation_id' => DB::table('finance_invoices')->where('id', $invoice)->value('visitation_id'), 'invoice_id' => $invoice, 'amount' => $jumlah, 'paid_amount' => 0, 'payment_status' => 'unpaid', 'payment_method' => $metode]);
    }

    protected function retur(int $invoice, string $waktu, float $jumlah, ?int $item = null): int
    {
        $id = DB::table('finance_retur_pembelian')->insertGetId(['invoice_id' => $invoice, 'retur_number' => 'RTR-' . Str::upper(Str::random(8)), 'total_amount' => $jumlah, 'user_id' => $this->user->id, 'status' => 'approved', 'processed_date' => $waktu, 'created_at' => $waktu]);
        if ($item) {
            DB::table('finance_retur_pembelian_items')->insert(['retur_pembelian_id' => $id, 'invoice_item_id' => $item, 'name' => 'x', 'quantity_returned' => 1, 'unit_price' => $jumlah, 'original_unit_price' => $jumlah, 'total_amount' => $jumlah]);
        }

        return $id;
    }

    protected function ubah(string $tabel, int $id, array $isi): void
    {
        DB::table($tabel)->where('id', $id)->update($isi);
    }

    protected function proses(int $invoice): void
    {
        Pemicu::invoice($invoice);
    }

    /** Approved balances in rupiah per account code, without the zero ones. */
    protected function saldo(?int $bu = null): array
    {
        $saldo = DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akuntansi_akun as a', 'a.id', '=', 'b.akun_id')
            ->where('j.status', Jurnal::DISETUJUI)->where('j.badan_usaha_id', $bu ?? $this->bu->id)->groupBy('a.kode')->orderBy('a.kode')
            ->selectRaw('a.kode, SUM(b.debit - b.kredit) as s')->pluck('s', 'kode');

        return $saldo->map(fn ($s) => round((float) $s, 2))->filter()->all();
    }

    protected function berlaku(int $invoice): array
    {
        return Jurnal::where(['sumber_type' => 'invoice', 'sumber_id' => $invoice])->whereNotNull('sumber_aktif')->orderBy('id')->get()->all();
    }

    protected function jumlahJurnal(): int
    {
        return Jurnal::count();
    }

    /** code => message of the open issues */
    protected function masalah(): array
    {
        return DB::table('akuntansi_cek')->whereNull('selesai_at')->whereNull('diterima_at')->pluck('pesan', 'kode')->all();
    }
}
