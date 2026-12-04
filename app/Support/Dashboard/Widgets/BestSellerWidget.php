<?php

namespace App\Support\Dashboard\Widgets;

use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Revenue;
use Illuminate\Support\Facades\Route;

/**
 * Shared by the best-seller widgets (Tindakan Terlaris, Obat & Produk Terlaris): one section per clinic with
 * tables ranked by the clinic's own omset (invoice-level discount allocated, same numbers as Sumber Omset).
 * Each table holds the top N by omset AND by quantity, so it can be re-sorted by either (dashboard script,
 * [data-rank-sort]). "Lihat semua" opens every item of a category.
 *
 * A subclass lists its tables in sections(): [['category' => revenue category, 'label' => ..., 'limit' => N,
 * 'jenis' => optional split by Revenue::items()' jenis: [jenis => ['label' => ..., 'limit' => N]]]].
 */
abstract class BestSellerWidget implements Widget
{
    abstract protected function sections(): array;

    public function data(User $user, array $filter): array
    {
        $start = $filter['period_start']->copy()->startOfDay();
        $end = $filter['period_end']->copy()->endOfDay();
        $sections = $this->sections();

        // All items of each category once; each clinic's best sellers are ranked by that clinic's own omset
        $items = collect($sections)->mapWithKeys(fn ($s) => [$s['category'] => Revenue::items($start, $end, $s['category'], null)]);

        // null (no "Lihat semua") while a stale route cache does not know the route yet
        $itemsUrl = Route::has('dashboard.omset-items')
            ? route('dashboard.omset-items', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])
            : null;

        $clinics = Clinics::all()->map(function ($klinik) use ($items, $sections) {
            $key = (string) $klinik->id;

            // Top $n by omset together with top $n by quantity, ordered by omset
            $top = function ($list, int $n) use ($key) {
                $sold = collect($list)
                    ->filter(fn ($item) => ($item->byKlinik[$key] ?? 0) > 0)
                    ->map(fn ($item) => (object) [
                        'name' => $item->name,
                        'total' => (float) $item->byKlinik[$key],
                        'qty' => (float) ($item->qtyByKlinik[$key] ?? 0),
                    ]);

                return $sold->sortByDesc('total')->take($n)
                    ->concat($sold->sortByDesc('qty')->take($n))
                    ->unique('name')
                    ->sortByDesc('total')
                    ->values()
                    ->all();
            };

            // How many different items of a list this clinic sold (the table shows only the top ones)
            $soldCount = fn ($list) => collect($list)->filter(fn ($item) => ($item->byKlinik[$key] ?? 0) > 0)->count();

            $tables = collect($sections)->map(function ($s) use ($items, $top, $soldCount) {
                $list = $items[$s['category']];

                // Split by item jenis (Revenue::items): the first group is always listed (empty text when none),
                // the others only when this clinic sold them
                $groups = empty($s['jenis'])
                    ? [['label' => null, 'limit' => $s['limit'], 'items' => $top($list, $s['limit']), 'sold' => $soldCount($list)]]
                    : collect($s['jenis'])
                        ->map(function ($group, $jenis) use ($list, $top, $s, $soldCount) {
                            $limit = $group['limit'] ?? $s['limit'];

                            return ['jenis' => $jenis, 'label' => $group['label'], 'limit' => $limit, 'items' => $top($list->where('jenis', $jenis), $limit), 'sold' => $soldCount($list->where('jenis', $jenis))];
                        })
                        ->values()
                        ->filter(fn ($g, $i) => $i === 0 || $g['items'])
                        ->values()
                        ->all();

                return $s + ['groups' => $groups, 'hasItems' => collect($groups)->contains(fn ($g) => $g['items'])];
            })->all();

            return ['klinik' => $klinik, 'sections' => $tables, 'hasItems' => collect($tables)->contains('hasItems', true)];
        })->values();

        return [
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'clinics' => $clinics->all(),
            'hasItems' => $clinics->contains('hasItems', true),
            'itemsUrl' => $itemsUrl,
            // Click on a row: sales per month and buyers per wilayah (null while a stale route cache lacks the route)
            'detailUrl' => Route::has('dashboard.item-detail')
                ? route('dashboard.item-detail', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])
                : null,
            'firstCategory' => $sections[0]['category'],
        ];
    }
}
