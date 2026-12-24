<?php

namespace Tests\Unit\Marketing;

use App\Models\Marketing\ProgramTarget;
use App\Support\Marketing\TargetRollup;
use PHPUnit\Framework\TestCase;

class TargetRollupTest extends TestCase
{
    public function test_campaign_sums_its_planned_contribution_per_metric(): void
    {
        $r = TargetRollup::campaign([
            ['metrik' => 'omset_klinik', 'label' => null, 'target' => 400],
            ['metrik' => 'pasien_baru', 'label' => null, 'target' => 50],
        ]);
        $this->assertSame(['omset_klinik|' => 400.0, 'pasien_baru|' => 50.0], $r);
    }

    public function test_item_measures_never_count_towards_the_program(): void
    {
        $c = new \App\Models\Marketing\Campaign();
        $c->setRelation('targets', collect([
            new ProgramTarget(['metrik' => 'pasien_baru', 'target' => 50]),
            new ProgramTarget(['metrik' => 'pasien_baru', 'target' => 50, 'linkable_type' => 'event', 'linkable_id' => 1]),
            new ProgramTarget(['metrik' => 'pasien_event', 'target' => 80, 'linkable_type' => 'event', 'linkable_id' => 1]),
        ]));
        $this->assertSame(['pasien_baru|' => 50.0], \App\Http\Controllers\Marketing\CampaignController::totals($c));
    }

    public function test_label_is_part_of_the_key(): void
    {
        $r = TargetRollup::campaign([
            ['metrik' => 'lainnya', 'label' => 'Booth', 'target' => 2],
            ['metrik' => 'lainnya', 'label' => 'booth', 'target' => 3],
            ['metrik' => 'lainnya', 'label' => 'Brosur', 'target' => 100],
        ]);
        $this->assertSame(5.0, $r['lainnya|booth']);
        $this->assertSame(100.0, $r['lainnya|brosur']);
    }

    public function test_percent_metric_is_not_summed(): void
    {
        $r = TargetRollup::campaign([['metrik' => 'retensi', 'label' => null, 'target' => 40]]);
        $this->assertArrayHasKey('retensi|', $r);
        $this->assertNull($r['retensi|']);
    }

    public function test_program_coverage_skips_cancelled_campaigns(): void
    {
        $rows = TargetRollup::program([['metrik' => 'pasien_baru', 'label' => null, 'target' => 1200]], [
            ['status' => 'berjalan', 'totals' => ['pasien_baru|' => 600.0]],
            ['status' => 'disetujui', 'totals' => ['pasien_baru|' => 300.0]],
            ['status' => 'batal', 'totals' => ['pasien_baru|' => 999.0]],
            ['status' => 'ditolak', 'totals' => ['pasien_baru|' => 999.0]],
        ]);
        $row = collect($rows)->firstWhere('key', 'pasien_baru|');
        $this->assertSame(1200.0, $row['target_besar']);
        $this->assertSame(900.0, $row['dari_campaign']);
        $this->assertSame(75, $row['tertutup']);
    }

    public function test_metric_only_in_campaign_still_listed(): void
    {
        $rows = TargetRollup::program([], [['status' => 'draft', 'totals' => ['reach_konten|' => 5000.0]]]);
        $row = collect($rows)->firstWhere('key', 'reach_konten|');
        $this->assertNull($row['target_besar']);
        $this->assertSame(5000.0, $row['dari_campaign']);
        $this->assertNull($row['tertutup']);
    }

    public function test_program_percent_metric_has_no_coverage(): void
    {
        $rows = TargetRollup::program([['metrik' => 'retensi', 'label' => null, 'target' => 40]], [
            ['status' => 'berjalan', 'totals' => ['retensi|' => null]],
        ]);
        $row = collect($rows)->firstWhere('key', 'retensi|');
        $this->assertSame(40.0, $row['target_besar']);
        $this->assertNull($row['dari_campaign']);
        $this->assertNull($row['tertutup']);
    }

    public function test_big_target_without_campaign_shows_zero_coverage(): void
    {
        $rows = TargetRollup::program([['metrik' => 'omset_klinik', 'label' => null, 'target' => 1000]], []);
        $row = collect($rows)->firstWhere('key', 'omset_klinik|');
        $this->assertSame(0.0, $row['dari_campaign']);
        $this->assertSame(0, $row['tertutup']);
    }

    public function test_level_metric_menu(): void
    {
        $this->assertSame(['item_promo'], ProgramTarget::metrikFor('promo'));
        $this->assertSame(['pasien_event'], ProgramTarget::metrikFor('event'));
        $this->assertContains('retensi', ProgramTarget::metrikFor('program'));
        $this->assertContains('omset_produk', ProgramTarget::metrikFor('campaign'));
        $this->assertNotContains('retensi', ProgramTarget::metrikFor('konten'));
    }
}
