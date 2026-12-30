<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Jurnal;
use App\Services\Akuntansi\AkunService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PemetaanService;
use App\Services\Akuntansi\SaldoAwalService;

class PemetaanSaldoAwalTest extends AkuntansiTestCase
{
    public function test_most_specific_mapping_wins(): void
    {
        $service = app(PemetaanService::class);
        $isi = fn (string $kode) => [['kunci' => 'pendapatan_obat', 'rujukan' => '', 'akun_id' => $this->akun($kode)->id]];
        $cari = fn (int $bu, int $unit = 0) => $service->cari('pendapatan_obat', '', $bu, $unit)->kode;

        $this->assertSame('4102', $cari($this->bu->id, $this->klinik->id));
        $service->simpan($this->bu->id, 0, $isi('4105'), $this->user);
        $service->simpan($this->bu->id, $this->klinik->id, $isi('4101'), $this->user);
        $this->assertSame('4101', $cari($this->bu->id, $this->klinik->id));
        $this->assertSame('4105', $cari($this->bu->id, $this->umum->id));
        $this->assertSame('4102', $cari($this->badanUsaha('Usaha Dua', 'US2')->id));

        $service->simpan($this->bu->id, $this->klinik->id, [['kunci' => 'pendapatan_obat', 'rujukan' => '', 'akun_id' => null]], $this->user);
        $this->assertSame('4105', $cari($this->bu->id, $this->klinik->id));
    }

    public function test_wrong_accounts_are_refused(): void
    {
        $service = app(PemetaanService::class);
        $kas = [['kunci' => 'metode_bayar', 'rujukan' => 'cash', 'akun_id' => $this->kas->akun_id]];
        $this->assertDitolak('per badan usaha', fn () => $service->simpan(0, 0, $kas, $this->user));
        $this->assertDitolak('tidak cocok', fn () => $service->simpan(0, 0, [['kunci' => 'persediaan', 'rujukan' => '', 'akun_id' => $this->akun('6101')->id]], $this->user));
        $this->assertDitolak('tidak dikenal', fn () => $service->simpan(0, 0, [['kunci' => 'ngawur', 'rujukan' => '', 'akun_id' => 1]], $this->user));
        $this->assertNull($service->cari('metode_bayar', 'cash', $this->bu->id));

        // money of one company may arrive in the account of another
        $dua = $this->badanUsaha('Usaha Dua', 'US2');
        $service->simpan($dua->id, 0, $kas, $this->user);
        $this->assertSame($this->kas->akun_id, $service->cari('metode_bayar', 'cash', $dua->id)->id);
    }

    public function test_opening_balance_difference_goes_to_its_own_account(): void
    {
        $service = app(SaldoAwalService::class);
        $jurnalService = app(JurnalService::class);
        $jurnal = $service->simpan($this->bu, [
            ['akun_id' => $this->kas->akun_id, 'debit' => '1000000'],
            ['akun_id' => $this->akun('2101')->id, 'kredit' => '400000.25'],
            ['akun_id' => $this->akun('1301')->id, 'debit' => ''],
        ], $this->user);
        $this->assertSame(2 + 1, $jurnal->baris()->count());

        // the same draft is changed, not a second one made
        $jurnal2 = $service->simpan($this->bu, [['akun_id' => $this->kas->akun_id, 'debit' => '900000']], $this->user);
        $this->assertSame($jurnal->id, $jurnal2->id);

        $jurnal = $jurnalService->setujui($jurnalService->ajukan($jurnal2, $this->user), $this->user);
        $this->assertSame('SA/US1/2027/01/0001', $jurnal->nomor);
        $this->assertSame(90000000, app(AkunService::class)->saldo()[$this->akun('3104')->id]);
        $this->assertDitolak('sudah disetujui', fn () => $service->simpan($this->bu, [['akun_id' => $this->kas->akun_id, 'debit' => '1']], $this->user));

        $jurnalService->balik($jurnal, '2027-01-01', $this->user, 'Salah hitung');
        $this->assertNull($service->aktif($this->bu));
        $this->assertSame('900000.00', $service->isi($this->bu)[$this->kas->akun_id]->debit, 'the form starts from the old amounts');
        $baru = $service->simpan($this->bu, [['akun_id' => $this->kas->akun_id, 'debit' => '950000']], $this->user);
        $this->assertNotSame($jurnal->id, $baru->id);
        $this->assertSame(Jurnal::DRAF, $baru->status);
    }

    public function test_opening_balance_only_takes_balance_sheet_accounts(): void
    {
        $service = app(SaldoAwalService::class);
        $this->assertDitolak('akun neraca', fn () => $service->simpan($this->bu, [['akun_id' => $this->akun('6101')->id, 'debit' => '5']], $this->user));
        $this->assertDitolak('Belum ada saldo', fn () => $service->simpan($this->bu, [['akun_id' => $this->kas->akun_id, 'debit' => '0']], $this->user));
        $kode = $service->akun($this->bu)->pluck('kode');
        $this->assertContains('1101', $kode);
        $this->assertNotContains('3104', $kode);
        $this->assertNotContains('6101', $kode);
    }
}
