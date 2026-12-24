<?php

namespace Tests\Unit\Marketing;

use App\Support\Marketing\Closing;
use PHPUnit\Framework\TestCase;

class ClosingTest extends TestCase
{
    public function test_target_line_with_percentage(): void
    {
        $out = Closing::ringkasan([['nama' => 'Pasien baru', 'target' => 200, 'realisasi' => 120, 'persen' => 60, 'satuan' => 'pasien']], 0, null);
        $this->assertStringContainsString('- Pasien baru: 120 dari 200 pasien (60%)', $out);
    }

    public function test_evaluasi_keeps_figures_and_note_apart(): void
    {
        $e = Closing::gabung("Target vs capaian:\n- A: 1 dari 2", " Bagus \nlanjutkan", '24 Des 2026');
        $this->assertSame(['ringkasan' => "Ringkasan per 24 Des 2026\nTarget vs capaian:\n- A: 1 dari 2", 'catatan' => "Bagus \nlanjutkan"], Closing::pisah($e));
        $this->assertSame('Baru', Closing::pisah(Closing::gantiCatatan($e, 'Baru'))['catatan']);
        $this->assertStringContainsString('- A: 1 dari 2', Closing::gantiCatatan($e, 'Baru'));
    }

    public function test_older_evaluasi_is_all_note(): void
    {
        $this->assertSame(['ringkasan' => null, 'catatan' => 'Teks lama'], Closing::pisah('Teks lama'));
        $this->assertSame(['ringkasan' => null, 'catatan' => ''], Closing::pisah(null));
        $this->assertSame('Baru', Closing::gantiCatatan('Teks lama', 'Baru'));
    }

    public function test_target_without_data(): void
    {
        $out = Closing::ringkasan([['nama' => 'Leads', 'target' => 50, 'realisasi' => null, 'persen' => null, 'satuan' => 'leads']], 0, null);
        $this->assertStringContainsString('- Leads: belum ada data (target 50 leads)', $out);
    }

    public function test_spent_not_recorded(): void
    {
        $out = Closing::ringkasan([], 2000000, null);
        $this->assertStringContainsString('Anggaran Rp 2.000.000, terpakai belum dicatat', $out);
    }

    public function test_rupiah_target_puts_rp_in_front(): void
    {
        $out = Closing::ringkasan([['nama' => 'Omset', 'target' => 5000000, 'realisasi' => 2500000, 'persen' => 50, 'satuan' => 'Rp']], 0, null);
        $this->assertStringContainsString('- Omset: Rp 2.500.000 dari Rp 5.000.000 (50%)', $out);
    }

    public function test_spent_over_budget(): void
    {
        $out = Closing::ringkasan([], 2000000, 2300000);
        $this->assertStringContainsString('Anggaran Rp 2.000.000, terpakai Rp 2.300.000 (115%)', $out);
    }
}
