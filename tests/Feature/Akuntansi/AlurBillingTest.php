<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Jurnal;
use App\Models\ERM\ResepFarmasi;
use App\Models\User;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\Otomatis\Selaras;
use App\Services\Akuntansi\PembandingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Every way the kasir and Admin can change a bill, through the real pages' routes. After each step the books have to
 * agree with the kas rows, the piutang and the omset report, and the nightly run must have nothing left to do.
 */
class AlurBillingTest extends TransaksiTestCase
{
    private const KONSUL = 125000;
    private const TINDAKAN = 96000;
    private const PAKET = 1000000;
    private const OBAT = 90000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user->syncRoles(['Admin', 'Kasir', 'Finance']);
        $this->actingAs(User::find($this->user->id));
        $this->withSession(['clinic_choice' => 'premiere']);
        $this->jam('2027-03-05 10:00');
    }

    private function jam(string $waktu): void
    {
        Carbon::setTestNow($waktu);
    }

    /** @param string[] $isi konsul | tindakan | paket | obat */
    private function daftar(array $isi, array $ganti = [], ?int $klinik = null): string
    {
        $v = $this->kunjungan(now()->toDateTimeString(), $klinik, $ganti + ['pasien_id' => DB::table('erm_pasiens')->max('id'), 'dokter_id' => DB::table('erm_dokters')->min('id'), 'metode_bayar_id' => 1, 'jenis_kunjungan' => 1]);
        foreach ($isi as $i) {
            match ($i) {
                'konsul' => $this->tagih($v, 'Konsultasi', 2, self::KONSUL, 'Tindakan: Konsultasi Reguler'),
                'tindakan' => $this->tagih($v, 'RiwayatTindakan', $this->riwayat($v, 106), self::TINDAKAN, 'Tindakan: Adds on'),
                'paket' => $this->tagih($v, 'RiwayatTindakan', $this->riwayat($v, 303, $this->usage($v)), self::PAKET, 'Tindakan: Slimming 4x'),
                'obat' => $this->obat($v),
            };
        }

        return $v;
    }

    private function tagih(string $v, string $type, $id, float $jumlah, string $ket, int $qty = 1): void
    {
        DB::table('finance_billing')->insert(['visitation_id' => $v, 'billable_type' => "App\\Models\\ERM\\{$type}", 'billable_id' => $id, 'jumlah' => $jumlah, 'qty' => $qty, 'keterangan' => $ket, 'diskon' => 0, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function riwayat(string $v, int $tindakan, ?int $usage = null): int
    {
        return DB::table('erm_riwayat_tindakan')->insertGetId(['visitation_id' => $v, 'tanggal_tindakan' => now()->toDateString(), 'tindakan_id' => $tindakan, 'multi_visit_usage_id' => $usage, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function usage(string $v): int
    {
        return DB::table('erm_multi_visit_usages')->insertGetId(['pasien_id' => (int) DB::table('erm_visitations')->where('id', $v)->value('pasien_id'), 'tindakan_id' => 303, 'first_visitation_id' => $v, 'total' => 4, 'used' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function obat(string $v, int $qty = 2): void
    {
        $r = new ResepFarmasi();
        $r->forceFill(['id' => 'TES' . substr(uniqid(), -12), 'visitation_id' => $v, 'obat_id' => 6, 'jumlah' => $qty, 'harga' => self::OBAT, 'diskon' => 0, 'total' => self::OBAT * $qty, 'user_id' => $this->user->id])->saveQuietly();
        $this->tagih($v, 'ResepFarmasi', $r->id, self::OBAT, 'Obat: tes', $qty);
    }

    private function totals(float $subtotal, array $t = []): array
    {
        $t += ['discountType' => 'nominal', 'discountValue' => 0, 'taxPercentage' => 0, 'adminFee' => 0, 'shippingFee' => 0];
        $diskon = $t['discountType'] === '%' ? $subtotal * $t['discountValue'] / 100 : $t['discountValue'];
        $pajak = ($subtotal - $diskon) * $t['taxPercentage'] / 100;
        $total = $subtotal - $diskon + $pajak + $t['adminFee'] + $t['shippingFee'];

        return $t + ['subtotal' => $subtotal, 'discountAmount' => $diskon, 'taxAmount' => $pajak, 'grandTotal' => $total, 'grandTotalInt' => (int) ceil($total)];
    }

    /** Buat Invoice, then Terima Pembayaran. @return int invoice id */
    private function bayar(string $v, float $subtotal, ?float $uang, string $metode = 'cash', array $t = []): int
    {
        $t = $this->totals($subtotal, $t);
        if (!DB::table('finance_invoices')->where('visitation_id', $v)->whereNotNull('payment_method')->exists()) {
            $this->postJson('/finance/billing/create-invoice', ['visitation_id' => $v, 'totals' => $t])->assertOk();
        }
        $this->postJson('/finance/billing/receive-payment', ['visitation_id' => $v, 'totals' => $t + ['paymentMethod' => $metode, 'amountPaid' => $uang ?? $t['grandTotalInt'], 'amountPaidInt' => $uang ?? $t['grandTotalInt']]])->assertOk();

        return DB::table('finance_invoices')->where('visitation_id', $v)->max('id');
    }

    private function lunasi(int $invoice, float $jumlah, string $metode = 'cash', ?string $waktu = null): void
    {
        $id = DB::table('finance_piutangs')->where('invoice_id', $invoice)->max('id');
        $this->postJson("/finance/piutang/{$id}/receive", ['amount' => $jumlah, 'payment_date' => $waktu ?? now()->format('Y-m-d\TH:i'), 'payment_method' => $metode])->assertOk();
    }

    private function returkan(int $invoice, string $nama, float $qty = 1, float $potong = 0): int
    {
        $item = DB::table('finance_invoice_items')->where('invoice_id', $invoice)->where('name', 'like', "%{$nama}%")->value('id');
        $this->postJson('/finance/retur-pembelian', ['invoice_id' => $invoice, 'reason' => 'Tes retur', 'percentage_cut' => $potong, 'approve_now' => true, 'items' => [['invoice_item_id' => $item, 'quantity_returned' => $qty]]])->assertOk();

        return DB::table('finance_retur_pembelian')->where('invoice_id', $invoice)->max('id');
    }

    private function edit(int $invoice, array $harga, array $t = [])
    {
        $i = $this->getJson("/finance/invoice/{$invoice}/admin-edit")->assertOk()->json();

        return $this->putJson("/finance/invoice/{$invoice}/admin-edit", $t + [
            'reason' => 'Tes ubah harga', 'discount_type' => $i['discount_type'], 'discount_value' => $i['discount_value'], 'tax_percentage' => $i['tax_percentage'],
            'items' => array_map(function ($x) use ($harga) {
                foreach ($harga as $nama => $h) {
                    $x['unit_price'] = str_contains($x['name'], $nama) ? $h : $x['unit_price'];
                }

                return array_intersect_key($x, array_flip(['id', 'unit_price', 'discount', 'discount_type']));
            }, $i['items']),
        ]);
    }

    private function tambah(string $v, float $harga, float $bayar, string $metode = 'cash')
    {
        return $this->postJson("/finance/billing/visitation/{$v}/tambah-item", ['reason' => 'Tes lupa item', 'items' => [['type' => 'tindakan', 'id' => 106, 'qty' => 1, 'harga' => $harga]], 'payment_method' => $metode, 'amount_paid' => $bayar]);
    }

    private function batalBayar(string $v)
    {
        return $this->postJson("/finance/billing/visitation/{$v}/batal-bayar", ['reason' => 'Tes batal bayar', 'confirm' => true]);
    }

    /** The books against everything else. @param string[] $masalah issue codes that are right to be open */
    private function cocok(int $invoice, array $masalah = [], string $pesan = ''): void
    {
        $paket = DB::table('erm_multi_visit_usages')->pluck('id')->all();
        $s = new Selaras(app(JurnalService::class));
        $this->assertSame([], $s->periksa('invoice', [$invoice]), "{$pesan} proses malam masih punya pekerjaan (invoice)");
        $this->assertSame([], $s->periksa('paket', $paket), "{$pesan} proses malam masih punya pekerjaan (paket)");
        $this->assertEqualsCanonicalizing($masalah, array_keys($this->masalah()), "{$pesan} " . json_encode($this->masalah()));

        $saldo = DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akuntansi_akun as a', 'a.id', '=', 'b.akun_id')
            ->where(['j.sumber_type' => 'invoice', 'j.sumber_id' => $invoice])->where('j.status', Jurnal::DISETUJUI)->groupBy('a.kode')->selectRaw('a.kode, SUM(b.debit - b.kredit) as s')->pluck('s', 'kode');
        if (!$masalah) {
            $sisa = (float) DB::table('finance_piutangs')->where('invoice_id', $invoice)->selectRaw('COALESCE(SUM(GREATEST(amount - paid_amount, 0)), 0) as s')->value('s');
            $this->assertEqualsWithDelta($sisa, ($saldo['1201'] ?? 0) + ($saldo['1202'] ?? 0), 0.99, "{$pesan} piutang");
        }
        foreach (['cash' => $this->kas->akun->kode, 'transfer' => $this->bank->akun->kode, 'edc_bca' => '1206'] as $metode => $kode) {
            $uang = (float) DB::table('finance_transactions')->where(['invoice_id' => $invoice, 'metode_bayar' => $metode])->selectRaw("COALESCE(SUM(IF(jenis_transaksi = 'out', -jumlah, jumlah)), 0) as s")->value('s');
            $this->assertEqualsWithDelta($uang, (float) ($saldo[$kode] ?? 0), 0.001, "{$pesan} uang {$metode}");
        }
        $this->assertSame([], app(PembandingService::class)->bulan(now())['beda'], "{$pesan} laporan dibanding buku");
    }

    public function test_all_kinds_of_lines_with_discount_fees_and_change(): void
    {
        $v = $this->daftar(['konsul', 'tindakan', 'paket', 'obat']);
        $sub = self::KONSUL + self::TINDAKAN + self::PAKET + 2 * self::OBAT;
        $i = $this->bayar($v, $sub, 1500000, 'cash', ['discountType' => '%', 'discountValue' => 7, 'adminFee' => 5000, 'shippingFee' => 12000]);
        $this->cocok($i);
        $this->assertSame(1, DB::table('finance_transactions')->where('invoice_id', $i)->where('jenis_transaksi', 'out')->count());
    }

    public function test_free_bill_and_tax(): void
    {
        $gratis = $this->bayar($this->daftar(['konsul']), self::KONSUL, 0, 'cash', ['discountType' => '%', 'discountValue' => 100]);
        $this->cocok($gratis);
        $pajak = $this->bayar($this->daftar(['tindakan']), self::TINDAKAN, null, 'cash', ['taxPercentage' => 11]);
        $this->cocok($pajak, ['ppn']);
    }

    public function test_debt_paid_in_parts_over_days_and_methods(): void
    {
        $v = $this->daftar(['konsul', 'tindakan']);
        $i = $this->bayar($v, 221000, 0, 'piutang');
        $this->cocok($i, [], 'semua piutang');
        $this->jam('2027-03-08 11:00');
        $this->lunasi($i, 21000);
        $this->cocok($i, [], 'cicilan 1');
        $this->jam('2027-03-09 11:00');
        $this->lunasi($i, 100000, 'edc_bca', '2027-03-07T15:00');
        $this->cocok($i, [], 'cicilan 2, tanggal mundur');
        $this->bayar($v, 221000, 250000, 'cash'); // the rest at the billing page, with change
        $this->cocok($i, [], 'sisanya di Billing');
        $this->assertSame(0.0, (float) DB::table('finance_piutangs')->where('invoice_id', $i)->selectRaw('SUM(amount - paid_amount) s')->value('s'));
    }

    public function test_insurance_with_part_paid_by_the_patient(): void
    {
        $v = $this->daftar(['konsul', 'tindakan'], ['metode_bayar_id' => 2]);
        $i = $this->bayar($v, 221000, 0, 'asuransi_inhealth');
        $this->cocok($i, [], 'asuransi penuh');
        $this->assertEqualsWithDelta(221000, $this->saldo()['1202'], 0.001);
        $this->jam('2027-03-20 10:00');
        $this->lunasi($i, 221000, 'transfer');
        $this->cocok($i, [], 'asuransi cair');

        $w = $this->daftar(['konsul', 'tindakan'], ['metode_bayar_id' => 2]);
        $j = $this->bayar($w, 221000, 21000, 'cash');
        $this->cocok($j, [], 'pasien bayar sebagian tunai');
    }

    public function test_retur_partial_full_cancelled_and_of_debt(): void
    {
        $v = $this->daftar(['konsul', 'obat']);
        $i = $this->bayar($v, 305000, 305000, 'transfer', ['discountType' => 'nominal', 'discountValue' => 10000]);
        $this->jam('2027-03-06 10:00');
        $this->returkan($i, 'SALMON', 1, 10);
        $this->cocok($i, [], 'retur 1 dari 2, potong 10%');
        $r = $this->returkan($i, 'SALMON');
        $this->cocok($i, [], 'retur sisanya');
        $this->postJson("/finance/retur-pembelian/{$r}/cancel", ['reason' => 'Tes batal retur'])->assertOk();
        $this->cocok($i, [], 'retur kedua dibatalkan');

        $w = $this->daftar(['konsul', 'tindakan']);
        $j = $this->bayar($w, 221000, 150000);
        $r = $this->returkan($j, 'Konsultasi'); // 71.000 of it was never paid
        $this->cocok($j, [], 'retur memotong piutang');
        $this->postJson("/finance/retur-pembelian/{$r}/cancel", ['reason' => 'Tes batal retur'])->assertOk();
        $this->cocok($j, [], 'batal retur, piutang kembali');
        $this->bayar($w, 221000, 221000);
        $this->cocok($j, [], 'dilunasi setelah batal retur');
    }

    public function test_cancel_payment_change_bill_and_pay_again(): void
    {
        $v = $this->daftar(['konsul', 'paket']);
        $i = $this->bayar($v, 1125000, 1200000);
        $this->jam('2027-03-06 09:00');
        $this->batalBayar($v)->assertOk();
        $this->cocok($i, [], 'batal bayar');
        $this->assertSame([], $this->saldo());
        DB::table('finance_billing')->where('visitation_id', $v)->where('billable_type', 'like', '%Konsultasi')->update(['jumlah' => 100000]);
        $this->bayar($v, 1100000, 500000, 'edc_bca');
        $this->cocok($i, [], 'dibayar lagi sebagian');
        $this->lunasi($i, 600000);
        $this->cocok($i, [], 'dilunasi');
    }

    public function test_deleted_paid_bill_restored_and_paid(): void
    {
        $v = $this->daftar(['konsul', 'tindakan']);
        $i = $this->bayar($v, 221000, null);
        $this->postJson("/finance/billing/visitation/{$v}/trash", ['confirm_paid' => true, 'reason' => 'Tes hapus'])->assertOk();
        $this->cocok($i, [], 'dihapus');
        $this->assertSame([], $this->saldo());
        $this->postJson("/finance/billing/visitation/{$v}/restore")->assertOk();
        $this->bayar($v, 221000, null, 'transfer');
        $this->cocok($i, [], 'dikembalikan dan dibayar');
    }

    public function test_added_item_paid_unpaid_and_after_retur(): void
    {
        $v = $this->daftar(['konsul', 'tindakan']);
        $i = $this->bayar($v, 221000, 250000);
        $this->tambah($v, 96000, 96000, 'edc_bca')->assertOk();
        $this->cocok($i, [], 'tambah dibayar');
        $this->tambah($v, 50000, 20000)->assertOk();
        $this->cocok($i, [], 'tambah sebagian');
        $this->lunasi($i, 30000);
        $this->cocok($i, [], 'tambahan dilunasi');
        $this->returkan($i, 'Konsultasi');
        $this->tambah($v, 40000, 40000)->assertOk();
        $this->cocok($i, [], 'tambah setelah retur');
    }

    public function test_price_raised_after_change_was_given(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, 300000); // change 79.000
        $this->assertEqualsWithDelta(221000, $this->getJson("/finance/invoice/{$i}/admin-edit")->json('uang_dipegang'), 0.001);
        $this->edit($i, ['Konsultasi' => 150000])->assertOk();
        $this->assertEqualsWithDelta(25000, (float) DB::table('finance_piutangs')->where('invoice_id', $i)->sum('amount'), 0.001, 'the change is no longer here to pay with');
        $this->cocok($i, [], 'harga naik');
        $this->lunasi($i, 25000);
        $this->cocok($i, [], 'selisih dilunasi');
        $this->assertSame('paid', DB::table('finance_invoices')->where('id', $i)->value('status'));
    }

    public function test_price_lowered_refunded(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, 300000);
        $this->edit($i, ['Konsultasi' => 100000])->assertOk();
        $this->cocok($i, ['kelebihan'], 'harga turun');
        $this->postJson("/finance/invoice/{$i}/admin-edit/refund", [])->assertOk();
        $this->assertEqualsWithDelta(25000, (float) DB::table('finance_transactions')->where('invoice_id', $i)->where('deskripsi', 'like', 'Pengembalian%')->sum('jumlah'), 0.001);
        $this->cocok($i, [], 'dikembalikan');
    }

    public function test_price_lowered_then_raised_back(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, 300000);
        $this->edit($i, ['Konsultasi' => 100000])->assertOk();
        $this->edit($i, ['Konsultasi' => 125000])->assertOk();
        $this->cocok($i, [], 'kembali ke harga semula');
        $this->edit($i, ['Konsultasi' => 160000])->assertOk();
        $this->cocok($i, [], 'lalu naik');
        $this->edit($i, ['Konsultasi' => 110000])->assertOk();
        $this->cocok($i, ['kelebihan'], 'lalu turun');
        $this->postJson("/finance/invoice/{$i}/admin-edit/refund", [])->assertOk();
        $this->cocok($i, [], 'dikembalikan');
    }

    public function test_item_added_while_an_overpayment_waits(): void
    {
        $v = $this->daftar(['konsul', 'tindakan']);
        $i = $this->bayar($v, 221000, 300000);
        $this->edit($i, ['Konsultasi' => 100000])->assertOk(); // 25.000 to give back
        $this->tambah($v, 40000, 40000)->assertOk();
        $this->cocok($i, ['kelebihan'], 'masih ada kelebihan');
        $this->postJson("/finance/invoice/{$i}/admin-edit/refund", [])->assertOk();
        $this->cocok($i, [], 'dikembalikan');
    }

    public function test_price_of_a_debt_edited(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, 100000);
        $this->edit($i, ['Konsultasi' => 150000])->assertOk();
        $this->cocok($i, [], 'piutang naik');
        $this->edit($i, ['Konsultasi' => 50000])->assertOk();
        $this->cocok($i, [], 'piutang turun');
        $this->lunasi($i, 46000, 'edc_bca');
        $this->cocok($i, [], 'lunas');
    }

    public function test_moved_dates(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, null);
        $r = $this->returkan($i, 'Konsultasi');
        $this->jam('2027-03-12 10:00');
        $this->putJson("/finance/omset/invoices/{$i}/transaction-date", ['transaction_date' => '2027-03-02T10:00', 'reason' => 'Tes pindah'])->assertOk();
        $this->cocok($i, [], 'tanggal transaksi');
        $this->putJson("/finance/omset/returs/{$r}/date", ['retur_date' => '2027-03-09T10:00', 'reason' => 'Tes pindah'])->assertOk();
        $this->cocok($i, [], 'tanggal retur');
    }

    public function test_package_sessions_over_visits_then_rest_returned(): void
    {
        $v = $this->daftar(['paket']);
        $i = $this->bayar($v, self::PAKET, null, 'transfer');
        $this->cocok($i, [], 'beli paket');
        $this->assertEqualsWithDelta(-750000, $this->saldo()['2210'], 0.001);
        $u = DB::table('erm_multi_visit_usages')->where('first_visitation_id', $v)->value('id');

        $this->jam('2027-03-15 10:00');
        $w = $this->daftar([]);
        $sesi = $this->riwayat($w, 303, $u);
        DB::table('erm_multi_visit_usages')->where('id', $u)->update(['used' => 2]);
        $this->tagih($w, 'RiwayatTindakan', $sesi, 0, 'Tindakan: Slimming 4x (2/4) - No Charge');
        $j = $this->bayar($w, 0, 0);
        $this->cocok($j, [], 'sesi 2');
        $this->assertEqualsWithDelta(-500000, $this->saldo()['2210'], 0.001);

        $this->jam('2027-03-20 10:00');
        $this->returkan($i, 'Slimming', 1, 50);
        $this->cocok($i, [], 'sisa sesi diretur');
        $this->assertArrayNotHasKey('2210', $this->saldo(), 'no sessions are owed any more');
    }

    public function test_session_cancelled_by_the_nurse(): void
    {
        $v = $this->daftar(['paket']);
        $i = $this->bayar($v, self::PAKET, null);
        $u = DB::table('erm_multi_visit_usages')->where('first_visitation_id', $v)->value('id');
        $w = $this->daftar([]);
        $sesi = $this->riwayat($w, 303, $u);
        DB::table('erm_multi_visit_usages')->where('id', $u)->update(['used' => 2]);
        $this->tagih($w, 'RiwayatTindakan', $sesi, 0, 'Sesi 2');
        $this->artisan('akuntansi:proses')->assertSuccessful(); // the session is earned the same night
        $this->assertEqualsWithDelta(-500000, $this->saldo()['2210'], 0.001);
        app(\App\Http\Controllers\ERM\TindakanController::class);
        $rute = collect(app('router')->getRoutes())->first(fn ($r) => str_ends_with($r->getActionName(), 'TindakanController@destroyRiwayatTindakan') && !str_contains($r->getActionName(), 'Marketing'));
        $this->assertNotNull($rute);
        $this->deleteJson('/' . preg_replace('/\{[^}]+\}/', (string) $sesi, $rute->uri()))->assertOk();
        $this->artisan('akuntansi:proses')->assertSuccessful();
        $this->cocok($i, [], 'sesi dibatalkan');
        $this->assertEqualsWithDelta(-750000, $this->saldo()['2210'], 0.001);
    }

    public function test_package_bought_with_debt_and_payment_cancelled_after_a_session(): void
    {
        $v = $this->daftar(['paket', 'konsul']);
        $i = $this->bayar($v, self::PAKET + self::KONSUL, null);
        $u = DB::table('erm_multi_visit_usages')->where('first_visitation_id', $v)->value('id');
        $this->jam('2027-03-10 10:00');
        $w = $this->daftar([]);
        $this->tagih($w, 'RiwayatTindakan', $this->riwayat($w, 303, $u), 0, 'Sesi 2');
        DB::table('erm_multi_visit_usages')->where('id', $u)->update(['used' => 2]);
        $this->bayar($w, 0, 0);
        $this->batalBayar($v)->assertOk();
        $this->cocok($i, [], 'pembelian paket dibatalkan');
        $this->assertSame([], $this->saldo(), 'nothing of the package is left');
        $this->bayar($v, self::PAKET + self::KONSUL, null, 'edc_bca');
        $this->cocok($i, [], 'dibayar lagi');
        $this->assertEqualsWithDelta(-500000, $this->saldo()['2210'], 0.001);
    }

    public function test_after_midnight_belongs_to_the_day_before(): void
    {
        $klinik = 2;
        app(\App\Services\Akuntansi\PengaturanService::class)->simpanUnit(['badan_usaha_id' => $this->bu->id, 'nama' => 'Klinik Dua', 'jenis' => 'klinik', 'klinik_id' => $klinik, 'is_active' => true], $this->user);
        $this->jam('2027-03-05 23:00');
        $v = $this->daftar(['tindakan', 'paket'], [], $klinik);
        $this->jam('2027-03-06 01:15');
        $i = $this->bayar($v, self::TINDAKAN + self::PAKET, 500000);
        $this->assertSame(['2027-03-05'], Jurnal::whereNotNull('sumber_aktif')->distinct()->pluck('tanggal')->map->toDateString()->all());
        $this->cocok($i, [], 'lewat tengah malam');
        $this->lunasi($i, 100000);
        $this->cocok($i, [], 'cicilan lewat tengah malam');
    }

    public function test_change_backfill(): void
    {
        $i = $this->bayar($this->daftar(['konsul']), self::KONSUL, 200000);
        DB::table('finance_transactions')->where('invoice_id', $i)->where('jenis_transaksi', 'out')->delete();
        $this->proses($i);
        $this->assertArrayHasKey('kelebihan', $this->masalah());
        $this->postJson('/finance/transactions/backfill-change/process', ['start_date' => '2027-03-05', 'end_date' => '2027-03-05', 'invoice_ids' => [$i], 'cash_only' => 1])->assertOk();
        $this->cocok($i, [], 'kembalian disusulkan');
    }
    public function test_retur_and_cancelled_payment_after_an_edit(): void
    {
        $v = $this->daftar(['konsul', 'tindakan']);
        $i = $this->bayar($v, 221000, 300000);
        $this->edit($i, ['Konsultasi' => 100000])->assertOk();
        $this->returkan($i, 'Adds on');
        $this->cocok($i, ['kelebihan'], 'retur, kelebihan lama masih menunggu');
        $this->postJson("/finance/invoice/{$i}/admin-edit/refund", [])->assertOk();
        $this->cocok($i, [], 'dikembalikan');

        $w = $this->daftar(['konsul', 'tindakan']);
        $j = $this->bayar($w, 221000, 300000);
        $this->edit($j, ['Konsultasi' => 100000])->assertOk();
        $this->batalBayar($w)->assertOk();
        $this->cocok($j, [], 'batal bayar setelah edit');
        $this->bayar($w, 221000, 250000);
        $this->assertEqualsWithDelta(0, $this->getJson("/finance/invoice/{$j}/admin-edit")->json('refund_due'), 0.001, 'nothing is left of the first payment');
        $this->cocok($j, [], 'dibayar lagi');
    }

    /** Edits logged before "kelebihan" was stored. */
    public function test_edit_logged_the_old_way(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, 300000);
        $this->edit($i, ['Konsultasi' => 100000])->assertOk();
        DB::table('finance_invoice_edit_logs')->where('invoice_id', $i)->update(['new_values' => DB::raw("JSON_REMOVE(new_values, '$.kelebihan')")]);
        $this->assertEqualsWithDelta(25000, $this->getJson("/finance/invoice/{$i}/admin-edit")->json('refund_due'), 0.001);
        $this->edit($i, ['Konsultasi' => 140000])->assertOk();
        $this->assertEqualsWithDelta(15000, (float) DB::table('finance_piutangs')->where('invoice_id', $i)->sum('amount'), 0.001);
        $this->cocok($i, [], 'naik setelah edit lama');
    }

    public function test_edited_invoice_gets_no_second_change(): void
    {
        $i = $this->bayar($this->daftar(['konsul', 'tindakan']), 221000, 300000);
        $this->edit($i, ['Konsultasi' => 100000])->assertOk();
        $this->postJson('/finance/transactions/backfill-change/process', ['start_date' => '2027-03-05', 'end_date' => '2027-03-05', 'invoice_ids' => [$i], 'cash_only' => 1])->assertOk()->assertJsonPath('created_count', 0);
    }

    public function test_lab(): void
    {
        $lab = DB::table('erm_lab_test')->whereNotExists(fn ($q) => $q->from('erm_lab_test_obat')->whereColumn('erm_lab_test_obat.lab_test_id', 'erm_lab_test.id'))->first();
        $v = $this->daftar(['tindakan']);
        $p = DB::table('erm_lab_permintaan')->insertGetId(['visitation_id' => $v, 'lab_test_id' => $lab->id, 'status' => 'requested', 'created_at' => now(), 'updated_at' => now()]);
        $this->tagih($v, 'LabPermintaan', $p, 80000, 'Lab: tes');
        $i = $this->bayar($v, 176000, null, 'transfer');
        $this->assertEqualsWithDelta(-80000, $this->saldo()['4104'] ?? 0, 0.001, json_encode($this->saldo()));
        $this->cocok($i, [], 'lab');
    }
}
