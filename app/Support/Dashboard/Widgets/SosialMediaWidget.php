<?php

namespace App\Support\Dashboard\Widgets;

use App\Http\Controllers\Marketing\ContentPlanController;
use App\Models\Marketing\ContentInsight;
use App\Models\Marketing\SocialAccount;
use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Fmt;
use App\Support\Marketing\ContentAnalytics;
use App\Support\Marketing\FollowerAnalytics;
use App\Support\Marketing\InstagramAccountStats;
use App\Support\Marketing\InstagramInsights;
use Carbon\Carbon;

/**
 * Social media report (Instagram) of the dashboard period, from the same numbers as Marketing > Analisa
 * Konten (ContentAnalytics / FollowerAnalytics): followers, views, interaksi, konten terbit and ER of all
 * accounts vs the previous period, one section per clinic (brand of the Content Plan, BCL included when it
 * has an account or content), and the content that gained the most views in the period.
 */
class SosialMediaWidget implements Widget
{
    private const TOP = 5;

    public function data(User $user, array $filter): array
    {
        if (!InstagramInsights::enabled()) {
            return ['enabled' => false];
        }

        $start = $filter['period_start']->copy()->startOfDay();
        $end = $filter['period_end']->copy()->startOfDay();
        $all = ContentAnalytics::summary($start, $end);
        $prevStart = Carbon::parse($all['period']['prev_start']);
        $prevEnd = Carbon::parse($all['period']['prev_end']);

        $accounts = SocialAccount::where('platform', 'instagram')->orderBy('username')->get();
        $followers = $accounts->mapWithKeys(fn ($a) => [$a->id => $this->followers($start, $end, $prevStart, $a->id)]);
        $lastUpdate = ContentInsight::max('fetched_at');

        return [
            'enabled' => true,
            'connected' => $accounts->count(),
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'previousLabel' => $prevStart->translatedFormat('d M') . ' – ' . $prevEnd->translatedFormat('d M Y'),
            'lastUpdate' => $lastUpdate ? Carbon::parse($lastUpdate)->translatedFormat('d M Y H:i') : null,
            'followers' => $accounts->isEmpty() ? null : $this->followers($start, $end, $prevStart, null),
            'kpi' => $this->kpi($all['kpi']),
            'clinics' => $this->clinics($start, $end, $accounts, $followers),
            'top' => $this->top($all['items']),
        ];
    }

    /** ['value' => total followers at the end, 'growth' => change in the period, 'change' => % of the start] */
    private function followers(Carbon $start, Carbon $end, Carbon $prevStart, ?int $accountId): ?array
    {
        if (!InstagramAccountStats::enabled()) {
            return null;
        }
        $kpi = FollowerAnalytics::build($start, $end, $prevStart, $accountId)['kpi'] ?? null;
        if (!$kpi || $kpi['followers']['value'] === null) {
            return null;
        }

        return [
            'value' => (int) $kpi['followers']['value'],
            'growth' => $kpi['growth']['value'],
            'change' => $kpi['followers']['change'],
            'new' => $kpi['new']['value'],
            'unfollows' => $kpi['unfollows']['value'],
        ];
    }

    /** KPI rows of ContentAnalytics with the trend the x-dash.stat component shows. */
    private function kpi(array $kpi): array
    {
        $count = fn (string $key) => [
            'value' => (int) ($kpi[$key]['value'] ?? 0),
            'trend' => Fmt::trend($kpi[$key]['value'] ?? 0, $kpi[$key]['previous'] ?? 0),
        ];

        return [
            'views' => $count('views'),
            'interactions' => $count('interactions'),
            'published' => $count('published'),
            'avg_views' => $kpi['avg_views']['value'] ?? null,
            'avg_er' => [
                'value' => $kpi['avg_er']['value'] ?? null,
                'trend' => $this->pointTrend($kpi['avg_er']['change'] ?? null),
            ],
            'on_time' => $kpi['on_time']['value'] ?? null,
        ];
    }

    /** Change of a percentage in points ("0,8 poin"), null when there is nothing to compare. */
    private function pointTrend(?float $change): ?array
    {
        if ($change === null) {
            return null;
        }
        if (abs($change) < 0.005) {
            return ['dir' => 'flat', 'label' => '0 poin', 'good' => null];
        }

        return ['dir' => $change > 0 ? 'up' : 'down', 'label' => Fmt::num(abs($change), 2) . ' poin', 'good' => $change > 0];
    }

    /**
     * One section per brand of the Content Plan, in its clinic's look (Klinik Setting color + logo); BCL and
     * other non-clinic brands only when they have an account or content.
     */
    private function clinics(Carbon $start, Carbon $end, $accounts, $followers): array
    {
        $kliniks = Clinics::all()->keyBy(fn ($k) => mb_strtolower($k->nama));
        $out = [];
        foreach (ContentPlanController::brandOptions() as $brand) {
            $klinik = $kliniks->get(mb_strtolower($brand['title']));
            $brandAccounts = $accounts->where('brand', $brand['value'])->values();
            $summary = ContentAnalytics::summary($start, $end, ['brand' => $brand['value']]);
            $hasContent = $summary['kpi']['published']['value'] > 0 || $summary['kpi']['views']['value'] > 0;
            if (!$klinik && $brandAccounts->isEmpty() && !$hasContent) {
                continue;
            }

            $accountRows = $brandAccounts->map(fn ($a) => [
                'username' => $a->username,
                'followers' => $followers[$a->id]['value'] ?? null,
                'growth' => $followers[$a->id]['growth'] ?? null,
                'error' => $a->last_error,
            ])->values();
            $withFollowers = $accountRows->filter(fn ($r) => $r['followers'] !== null);

            $out[] = [
                'klinik' => $klinik ?? (object) [
                    'id' => null, 'nama' => $brand['title'], 'short' => $brand['label'],
                    'color' => $brand['color'], 'ink' => '#ffffff', 'logo' => $brand['logo'],
                ],
                'accounts' => $accountRows->all(),
                'followers' => $withFollowers->isEmpty() ? null : (int) $withFollowers->sum('followers'),
                'growth' => $withFollowers->contains(fn ($r) => $r['growth'] !== null) ? (int) $withFollowers->sum('growth') : null,
                'kpi' => $this->kpi($summary['kpi']),
            ];
        }

        return $out;
    }

    /** Content with the most views gained in the period. */
    private function top(array $items): array
    {
        return collect($items)
            ->filter(fn ($i) => ($i['views_gain'] ?? 0) > 0)
            ->sortByDesc('views_gain')
            ->take(self::TOP)
            ->map(fn ($i) => [
                'judul' => $i['judul'],
                'brand' => implode(', ', $i['brand']),
                'tanggal' => $i['tanggal_publish'] ? Carbon::parse($i['tanggal_publish'])->translatedFormat('d M') : null,
                'views_gain' => (int) $i['views_gain'],
                'views' => (int) ($i['views'] ?? 0),
                'er' => ((int) ($i['reach'] ?? 0)) >= ContentAnalytics::MIN_REACH_FOR_ER ? $i['er'] : null,
            ])
            ->values()
            ->all();
    }
}
