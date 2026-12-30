<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Periode;
use App\Models\Akuntansi\Proses;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PeriodeService;

class PeriodeTest extends AkuntansiTestCase
{
    private function bulan(int $bulan, int $tahun = 2027): Periode
    {
        return app(PeriodeService::class)->tahun($this->bu, $tahun)->firstWhere('bulan', $bulan);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Proses::create(['mulai' => now(), 'selesai' => now()]); // every transaction so far was checked
    }

    public function test_dates_outside_the_books_are_refused(): void
    {
        $service = app(JurnalService::class);
        $this->assertDitolak('dimulai 01/01/2027', fn () => $service->simpan($this->isiJurnal(['tanggal' => '2026-12-31']), $this->user));
        $this->assertDitolak('terlalu jauh', fn () => $service->simpan($this->isiJurnal(['tanggal' => '2207-01-05']), $this->user));
        $this->assertSame(12, app(PeriodeService::class)->tahun($this->bu, 2027)->count());
        $this->assertSame(0, app(PeriodeService::class)->tahun($this->bu, 2026)->count());
        $this->assertSame(6, app(PeriodeService::class)->tahun($this->badanUsaha('Tengah', 'TGH', '2027-07-01'), 2027)->count());
    }

    public function test_closed_month_refuses_everything_and_opens_again_with_a_reason(): void
    {
        $periode = app(PeriodeService::class);
        $service = app(JurnalService::class);
        $jurnal = $this->disetujui();
        $this->assertDitolak('Tutup dulu bulan Januari 2027', fn () => $periode->tutup($this->bulan(2), $this->user));
        $periode->tutup($this->bulan(1), $this->user);

        $this->assertDitolak('Januari 2027 sudah ditutup', fn () => $service->simpan($this->isiJurnal(), $this->user));
        $this->assertDitolak('Januari 2027 sudah ditutup', fn () => $service->balik($jurnal, '2027-01-31', $this->user, 'x'));
        $service->balik($jurnal, '2027-02-01', $this->user, 'x');

        $periode->tutup($this->bulan(2), $this->user);
        $this->assertDitolak('Buka dulu bulan Februari 2027', fn () => $periode->buka($this->bulan(1), $this->user, 'Koreksi'));
        $this->assertDitolak('Alasan', fn () => $periode->buka($this->bulan(2), $this->user, ''));
        $periode->buka($this->bulan(2), $this->user, 'Koreksi');
        $this->assertFalse($this->bulan(2)->isTutup());
    }

    public function test_month_waits_for_the_transactions(): void
    {
        $periode = app(PeriodeService::class);
        Proses::query()->update(['mulai' => '2027-01-31 04:30:00']);
        $this->assertDitolak('belum diperiksa lengkap', fn () => $periode->tutup($this->bulan(1), $this->user));
        Proses::query()->update(['mulai' => '2027-02-01 04:30:00']);
        Cek::catat('pemetaan', 'invoice', 1, 'QRIS belum punya akun', $this->bu->id, '2027-01-20');
        $this->assertDitolak('1 transaksi yang belum bisa dijurnal', fn () => $periode->tutup($this->bulan(1), $this->user));
        Cek::catat('pemetaan', 'invoice', 1, 'QRIS belum punya akun', $this->bu->id, '2027-02-20'); // a later month
        $this->assertTrue($periode->tutup($this->bulan(1), $this->user)->isTutup());
    }

    public function test_month_with_unfinished_journals_or_still_running_cannot_close(): void
    {
        $service = app(JurnalService::class);
        $draf = $service->simpan($this->isiJurnal(), $this->user);
        $this->assertDitolak('Sewa gedung (Draf)', fn () => app(PeriodeService::class)->tutup($this->bulan(1), $this->user));
        $service->hapus($draf, $this->user);
        foreach ([1, 2, 3] as $b) {
            app(PeriodeService::class)->tutup($this->bulan($b), $this->user);
        }
        $this->assertDitolak('belum selesai', fn () => app(PeriodeService::class)->tutup($this->bulan(4), $this->user));
    }
}
