<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Pemetaan;
use App\Services\Akuntansi\AkunService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PemetaanService;
use App\Services\Akuntansi\PengaturanService;
use App\Support\Akuntansi\KunciPemetaan;

class PengaturanTest extends AkuntansiTestCase
{
    private function isiAkun(array $ganti = []): array
    {
        return $ganti + ['parent_id' => $this->akun('6100')->id, 'kode' => '6150', 'nama' => 'Beban Laundry', 'kategori' => 'beban', 'kontra' => false, 'is_induk' => false, 'is_active' => true];
    }

    public function test_standard_chart_is_installed_once_with_its_default_mapping(): void
    {
        $this->assertDitolak('sudah berisi', fn () => app(AkunService::class)->pasangStandar($this->user));
        $this->assertSame('D', $this->akun('4109')->saldo_normal);
        $this->assertSame('K', $this->akun('1602')->saldo_normal);
        $bawaan = array_filter(KunciPemetaan::semua(), fn ($k) => $k['bawaan'] !== null);
        $this->assertSame(count($bawaan), Pemetaan::count());
        foreach ($bawaan as $k) {
            $this->assertContains($this->akun($k['bawaan'])->kategori, $k['kategori'], $k['label']);
        }
    }

    public function test_kas_bank_gets_its_own_account(): void
    {
        $this->assertSame('1101', $this->kas->akun->kode);
        $dua = $this->kasBank($this->bu, 'Bank Dua');
        $this->assertSame('1102', $dua->akun->kode);
        app(PengaturanService::class)->simpanKasBank($this->isiKas($this->bu, 'Bank Baru'), $this->user, $dua);
        $this->assertSame('Bank Baru', $dua->akun->fresh()->nama);
        app(PengaturanService::class)->hapusKasBank($dua, $this->user);
        $this->assertFalse(Akun::where('kode', '1102')->exists());
    }

    public function test_mapped_kas_bank_cannot_be_removed_or_switched_off(): void
    {
        app(PemetaanService::class)->simpan($this->bu->id, 0, [['kunci' => 'metode_bayar', 'rujukan' => 'cash', 'akun_id' => $this->kas->akun_id]], $this->user);
        $service = app(PengaturanService::class);
        $this->assertDitolak('masih dipakai di Pemetaan', fn () => $service->simpanKasBank($this->isiKas($this->bu, 'Kas Satu', false), $this->user, $this->kas));
        $this->assertDitolak('masih dipakai di Pemetaan', fn () => $service->hapusKasBank($this->kas, $this->user));
    }

    public function test_code_and_start_date_are_fixed_once_there_is_a_journal(): void
    {
        $service = app(PengaturanService::class);
        $isi = fn (array $g) => $g + ['nama' => 'Usaha Satu', 'kode' => 'US1', 'npwp' => null, 'is_pkp' => false, 'tanggal_mulai' => '2027-01-01', 'is_active' => true];
        $this->assertDitolak('tanggal 1', fn () => $service->simpanBadanUsaha($isi(['tanggal_mulai' => '2027-02-15']), $this->user, $this->bu));
        $service->simpanBadanUsaha($isi(['tanggal_mulai' => '2027-02-01']), $this->user, $this->bu);
        $service->simpanBadanUsaha($isi([]), $this->user, $this->bu);

        app(JurnalService::class)->simpan($this->isiJurnal(), $this->user);
        $this->assertDitolak('sudah ada jurnalnya', fn () => $service->simpanBadanUsaha($isi(['tanggal_mulai' => '2027-02-01']), $this->user, $this->bu));
        $this->assertDitolak('sudah ada jurnalnya', fn () => $service->simpanBadanUsaha($isi(['kode' => 'BARU']), $this->user, $this->bu));
        $this->assertSame('Ganti Nama', $service->simpanBadanUsaha($isi(['nama' => 'Ganti Nama']), $this->user, $this->bu)->nama);
        $this->assertDitolak('sudah punya jurnal', fn () => $service->hapusBadanUsaha($this->bu, $this->user));
    }

    public function test_units(): void
    {
        $service = app(PengaturanService::class);
        $dua = $this->badanUsaha('Usaha Dua', 'US2');
        $isi = ['badan_usaha_id' => $dua->id, 'nama' => 'Klinik', 'jenis' => 'klinik', 'klinik_id' => $this->klinik->klinik_id, 'is_active' => true];
        $this->assertDitolak('sudah menjadi unit Usaha Satu', fn () => $service->simpanUnit($isi, $this->user));
        $this->assertDitolak('selalu ada', fn () => $service->simpanUnit(['is_active' => false, 'badan_usaha_id' => $this->bu->id, 'nama' => 'Umum', 'jenis' => 'umum'], $this->user, $this->umum));

        $this->disetujui();
        $this->assertDitolak('tidak bisa pindah', fn () => $service->simpanUnit($isi, $this->user, $this->klinik));
        $this->assertDitolak('sudah dipakai', fn () => $service->hapusUnit($this->klinik, $this->user));
    }

    public function test_used_accounts_are_protected(): void
    {
        $service = app(AkunService::class);
        $laundry = $service->simpan($this->isiAkun(), $this->user);
        $this->assertDitolak('sudah dipakai akun lain', fn () => $service->simpan($this->isiAkun(), $this->user));
        $this->assertDitolak('dibuat dari Pengaturan', fn () => $service->simpan($this->isiAkun(['parent_id' => $this->akun('1100')->id, 'kode' => '1199']), $this->user));
        $this->assertDitolak('bukan akun induk', fn () => $service->simpan($this->isiAkun(['parent_id' => $this->akun('6101')->id, 'kode' => '6151']), $this->user));

        $this->disetujui(['baris' => [
            ['akun_id' => $laundry->id, 'unit_id' => $this->klinik->id, 'debit' => '10'], ['akun_id' => $this->kas->akun_id, 'kredit' => '10'],
        ]]);
        $this->assertDitolak('sudah dipakai di jurnal', fn () => $service->hapus($laundry, $this->user));
        $this->assertDitolak('kategori', fn () => $service->simpan($this->isiAkun(['parent_id' => $this->akun('8100')->id]), $this->user, $laundry));
        $this->assertDitolak('akun induk', fn () => $service->simpan($this->isiAkun(['is_induk' => true]), $this->user, $laundry));
        $this->assertFalse($service->simpan($this->isiAkun(['is_active' => false]), $this->user, $laundry)->is_active);
        $this->assertDitolak('Pemetaan', fn () => $service->hapus($this->akun('6113'), $this->user));
        $this->assertDitolak('masih punya akun', fn () => $service->hapus($this->akun('6100'), $this->user));
    }

    public function test_setup_steps_are_listed_until_done(): void
    {
        $langkah = collect(app(PengaturanService::class)->persiapan());
        $this->assertTrue($langkah->firstWhere('label', 'Kas & bank')['selesai']);
        $this->assertFalse($langkah->firstWhere('label', 'Saldo awal')['selesai']);
    }
}
