<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\TutupKasir;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\KasService;
use App\Services\Akuntansi\Otomatis\Pemicu;
use App\Services\Akuntansi\PengaturanService;
use App\Services\Akuntansi\TutupKasirService;

class KasTest extends TransaksiTestCase
{
    private KasService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(KasService::class);
    }

    private function isi(array $ganti = []): array
    {
        return $ganti + ['jenis' => 'kas_keluar', 'kas_bank_id' => $this->kas->id, 'tanggal' => '2027-03-05', 'jumlah' => '150000', 'akun_id' => $this->akun('6104')->id, 'unit_id' => $this->klinik->id, 'keterangan' => 'Beli galon'];
    }

    public function test_cash_out_counts_after_approval(): void
    {
        $j = $this->service->masukKeluar($this->isi(), $this->user, null, 'akuntansi/x.jpg');
        $this->assertSame([Jurnal::MENUNGGU, 'akuntansi/x.jpg'], [$j->status, $j->fresh()->lampiran]);
        $this->assertSame(0, $this->service->saldo()[$this->kas->akun_id]);
        $j = app(JurnalService::class)->setujui($j, $this->user);
        $this->assertSame('KK/US1/2027/03/0001', $j->nomor);
        $this->assertSame(-15000000, $this->service->saldo()[$this->kas->akun_id]);

        $masuk = $this->service->masukKeluar($this->isi(['jenis' => 'kas_masuk', 'akun_id' => $this->akun('3101')->id, 'unit_id' => null, 'tanggal' => '2027-03-06', 'jumlah' => '1000000']), $this->user);
        $this->assertSame('KM/US1/2027/03/0001', app(JurnalService::class)->setujui($masuk, $this->user)->nomor);
        $m = $this->service->mutasi($this->kas, '2027-03-06', '2027-03-31');
        $this->assertSame([-15000000, 1, 85000000], [$m['awal'], count($m['baris']), $m['akhir']]);
    }

    public function test_cash_out_rules(): void
    {
        $this->assertDitolak('pakai Setor / Transfer', fn () => $this->service->masukKeluar($this->isi(['akun_id' => $this->bank->akun_id]), $this->user));
        $this->assertDitolak('lebih dari 0', fn () => $this->service->masukKeluar($this->isi(['jumlah' => '0']), $this->user));
        $this->assertDitolak('pilih unit', fn () => $this->service->masukKeluar($this->isi(['unit_id' => null]), $this->user));
        $this->assertSame(0, Jurnal::count(), 'nothing half saved');
    }

    public function test_transfer_inside_and_between_companies(): void
    {
        $j = $this->service->transfer(['dari_id' => $this->kas->id, 'ke_id' => $this->bank->id, 'tanggal' => '2027-03-05', 'jumlah' => '200000'], $this->user);
        $this->assertSame(['KT/US1/2027/03/0001', 'Setor Kas Satu ke Bank Satu'], [$j->nomor, $j->keterangan]);
        $this->assertSame(['1101' => -200000.0, '1102' => 200000.0], $this->saldo());

        $dua = $this->badanUsaha('Usaha Dua', 'US2');
        $bankDua = $this->kasBank($dua, 'Bank Dua');
        $j = $this->service->transfer(['dari_id' => $this->bank->id, 'ke_id' => $bankDua->id, 'tanggal' => '2027-03-05', 'jumlah' => '150000'], $this->user);
        $this->assertSame(150000.0, $this->saldo()['1205']);
        $this->assertSame(-150000.0, $this->saldo($dua->id)['2208']);

        $this->service->transfer(['dari_id' => $bankDua->id, 'ke_id' => $this->bank->id, 'tanggal' => '2027-03-06', 'jumlah' => '50000', 'melunasi' => true], $this->user);
        $this->assertSame(100000.0, $this->saldo()['1205']);
        $this->assertSame(-100000.0, $this->saldo($dua->id)['2208']);

        app(JurnalService::class)->balik($j, '2027-03-07', $this->user, 'Salah rekening');
        $this->assertSame(-50000.0, $this->saldo()['1205'], 'both halves are undone');
        $this->assertSame(50000.0, $this->saldo($dua->id)['2208']);
    }

    /** QRIS money of two units, one day. */
    private function qris(): array
    {
        $klinikDua = \Illuminate\Support\Facades\DB::table('erm_klinik')->where('report_cutoff_time', '00:00:00')->where('id', '!=', $this->klinik->klinik_id)->value('id');
        $unitDua = app(PengaturanService::class)->simpanUnit(['badan_usaha_id' => $this->bu->id, 'nama' => 'Klinik Dua', 'jenis' => 'klinik', 'klinik_id' => $klinikDua, 'is_active' => true], $this->user);
        foreach ([[300000, null], [100000, $klinikDua]] as [$jumlah, $klinik]) {
            $id = $this->invoice('2027-03-05 10:00:00', [['obat', $jumlah]], ['payment_method' => 'qris'], $this->kunjungan('2027-03-05', $klinik));
            $this->uang($id, '2027-03-05 10:00:00', $jumlah, 'qris');
            Pemicu::invoice($id);
        }

        return [$unitDua];
    }

    public function test_payout_with_a_fee(): void
    {
        [$unitDua] = $this->qris();
        $belum = $this->service->belumCair($this->bu->id);
        $this->assertCount(2, $belum);
        $this->assertSame(['QRIS 05/03/2027 (Klinik Dua)', 'QRIS 05/03/2027 (Klinik Satu)'], array_column($belum, 'label'));
        $baris = array_map(fn ($b) => ['akun_id' => $b['akun_id'], 'unit_id' => $b['unit_id'], 'kunci' => $b['kunci'], 'jumlah' => (string) ($b['sen'] / 100)], $belum);
        $data = ['badan_usaha_id' => $this->bu->id, 'ke_id' => $this->bank->id, 'tanggal' => '2027-03-06', 'diterima' => '397200', 'baris' => $baris];

        $this->assertDitolak('lebih besar dari dana', fn () => $this->service->cairkan(['diterima' => '400001'] + $data, $this->user));
        $this->assertDitolak('sebelum tanggal pembayaran', fn () => $this->service->cairkan(['tanggal' => '2027-03-04'] + $data, $this->user));
        $j = $this->service->cairkan($data, $this->user);
        $this->assertSame([], $this->service->belumCair());
        $this->assertSame(['1102' => 397200.0, '4102' => -400000.0, '6112' => 2800.0], $this->saldo());
        $this->assertSame(['700.00', '2100.00'], [
            $j->baris()->where('akun_id', $this->akun('6112')->id)->where('unit_id', $unitDua->id)->value('debit'),
            $j->baris()->where('akun_id', $this->akun('6112')->id)->where('unit_id', $this->klinik->id)->value('debit'),
        ]);
        $this->assertDitolak('sudah dicatat cair', fn () => $this->service->cairkan($data, $this->user));

        app(JurnalService::class)->balik($j, '2027-03-08', $this->user, 'Salah');
        $this->assertCount(2, $this->service->belumCair(), 'can be recorded again');
    }

    // ---------- Tutup Kasir

    private function tunai(int $jumlah, string $waktu = '2027-03-05 10:00:00'): int
    {
        $id = $this->invoice($waktu, [['obat', $jumlah]]);
        $this->uang($id, $waktu, $jumlah);

        return $id;
    }

    public function test_count_that_matches_and_missed_journals_are_made_first(): void
    {
        $this->tunai(150000); // its journal was missed
        $s = app(TutupKasirService::class);
        $kas = $s->laci()->first();
        $this->assertSame($this->klinik->id, $kas->unit_id);
        $t = $s->hitung($kas, '2027-03-05', [100000 => 1, 50000 => '1', 20000 => ''], null, $this->user);
        $this->assertSame([TutupKasir::COCOK, '150000.00'], [$t->status, $t->fresh()->saldo_buku]);
        $this->assertSame([], $s->belumDihitung($kas));
    }

    public function test_short_and_over_counts_are_booked_after_approval(): void
    {
        Pemicu::invoice($this->tunai(150000));
        $s = app(TutupKasirService::class);
        $kas = $s->laci()->first();
        $t = $s->hitung($kas, '2027-03-05', [100000 => 1], null, $this->user);
        $this->assertSame(TutupKasir::MENUNGGU, $t->status);
        $this->assertDitolak('belum diisi', fn () => $s->setujui($t, $this->user));
        $s->jelaskan($t, 'Uang kembalian salah', $this->user);
        $t = $s->setujui($t, $this->user);
        $this->assertSame('JP/US1/2027/03/0001', $t->jurnal->nomor);
        $this->assertSame(['1101' => 100000.0, '4102' => -150000.0, '6115' => 50000.0], $this->saldo());
        $this->assertDitolak('tidak bisa diulang', fn () => $s->hitung($kas, '2027-03-05', [], null, $this->user));

        // the next day starts from what was really there
        Pemicu::invoice($this->tunai(20000, '2027-03-06 10:00:00'));
        $lebih = $s->hitung($kas, '2027-03-06', [100000 => 1, 20000 => 1, 5000 => 1], 'Tip', $this->user);
        $this->assertSame('120000.00', $lebih->saldo_buku);
        $s->setujui($lebih, $this->user);
        $this->assertSame(['1101' => 125000.0, '4102' => -170000.0, '6115' => 45000.0], $this->saldo());
    }

    public function test_difference_explained_by_a_late_cash_out(): void
    {
        Pemicu::invoice($this->tunai(150000));
        $s = app(TutupKasirService::class);
        $kas = $s->laci()->first();
        $keluar = $this->service->masukKeluar($this->isi(['jumlah' => '50000']), $this->user);
        $this->assertSame(-5000000, $s->kasMenunggu($kas, '2027-03-05'));
        $t = $s->hitung($kas, '2027-03-05', [100000 => 1], 'Kas keluar belum disetujui', $this->user);
        $this->assertSame(TutupKasir::MENUNGGU, $t->status);
        app(JurnalService::class)->setujui($keluar, $this->user);
        $t = $s->setujui($t, $this->user);
        $this->assertSame([TutupKasir::COCOK, null], [$t->status, $t->jurnal_id]);
    }

    public function test_count_refuses_wrong_input(): void
    {
        $s = app(TutupKasirService::class);
        $kas = $s->laci()->first();
        $this->assertDitolak('belum tiba', fn () => $s->hitung($kas, '2027-04-11', [], null, $this->user));
        $this->assertDitolak('belum dimulai', fn () => $s->hitung($kas, '2026-12-31', [], null, $this->user));
        $this->assertDitolak('tidak valid', fn () => $s->hitung($kas, '2027-03-05', [100000 => '-1'], null, $this->user));
    }
}
