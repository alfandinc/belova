<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Unit;
use App\Models\User;
use App\Services\Akuntansi\AkunService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Runs on the local database inside a transaction that is rolled back; the akuntansi tables are emptied in it first.
 * Run without the config / route cache:
 *   XDEBUG_MODE=off APP_CONFIG_CACHE=storage/x.php APP_ROUTES_CACHE=storage/y.php php artisan test tests/Feature/Akuntansi
 */
abstract class AkuntansiTestCase extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected BadanUsaha $bu;
    protected Unit $umum;
    protected Unit $klinik;
    protected KasBank $kas;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (['cek', 'proses', 'tutup_kasir', 'rincian_awal', 'riwayat', 'jurnal_baris', 'jurnal', 'periode', 'pemetaan', 'kas_bank', 'akun', 'unit', 'badan_usaha'] as $t) {
            DB::table("akuntansi_{$t}")->delete();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        Carbon::setTestNow('2027-04-10 09:00:00');
        $this->user = User::orderBy('id')->firstOrFail();
        app(AkunService::class)->pasangStandar($this->user);
        $this->bu = $this->badanUsaha('Usaha Satu', 'US1');
        $this->umum = $this->bu->unit()->firstOrFail();
        $this->klinik = app(PengaturanService::class)->simpanUnit([
            'badan_usaha_id' => $this->bu->id, 'nama' => 'Klinik Satu', 'jenis' => 'klinik', 'klinik_id' => DB::table('erm_klinik')->min('id'), 'is_active' => true,
        ], $this->user);
        $this->kas = $this->kasBank($this->bu, 'Kas Satu');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function badanUsaha(string $nama, string $kode, string $mulai = '2027-01-01'): BadanUsaha
    {
        return app(PengaturanService::class)->simpanBadanUsaha(
            ['nama' => $nama, 'kode' => $kode, 'npwp' => null, 'is_pkp' => false, 'tanggal_mulai' => $mulai, 'is_active' => true], $this->user
        );
    }

    protected function kasBank(BadanUsaha $bu, string $nama): KasBank
    {
        return app(PengaturanService::class)->simpanKasBank($this->isiKas($bu, $nama), $this->user);
    }

    protected function isiKas(BadanUsaha $bu, string $nama, bool $aktif = true): array
    {
        return ['badan_usaha_id' => $bu->id, 'jenis' => 'kas', 'nama' => $nama, 'nama_bank' => null, 'no_rekening' => null, 'atas_nama' => null, 'is_active' => $aktif];
    }

    protected function akun(string $kode): Akun
    {
        return Akun::where('kode', $kode)->firstOrFail();
    }

    /** Rent paid in cash, unless other lines are given. */
    protected function isiJurnal(array $ganti = []): array
    {
        return $ganti + [
            'badan_usaha_id' => $this->bu->id, 'tanggal' => '2027-01-05', 'jenis' => 'umum', 'keterangan' => 'Sewa gedung', 'referensi' => null,
            'baris' => [
                ['akun_id' => $this->akun('6104')->id, 'unit_id' => $this->klinik->id, 'debit' => '1500000.50'],
                ['akun_id' => $this->kas->akun_id, 'kredit' => '1500000.50'],
            ],
        ];
    }

    protected function disetujui(array $ganti = [])
    {
        $service = app(JurnalService::class);

        return $service->setujui($service->ajukan($service->simpan($this->isiJurnal($ganti), $this->user), $this->user), $this->user);
    }

    protected function assertDitolak(string $potongan, callable $aksi): void
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            $this->assertStringContainsString($potongan, implode(' ', array_merge(...array_values($e->errors()))));

            return;
        }
        $this->fail("Seharusnya ditolak dengan: {$potongan}");
    }
}
