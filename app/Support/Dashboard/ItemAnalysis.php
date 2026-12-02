<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Analysis of one category's items for the "Lihat semua" modal (of one clinic or all):
 * - months: quantity per item per month over the 12 months up to the period's end (when each item sells),
 * - areas: per wilayah at every level, buyers, omset and the items bought most there,
 * - ages: per age group, buyers, omset and the items bought most at that age.
 * Computed for all items and again for each jenis with sales (Revenue::JENIS: tindakan medis / vaksin /
 * slimming, obat / produk / lainnya), so the modal's jenis filter shows real numbers per jenis.
 * Areas and ages use the dashboard period. Numbers come from Revenue::categoryMonths / categoryBuyers, so
 * they match the item list.
 */
class ItemAnalysis
{
    private const MONTHS = 12;

    /** Items in the month table (by omset over the 12 months); the rest is summed in one line */
    private const MONTH_ITEMS = 25;

    private const TOP_ITEMS_AREA = 3;

    private const TOP_ITEMS_AGE = 5;

    /**
     * ['months' => labels, 'monthsLabel', 'jenis' => [key => label] (filter buttons; empty without jenis),
     *  'sets' => ['all' => analysis, jenisKey => analysis, ...]]
     */
    public static function build(string $category, ?object $klinik, Carbon $start, Carbon $end): array
    {
        $klinikId = $klinik?->id;
        $jenisLabels = Revenue::JENIS[$category] ?? [];

        $monthsStart = $end->copy()->startOfMonth()->subMonthsNoOverflow(self::MONTHS - 1);
        $monthKeys = collect(range(0, self::MONTHS - 1))->map(fn ($i) => $monthsStart->copy()->addMonthsNoOverflow($i));
        $monthRows = Revenue::categoryMonths($monthsStart->copy()->startOfDay(), $end->copy()->endOfDay(), $category, $klinikId);
        $buyerRows = Revenue::categoryBuyers($start->copy()->startOfDay(), $end->copy()->endOfDay(), $category, $klinikId);
        $lookup = Wilayah::lookup($buyerRows->filter(fn ($r) => $r->pasien_id)->pluck('village_id'));

        // Every jenis of the category is a filter button, also without sales (e.g. no paket ticked "Vaksin"
        // yet), so a missing jenis shows "belum ada … terjual" instead of a button that is not there
        $sets = ['all' => self::analyse($monthRows, $buyerRows, $monthKeys, $lookup, $jenisLabels, $end)];
        foreach (array_keys($jenisLabels) as $key) {
            $sets[$key] = self::analyse($monthRows->where('jenis', $key), $buyerRows->where('jenis', $key), $monthKeys, $lookup, $jenisLabels, $end);
        }

        return [
            'months' => $monthKeys->map(fn ($m) => $m->translatedFormat('M y'))->all(),
            'monthsLabel' => $monthKeys->first()->translatedFormat('M Y') . ' – ' . $monthKeys->last()->translatedFormat('M Y'),
            'jenis' => $jenisLabels,
            'sets' => $sets,
        ];
    }

    private static function analyse(Collection $monthRows, Collection $buyerRows, Collection $monthKeys, Collection $lookup, array $jenisLabels, Carbon $end): array
    {
        // --- Per month
        $perItem = $monthRows->groupBy(fn ($r) => $r->name . '|' . $r->jenis)
            ->map(function ($rows) use ($monthKeys, $jenisLabels) {
                $byMonth = $rows->groupBy('ym');

                return [
                    'name' => $rows->first()->name,
                    'jenisKey' => $rows->first()->jenis,
                    'jenis' => $jenisLabels[$rows->first()->jenis] ?? null,
                    'cells' => $monthKeys->map(fn ($m) => (float) $byMonth->get($m->format('Y-m'), collect())->sum('qty'))->all(),
                    'qty' => (float) $rows->sum('qty'),
                    'total' => (float) $rows->sum('total'),
                ];
            })
            ->filter(fn ($i) => $i['qty'] > 0 || $i['total'] > 0)
            ->sortByDesc('total')
            ->values();
        $monthItems = $perItem->take(self::MONTH_ITEMS);

        // --- Per area and per age: buyers of the period (rows without a patient cannot be placed)
        $withPatient = $buyerRows->filter(fn ($r) => $r->pasien_id);
        $summarize = fn (Collection $group, int $top) => [
            'buyers' => $group->pluck('pasien_id')->unique()->count(),
            'revenue' => (float) $group->sum('total'),
            'items' => $group->groupBy('name')
                ->map(fn ($r, $name) => ['name' => $name, 'qty' => (float) $r->sum('qty'), 'total' => (float) $r->sum('total')])
                ->filter(fn ($i) => $i['qty'] > 0)
                ->sortBy([['qty', 'desc'], ['total', 'desc']])
                ->take($top)
                ->values()
                ->all(),
        ];

        $placed = $withPatient->filter(fn ($r) => $r->village_id && $lookup->has($r->village_id));
        $allBuyers = $withPatient->pluck('pasien_id')->unique()->count();
        $areas = collect(Wilayah::LEVELS)->map(fn ($label, $level) => $placed
            ->groupBy(fn ($r) => $lookup[$r->village_id]->{$level}->key)
            ->map(function ($group) use ($lookup, $level, $summarize, $allBuyers) {
                $area = $lookup[$group->first()->village_id]->{$level};
                $s = $summarize($group, self::TOP_ITEMS_AREA);

                return ['label' => $area->label, 'parent' => $area->parent, 'search' => $area->search,
                    'count' => $s['buyers'], 'pct' => Fmt::share($s['buyers'], $allBuyers), 'revenue' => $s['revenue'], 'items' => $s['items']];
            })
            ->sortBy([['count', 'desc'], ['revenue', 'desc']])
            ->values()
            ->all());

        $byAge = $withPatient->groupBy(fn ($r) => Usia::bucket($r->tanggal_lahir, $end));
        $ages = collect(Usia::labels())
            ->map(fn ($label) => ['label' => $label] + $summarize($byAge->get($label, collect()), self::TOP_ITEMS_AGE))
            ->filter(fn ($a) => $a['label'] !== Usia::UNKNOWN || $a['buyers'] > 0)
            ->map(fn ($a) => $a + ['pct' => Fmt::share($a['buyers'], $allBuyers)])
            ->values();

        return [
            'monthItems' => $monthItems->all(),
            'monthMore' => max(0, $perItem->count() - self::MONTH_ITEMS),
            'monthTotals' => $monthKeys->keys()->map(fn ($i) => (float) $perItem->sum(fn ($item) => $item['cells'][$i]))->all(),
            'monthMax' => max(1, (float) $monthItems->flatMap(fn ($i) => $i['cells'])->max()),
            'buyers' => $allBuyers,
            'areas' => $areas->all(),
            'noWilayah' => $allBuyers - $placed->pluck('pasien_id')->unique()->count(),
            'ages' => $ages->all(),
        ];
    }
}
