<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Periode;
use App\Models\Akuntansi\RincianAwal;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\Otomatis\ProsesService;
use App\Services\Akuntansi\PengaturanService;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** What reaches the books from the invoices, and what happens when they change. */
class OtomatisTest extends TransaksiTestCase
{
    private function malam(bool $coba = false, bool $pemetaan = false): array
    {
        return app(ProsesService::class)->semua($coba, $pemetaan, $this->user);
    }

    public function test_cash_sale_with_change_and_discount(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['tindakan', 500000, 450000], ['obat', 100000], ['lain', 10000]], ['discount' => 20000, 'amount_paid' => 600000, 'change_amount' => 60000]);
        $this->uang($id, '2027-03-05 10:00:00', 600000);
        $this->uang($id, '2027-03-05 10:00:00', 60000, 'cash', 'out', 'Kembalian pembayaran');
        $this->proses($id);

        $this->assertSame(['1101' => 540000.0, '4101' => -500000.0, '4102' => -100000.0, '4105' => -10000.0, '4108' => 70000.0], $this->saldo());
        $this->assertCount(2, $this->berlaku($id));
        $this->assertSame([], $this->masalah());
        [$jual, $bayar] = $this->berlaku($id);
        $this->assertSame('JO/US1/2027/03/0001', $jual->nomor);
        $this->assertSame(['disetujui', 'otomatis', null], [$jual->status, $jual->jenis, $jual->dibuat_oleh]);
        $this->assertSame('2027-03-05', $bayar->tanggal->toDateString());

        $n = $this->jumlahJurnal();
        $this->proses($id);
        $this->assertSame(['dibuat' => 0, 'dibalik' => 0, 'gagal' => 0], array_intersect_key($this->malam(), ['dibuat' => 1, 'dibalik' => 1, 'gagal' => 1]));
        $this->assertSame($n, $this->jumlahJurnal(), 'doing it again changes nothing');
    }

    public function test_partial_payment_leaves_the_receivable_and_edc_waits(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['tindakan', 1000000]], ['payment_method' => 'piutang', 'amount_paid' => 400000, 'status' => 'partial']);
        $this->uang($id, '2027-03-05 10:00:00', 400000, 'edc_bca');
        $this->piutang($id, 600000);
        $this->proses($id);
        $this->assertSame(['1201' => 600000.0, '1206' => 400000.0, '4101' => -1000000.0], $this->saldo());

        // settled later with another method, which the invoice then carries
        $this->uang($id, '2027-03-09 10:00:00', 600000, 'transfer', 'in', 'Pembayaran piutang');
        DB::table('finance_piutangs')->where('invoice_id', $id)->update(['paid_amount' => 600000, 'payment_status' => 'paid']);
        $this->ubah('finance_invoices', $id, ['amount_paid' => 1000000, 'payment_method' => 'transfer', 'status' => 'paid']);
        $this->proses($id);
        $this->assertSame(['1102' => 600000.0, '1206' => 400000.0, '4101' => -1000000.0], $this->saldo());
        $this->assertSame(3, $this->jumlahJurnal(), 'nothing was reversed');
        $this->assertSame([], $this->masalah());
    }

    public function test_insurance_stays_on_its_own_receivable_when_settled(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['konsultasi', 200000], ['lab', 300000]], ['payment_method' => 'asuransi_admedika', 'amount_paid' => 0, 'status' => 'issued']);
        $this->piutang($id, 500000, 'asuransi_admedika');
        $this->proses($id);
        $this->assertSame(['1202' => 500000.0, '4103' => -200000.0, '4104' => -300000.0], $this->saldo());

        $this->uang($id, '2027-04-02 10:00:00', 500000, 'transfer', 'in', 'Pembayaran piutang');
        DB::table('finance_piutangs')->where('invoice_id', $id)->update(['paid_amount' => 500000]);
        $this->ubah('finance_invoices', $id, ['amount_paid' => 500000, 'payment_method' => 'transfer']);
        $this->proses($id);
        $this->assertSame(['1102' => 500000.0, '4103' => -200000.0, '4104' => -300000.0], $this->saldo());
    }

    public function test_retur_before_and_after_it_is_cancelled(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 300000]]);
        $this->uang($id, '2027-03-05 10:00:00', 300000);
        $this->proses($id);
        $r = $this->retur($id, '2027-03-07 10:00:00', 100000);
        $kas = $this->uang($id, '2027-03-07 10:00:00', 100000, 'cash', 'out', 'Retur pembelian');
        $this->ubah('finance_invoices', $id, ['retur_amount' => 100000]);
        $this->proses($id);
        $this->assertSame(['1101' => 200000.0, '4102' => -300000.0, '4109' => 100000.0], $this->saldo());

        DB::table('finance_retur_pembelian')->where('id', $r)->delete();
        DB::table('finance_transactions')->where('id', $kas)->delete();
        $this->proses($id);
        $this->assertSame(['1101' => 300000.0, '4102' => -300000.0], $this->saldo());
        $this->assertCount(2, $this->berlaku($id));
    }

    public function test_cancelled_payment_then_paid_again(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 300000]]);
        $this->uang($id, '2027-03-05 10:00:00', 300000);
        $this->proses($id);

        DB::table('finance_transactions')->where('invoice_id', $id)->delete();
        $this->ubah('finance_invoices', $id, ['transaction_date' => null, 'amount_paid' => 0]);
        $this->proses($id);
        $this->assertSame([], $this->saldo());
        $this->assertSame([], $this->berlaku($id));
        $this->assertSame('2027-03-05', Jurnal::where('jenis', 'pembalik')->first()->tanggal->toDateString());

        $this->ubah('finance_invoices', $id, ['transaction_date' => '2027-03-06 09:00:00', 'amount_paid' => 300000]);
        $this->uang($id, '2027-03-06 09:00:00', 300000, 'transfer');
        $this->proses($id);
        $this->assertSame(['1102' => 300000.0, '4102' => -300000.0], $this->saldo());
    }

    public function test_edited_invoice_and_moved_date(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['tindakan', 300000]]);
        $kas = $this->uang($id, '2027-03-05 10:00:00', 300000);
        $this->proses($id);
        DB::table('finance_invoice_items')->where('invoice_id', $id)->update(['unit_price' => 250000, 'final_amount' => 250000]);
        $this->ubah('finance_invoices', $id, ['subtotal' => 250000, 'total_amount' => 250000]);
        DB::table('finance_invoice_edit_logs')->insert(['invoice_id' => $id, 'user_id' => $this->user->id, 'reason' => 'Salah harga', 'old_values' => '{}', 'new_values' => '{}', 'created_at' => now()]);
        $this->proses($id);
        $this->assertStringContainsString('Salah harga', Jurnal::where('jenis', 'pembalik')->first()->keterangan);
        $this->assertSame(['1101' => 300000.0, '1201' => -50000.0, '4101' => -250000.0], $this->saldo());
        $this->assertArrayHasKey('kelebihan', $this->masalah());

        $this->uang($id, '2027-03-08 10:00:00', 50000, 'cash', 'out', 'Pengembalian kelebihan bayar');
        $this->ubah('finance_invoices', $id, ['amount_paid' => 250000]);
        $this->proses($id);
        $this->assertSame(['1101' => 250000.0, '4101' => -250000.0], $this->saldo());

        $this->ubah('finance_invoices', $id, ['transaction_date' => '2027-02-20 10:00:00']);
        $this->ubah('finance_transactions', $kas, ['tanggal' => '2027-02-20 10:00:00']);
        $this->proses($id);
        $this->assertSame(['1101' => 250000.0, '4101' => -250000.0], $this->saldo());
        $this->assertSame('2027-02-20', $this->berlaku($id)[1]->tanggal->toDateString());
        $this->assertArrayNotHasKey('kelebihan', $this->masalah(), 'solved by itself');
    }

    public function test_closed_month_keeps_its_numbers(): void
    {
        $id = $this->invoice('2027-01-05 10:00:00', [['tindakan', 300000]]);
        $this->uang($id, '2027-01-05 10:00:00', 300000);
        $this->proses($id);
        Periode::where('bulan', 1)->update(['ditutup_at' => now()]);
        DB::table('finance_invoice_items')->where('invoice_id', $id)->update(['unit_price' => 200000, 'final_amount' => 200000]);
        $this->ubah('finance_invoices', $id, ['subtotal' => 200000, 'total_amount' => 200000]);
        $this->proses($id);

        $this->assertSame(2, Jurnal::where('tanggal', '<=', '2027-01-31')->count());
        $this->assertSame(['pembalik', 'otomatis'], Jurnal::where('tanggal', '2027-04-10')->orderBy('id')->pluck('jenis')->all());
        $this->assertSame(['1101' => 300000.0, '1201' => -100000.0, '4101' => -200000.0], $this->saldo());
        $this->assertArrayHasKey('bulan_tertutup', $this->masalah());
        $n = $this->jumlahJurnal();
        $this->malam();
        $this->assertSame($n, $this->jumlahJurnal());
        $this->assertArrayHasKey('bulan_tertutup', $this->masalah(), 'stays until someone accepts it');
    }

    public function test_money_in_the_account_of_another_company(): void
    {
        $dua = $this->badanUsaha('Usaha Dua', 'US2');
        $bankDua = $this->kasBank($dua, 'Bank Dua');
        $this->petakan(['metode_bayar|transfer' => $bankDua->akun_id]);
        $id = $this->invoice('2027-03-05 10:00:00', [['tindakan', 300000]], ['payment_method' => 'transfer']);
        $kas = $this->uang($id, '2027-03-05 10:00:00', 300000, 'transfer');
        $this->proses($id);
        $this->assertSame(['1205' => 300000.0, '4101' => -300000.0], $this->saldo());
        $this->assertSame([$bankDua->akun->kode => 300000.0, '2208' => -300000.0], $this->saldo($dua->id));

        $this->ubah('finance_transactions', $kas, ['metode_bayar' => 'cash']);
        $this->proses($id);
        $this->assertSame(['1101' => 300000.0, '4101' => -300000.0], $this->saldo());
        $this->assertSame([], $this->saldo($dua->id));
    }

    public function test_clinic_day_ends_at_its_cut_off(): void
    {
        $skin = DB::table('erm_klinik')->where('report_cutoff_time', '03:00:00')->value('id');
        app(PengaturanService::class)->simpanUnit(['badan_usaha_id' => $this->bu->id, 'nama' => 'Skin', 'jenis' => 'klinik', 'klinik_id' => $skin, 'is_active' => true], $this->user);
        $id = $this->invoice('2027-03-06 02:30:00', [['obat', 50000]], [], $this->kunjungan('2027-03-05', $skin));
        $this->uang($id, '2027-03-06 02:30:00', 50000);
        $this->proses($id);
        $this->assertSame(['2027-03-05', '2027-03-05'], array_map(fn ($j) => $j->tanggal->toDateString(), $this->berlaku($id)));
    }

    public function test_problem_holds_the_journal_and_solves_itself(): void
    {
        $this->petakan(['metode_bayar|transfer' => null]);
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]], ['payment_method' => 'transfer']);
        $this->uang($id, '2027-03-05 10:00:00', 50000, 'transfer');
        $this->proses($id);
        $this->assertSame(0, $this->jumlahJurnal());
        $this->assertStringContainsString('"Transfer" untuk Klinik Satu belum punya akun', $this->masalah()['pemetaan']);

        $this->petakan(['metode_bayar|transfer' => $this->bank->akun_id]);
        $this->malam();
        $this->assertSame(['1102' => 50000.0, '4102' => -50000.0], $this->saldo());
        $this->assertSame([], $this->masalah());

        $salah = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]], ['total_amount' => 70000]);
        $lain = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]], [], $this->kunjungan('2027-03-05', DB::table('erm_klinik')->max('id')));
        $this->proses($salah);
        $this->proses($lain);
        $this->assertEqualsCanonicalizing(['total', 'uang_beda', 'piutang_beda', 'unit'], array_keys($this->masalah()));
    }

    public function test_changed_mapping_only_touches_the_books_on_purpose(): void
    {
        $lama = $this->invoice('2027-01-05 10:00:00', [['obat', 50000]]);
        $baru = $this->invoice('2027-02-05 10:00:00', [['obat', 70000]]);
        $this->uang($lama, '2027-01-05 10:00:00', 50000);
        $this->uang($baru, '2027-02-05 10:00:00', 70000);
        $this->malam();
        Periode::where('bulan', 1)->update(['ditutup_at' => now()]);
        $this->petakan(['pendapatan_obat' => $this->akun('4105')->id]);
        $this->assertSame(0, $this->malam()['dibuat']);
        $this->assertSame(1, $this->malam(false, true)['dibuat']);
        $this->assertSame(['1101' => 120000.0, '4102' => -50000.0, '4105' => -70000.0], $this->saldo());
    }

    public function test_failure_never_reaches_the_payment(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]]);
        $this->uang($id, '2027-03-05 10:00:00', 50000);
        $this->akun('4102')->update(['is_active' => false]);
        $this->proses($id);
        $this->assertStringContainsString('tidak aktif', $this->masalah()['galat']);
        $this->assertSame(0, $this->jumlahJurnal());

        $this->akun('4102')->update(['is_active' => true]);
        $this->malam();
        $this->assertSame(["tutup_kasir"], array_keys($this->masalah()), "only the till is left to count");
        $this->assertSame(2, $this->jumlahJurnal());
    }

    public function test_sales_from_before_the_books(): void
    {
        $lama = $this->invoice('2026-12-20 10:00:00', [['tindakan', 500000]], ['payment_method' => 'transfer', 'amount_paid' => 500000]);
        $this->uang($lama, '2027-01-10 10:00:00', 500000, 'transfer', 'in', 'Pembayaran piutang');
        RincianAwal::create(['badan_usaha_id' => $this->bu->id, 'jenis' => 'piutang', 'sumber_id' => $lama, 'akun_id' => $this->akun('1202')->id, 'nilai' => 500000]);
        $this->proses($lama);
        $this->assertSame(['1102' => 500000.0, '1202' => -500000.0], $this->saldo());

        $ulang = $this->invoice('2027-01-10 10:00:00', [['tindakan', 100000]]);
        $this->uang($ulang, '2027-01-10 10:00:00', 100000);
        DB::table('finance_invoice_edit_logs')->insert(['invoice_id' => $ulang, 'reason' => 'x', 'old_values' => json_encode(['transaction_date' => '2026-12-15 10:00']), 'new_values' => '{}']);
        $this->proses($ulang);
        $this->assertArrayHasKey('jual_ulang', $this->masalah());
        $this->assertCount(0, $this->berlaku($ulang));
        Cek::where('kode', 'jual_ulang')->update(['diterima_at' => now(), 'diterima_oleh' => $this->user->id, 'alasan' => 'Memang baru']);
        $this->proses($ulang);
        $this->assertCount(2, $this->berlaku($ulang));
        $this->assertSame([], $this->masalah(), 'stays accepted');
    }

    public function test_deleted_invoice_and_trial_run(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]]);
        $this->uang($id, '2027-03-05 10:00:00', 50000);
        $r = $this->malam(true);
        $this->assertSame([2, 0], [$r['dibuat'], $this->jumlahJurnal()], 'a trial writes nothing');
        $this->assertSame(0, DB::table('akuntansi_proses')->count());
        $this->malam();
        DB::table('finance_transactions')->where('invoice_id', $id)->delete();
        DB::table('finance_invoice_items')->where('invoice_id', $id)->delete();
        DB::table('finance_invoices')->where('id', $id)->delete();
        $this->assertSame(2, $this->malam()['dibalik']);
        $this->assertSame([], $this->saldo());
    }

    public function test_automatic_journal_is_not_reversed_by_hand(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]]);
        $this->uang($id, '2027-03-05 10:00:00', 50000);
        $this->proses($id);
        $this->assertDitolak('Koreksi transaksinya', fn () => app(JurnalService::class)->balik($this->berlaku($id)[0], '2027-04-10', $this->user, 'x'));
    }

    // ---------- packages

    /** A package of 3 sessions for 900.000, bought at the first one. @return array{0: int, 1: int, 2: int, 3: string} invoice, usage, item, visit */
    private function paket(string $waktu, array $ganti = []): array
    {
        $tindakan = DB::table('erm_tindakan')->insertGetId(['nama' => 'Laser', 'harga' => 900000, 'multi_visit_total' => 3, 'spesialis_id' => DB::table('erm_tindakan')->value('spesialis_id')]);
        $kunjungan = $this->kunjungan($waktu);
        $usage = DB::table('erm_multi_visit_usages')->insertGetId(['pasien_id' => 1, 'tindakan_id' => $tindakan, 'first_visitation_id' => $kunjungan, 'total' => 3, 'used' => 1]);
        $riwayat = $this->sesi($usage, $kunjungan, $waktu);
        $invoice = $this->invoice($waktu, [['tindakan', 900000, 900000, $riwayat]], $ganti, $kunjungan);
        DB::table('finance_invoice_items')->where('invoice_id', $invoice)->update(['billable_type' => 'App\Models\ERM\RiwayatTindakan']);
        $this->uang($invoice, $waktu, (float) DB::table('finance_invoices')->where('id', $invoice)->value('total_amount'));

        return [$invoice, $usage, DB::table('finance_invoice_items')->where('invoice_id', $invoice)->value('id'), $kunjungan];
    }

    private function sesi(int $usage, string $kunjungan, string $waktu): int
    {
        return DB::table('erm_riwayat_tindakan')->insertGetId(['visitation_id' => $kunjungan, 'tanggal_tindakan' => substr($waktu, 0, 10), 'tindakan_id' => DB::table('erm_multi_visit_usages')->where('id', $usage)->value('tindakan_id'), 'multi_visit_usage_id' => $usage, 'created_at' => $waktu]);
    }

    public function test_package_is_earned_per_session(): void
    {
        [$invoice, $usage] = $this->paket('2027-02-01 10:00:00', ['discount' => 90000]);
        $this->proses($invoice);
        $this->assertSame(['1101' => 810000.0, '2210' => -540000.0, '4101' => -360000.0, '4108' => 90000.0], $this->saldo(), 'net 270.000 of 810.000 earned');

        $kunjungan = $this->kunjungan('2027-02-15');
        $this->sesi($usage, $kunjungan, '2027-02-15 10:00:00');
        $gratis = $this->invoice('2027-02-15 10:00:00', [['tindakan', 0]], ['subtotal' => 0], $kunjungan);
        $this->proses($gratis);
        $this->assertSame(-270000.0, $this->saldo()['2210']);
        $this->assertSame('2027-02-15', Jurnal::where('keterangan', 'like', 'Sesi 2/3%')->first()->tanggal->toDateString());

        DB::table('erm_visitations')->where('id', $kunjungan)->update(['status_kunjungan' => \App\Models\ERM\Visitation::STATUS_DIBATALKAN]);
        $this->malam();
        $this->assertSame(-540000.0, $this->saldo()['2210'], 'a cancelled session is owed again');
    }

    public function test_retur_of_a_partly_used_package(): void
    {
        [$invoice, $usage, $item] = $this->paket('2027-02-01 10:00:00');
        $this->proses($invoice);
        $this->ubah('erm_multi_visit_usages', $usage, ['total' => 1]);
        $this->retur($invoice, '2027-02-10 10:00:00', 500000, $item);
        $this->uang($invoice, '2027-02-10 10:00:00', 500000, 'cash', 'out', 'Retur pembelian');
        $this->ubah('finance_invoices', $invoice, ['retur_amount' => 500000]);
        $this->malam();
        $this->assertSame(['1101' => 400000.0, '4101' => -300000.0, '4105' => -100000.0], $this->saldo(), '600.000 unused, 500.000 given back');
    }

    public function test_sessions_of_a_package_from_before_the_books(): void
    {
        [, $usage] = $this->paket('2026-12-10 10:00:00');
        $this->sesi($usage, $this->kunjungan('2027-01-15'), '2027-01-15 10:00:00');
        $this->malam();
        $this->assertSame(['2210' => 300000.0, '4101' => -300000.0], $this->saldo());
    }

    public function test_books_equal_the_omset_and_cash_reports(): void
    {
        $hari = fn (int $i) => sprintf('2027-02-%02d 10:00:00', $i);
        foreach (range(1, 6) as $i) {
            $id = $this->invoice($hari($i), [['tindakan', 100000 * $i, 90000 * $i], ['obat', 33333.33], ['lab', 50000]], ['total_amount' => ceil(90000 * $i + 83333.33)]);
            $this->uang($id, $hari($i), ceil(90000 * $i + 83333.33), ['cash', 'qris', 'transfer'][$i % 3]);
            if ($i === 4) {
                $this->retur($id, $hari(5), 33333);
                $this->uang($id, $hari(5), 33333, 'cash', 'out', 'Retur pembelian');
            }
        }
        $this->malam();
        foreach (range(1, 6) as $i) {
            $tanggal = substr($hari($i), 0, 10);
            $c = Carbon::parse($tanggal);
            $omset = DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akuntansi_akun as a', 'a.id', '=', 'b.akun_id')
                ->where('j.tanggal', $tanggal)->where('a.kode', 'like', '4%')->selectRaw('SUM(b.kredit - b.debit) as n')->value('n');
            $this->assertEqualsWithDelta(Revenue::total($c, $c->copy()->endOfDay(), $this->klinik->klinik_id), (float) $omset, 0.001, $tanggal);
        }
    }

    public function test_reminders_without_an_invoice(): void
    {
        DB::table('finance_transactions')->insert(['tanggal' => '2027-03-01 10:00:00', 'jumlah' => 75000, 'jenis_transaksi' => 'in', 'metode_bayar' => 'cash', 'deskripsi' => 'Titipan']);
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]], ['payment_method' => 'qris']);
        $this->uang($id, '2027-03-05 10:00:00', 50000, 'qris');
        $tunai = $this->invoice('2027-03-05 10:00:00', [['obat', 50000]]);
        $this->uang($tunai, '2027-03-05 10:00:00', 50000);
        $this->malam();
        $m = $this->masalah();
        $this->assertStringContainsString('Rp 75.000', $m['transaksi_lepas']);
        $this->assertStringContainsString('QRIS 05/03/2027', $m['belum_cair']);
        $this->assertStringContainsString('1 hari belum dihitung (05/03)', $m['tutup_kasir']);
    }
}
