<?php

namespace Tests\Unit\Marketing;

use App\Support\Marketing\LiveMetrics;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LiveMetricsTest extends TestCase
{
    public function test_calculated_figures_match_the_tiktok_screen(): void
    {
        // LIVE of the clinic: 746 impresi, 205 tayangan, 27,48% rasio ketuk tayang, 356 impresi per jam (± 2 jam 6 menit)
        $r = LiveMetrics::hitung(['gmv' => 0, 'impresi' => 746, 'tayangan' => 205], 126);

        $this->assertSame(27.48, $r['rasio_ketuk']);
        $this->assertEqualsWithDelta(356, $r['impresi_per_jam'], 1.5);
        $this->assertSame(0.0, $r['gmv_per_jam']);
        $this->assertSame(0.0, $r['gpm']);
    }

    public function test_sales_figures(): void
    {
        $r = LiveMetrics::hitung(['gmv' => 2_300_000, 'impresi' => 5000, 'tayangan' => 1250], 120);

        $this->assertSame(1_150_000.0, $r['gmv_per_jam']);
        $this->assertSame(1_840_000.0, $r['gpm']);
    }

    public function test_an_empty_figure_stays_empty(): void
    {
        $r = LiveMetrics::hitung(['gmv' => null, 'impresi' => null, 'tayangan' => 0], 60);

        $this->assertNull($r['rasio_ketuk']);
        $this->assertNull($r['gmv_per_jam']);
        $this->assertNull($r['impresi_per_jam']);
        $this->assertNull($r['gpm']);
    }

    #[DataProvider('typed')]
    public function test_typed_figures(string $type, ?string $typed, int|float|null $value): void
    {
        $this->assertSame($value, LiveMetrics::baca($type, $typed));
    }

    public static function typed(): array
    {
        return [
            ['int', '746', 746], ['int', '1.250', 1250], ['int', '12,500', 12500], ['int', ' ', null], ['int', '0', 0],
            ['rp', 'Rp 2.300.000', 2300000], ['rp', null, null],
            ['persen', '998,51%', 998.51], ['persen', '0.49', 0.49], ['persen', '1.007,5', 1007.5], ['persen', '0', 0.0],
            ['detik', '13', 13], ['detik', '13s', 13], ['detik', '1m 20s', 80], ['detik', '1:20', 80], ['detik', '2 mnt', 120],
        ];
    }

    #[DataProvider('wrong')]
    public function test_figures_that_could_be_misread_are_refused(string $type, string $typed): void
    {
        $this->expectException(InvalidArgumentException::class);
        LiveMetrics::baca($type, $typed);
    }

    public static function wrong(): array
    {
        return [['int', '1,2K'], ['int', '12,5'], ['int', '-3'], ['rp', '1,2 jt'], ['persen', 'abc'], ['detik', '13x'], ['int', '99999999999999']];
    }

    public function test_required_and_offered_figures_per_platform(): void
    {
        $this->assertSame(['gmv', 'produk_terjual', 'penonton', 'impresi', 'tayangan'], LiveMetrics::wajib('TikTok'));
        $this->assertSame(['penonton'], LiveMetrics::wajib('Shopee'));
        $this->assertCount(14, LiveMetrics::isian('TikTok'));
        $this->assertNotContains('gmv', LiveMetrics::isian('Instagram'));
        $this->assertContains('rasio_like', LiveMetrics::isian('Instagram'));
    }

    public function test_change_is_against_the_average_of_earlier_lives(): void
    {
        $b = LiveMetrics::banding(['penonton' => 150, 'gmv' => 0, 'ctr' => null], [
            ['penonton' => 100, 'gmv' => 0, 'ctr' => 1.0],
            ['penonton' => 200, 'gmv' => null, 'ctr' => 2.0],
            ['penonton' => null, 'gmv' => null, 'ctr' => null],
        ]);

        $this->assertSame(0.0, $b['penonton']);
        $this->assertArrayNotHasKey('gmv', $b);   // no percentage of zero
        $this->assertArrayNotHasKey('ctr', $b);
        $this->assertSame([], LiveMetrics::banding(['penonton' => 150], []));
    }

    private function rows(): array
    {
        return [
            ['session_id' => 1, 'menit' => 120, 'host' => 'Rina', 'platform' => 'TikTok', 'gmv' => 2_000_000, 'produk_terjual' => 10, 'penonton' => 1000],
            ['session_id' => 1, 'menit' => 120, 'host' => 'Rina', 'platform' => 'Shopee', 'gmv' => 1_000_000, 'produk_terjual' => 5, 'penonton' => 400],
            ['session_id' => 2, 'menit' => 60, 'host' => 'Sari', 'platform' => 'Instagram', 'gmv' => null, 'produk_terjual' => null, 'penonton' => 300],
        ];
    }

    public function test_hours_of_a_live_on_two_platforms_count_once(): void
    {
        $s = LiveMetrics::ringkas($this->rows());

        $this->assertSame(2, $s['sesi']);
        $this->assertSame(180, $s['menit']);
        $this->assertSame(3_000_000.0, $s['gmv']);
        $this->assertSame(1700, $s['penonton']);
        $this->assertSame(1_500_000.0, $s['gmv_per_jam']);   // the Instagram hour sells nothing, so it does not lower this
        $this->assertSame(850, $s['penonton_per_sesi']);
    }

    public function test_summary_without_lives_or_sales(): void
    {
        $this->assertSame(0, LiveMetrics::ringkas([])['sesi']);
        $this->assertNull(LiveMetrics::ringkas([$this->rows()[2]])['gmv']);
        $this->assertNull(LiveMetrics::ringkas([$this->rows()[2]])['gmv_per_jam']);
    }

    public function test_grouping_puts_the_best_seller_first(): void
    {
        $g = LiveMetrics::per($this->rows(), 'host');

        $this->assertSame(['Rina', 'Sari'], array_column($g, 'nama'));
        $this->assertSame(1, $g[0]['sesi']);
    }

    private function live(int $id, string $mulai, ?int $gmv, int $penonton, int $menit = 60, string $platform = 'TikTok'): array
    {
        return ['session_id' => $id, 'mulai' => $mulai, 'selesai' => $mulai, 'menit' => $menit, 'host' => 'Rina', 'topik' => 'Live ' . $id, 'brand' => 'X',
            'platform' => $platform, 'gmv' => $gmv, 'produk_terjual' => $gmv === null ? null : 1, 'penonton' => $penonton];
    }

    public function test_months_are_compared_with_the_month_before(): void
    {
        $rows = [
            $this->live(1, '2026-10-05 19:00', 100, 10), $this->live(2, '2026-11-10 19:00', 200, 20),
            $this->live(3, '2026-11-28 19:00', 700, 70), $this->live(4, '2026-12-09 19:00', 300, 30),
        ];
        $b = LiveMetrics::perBulan($rows, ['2026-11', '2026-12'], 26);

        $this->assertSame(['2026-11', '2026-12'], array_column($b, 'bulan'));
        $this->assertSame(900.0, $b[0]['gmv']);
        $this->assertSame(100.0, $b[0]['sebelum']['gmv']);   // October, although it is not shown
        $this->assertSame([false, true], array_column($b, 'berjalan'));
        $this->assertSame(200.0, $b[1]['sebelum']['gmv']);   // December is at day 26: 28 November does not count
        $this->assertSame(900.0, LiveMetrics::perBulan($rows, ['2026-12'], null)[0]['sebelum']['gmv']);
        $this->assertSame(0, LiveMetrics::perBulan([], ['2026-01'], null)[0]['sebelum']['sesi']);
    }

    public function test_a_live_on_two_platforms_is_one_line_in_the_ranking(): void
    {
        $s = LiveMetrics::perSesi([$this->live(1, '2026-12-01 19:00', 100, 10), $this->live(1, '2026-12-01 19:00', 50, 5, 60, 'Shopee'), $this->live(2, '2026-12-02 19:00', 120, 40)]);

        $this->assertSame([1, 2], array_column($s, 'session_id'));
        $this->assertSame(150.0, $s[0]['gmv']);
        $this->assertSame(['TikTok', 'Shopee'], $s[0]['platforms']);
        $this->assertSame('Live 1', $s[0]['topik']);
    }

    public function test_best_time_is_an_average_per_live(): void
    {
        // Saturday 5 December; the live after midnight still belongs to Saturday night
        $w = LiveMetrics::perWaktu([
            $this->live(1, '2026-12-05 19:00', 100, 10), $this->live(2, '2026-12-06 00:30', 300, 30),
            $this->live(3, '2026-12-12 20:00', null, 50, 60, 'Instagram'), $this->live(4, '2026-12-07 09:00', 80, 8),
        ]);

        $this->assertCount(2, $w);
        $this->assertSame([1, 'Pagi (05–11)', 1], [$w[0]['hari'], $w[0]['jam'], $w[0]['sesi']]);
        $this->assertSame([6, 'Malam (18–05)', 3], [$w[1]['hari'], $w[1]['jam'], $w[1]['sesi']]);
        $this->assertSame(200.0, $w[1]['gmv']);          // of the two lives that sell
        $this->assertSame(30.0, $w[1]['penonton']);
        $this->assertSame(200.0, $w[1]['gmv_per_jam']);
    }

    public function test_time_of_day(): void
    {
        $this->assertSame('Pagi (05–11)', LiveMetrics::jamTayang(9));
        $this->assertSame('Siang (11–15)', LiveMetrics::jamTayang(11));
        $this->assertSame('Sore (15–18)', LiveMetrics::jamTayang(17));
        $this->assertSame('Malam (18–05)', LiveMetrics::jamTayang(18));
        $this->assertSame('Malam (18–05)', LiveMetrics::jamTayang(1));
    }
}
