<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;

/**
 * Detail of one best-selling item (modal of Tindakan / Obat & Produk / Lab Terlaris): totals in the dashboard
 * period, sales per month over the 12 months up to the period's end, and where the buyers live
 * (Wilayah::breakdown). Numbers come from Revenue::itemSales, so they match the best-seller tables.
 */
class ItemDetail
{
    private const MONTHS = 12;

    public static function build(string $category, string $name, ?object $klinik, Carbon $start, Carbon $end): array
    {
        $klinikId = $klinik?->id;

        // Dashboard period: totals and buyers
        $period = Revenue::itemSales($start->copy()->startOfDay(), $end->copy()->endOfDay(), $category, $name, $klinikId);
        $buyers = $period->filter(fn ($r) => $r->pasien_id)
            ->groupBy('pasien_id')
            ->map(fn ($rows) => (object) [
                'village_id' => $rows->first()->village_id,
                'tanggal_lahir' => $rows->first()->tanggal_lahir,
                'gender' => $rows->first()->gender,
                'revenue' => (float) $rows->sum('total'),
                'qty' => (float) $rows->sum('qty'),
            ])
            ->filter(fn ($b) => $b->qty > 0 || $b->revenue > 0)
            ->values();
        $total = (float) $period->sum('total');
        $qty = (float) $period->sum('qty');

        // 12 months up to the period's end month, every month listed (also without sales)
        $monthsStart = $end->copy()->startOfMonth()->subMonthsNoOverflow(self::MONTHS - 1);
        $byMonth = Revenue::itemSales($monthsStart->copy()->startOfDay(), $end->copy()->endOfDay(), $category, $name, $klinikId)->groupBy('ym');
        $months = collect(range(0, self::MONTHS - 1))->map(function ($i) use ($monthsStart, $byMonth) {
            $month = $monthsStart->copy()->addMonthsNoOverflow($i);
            $rows = $byMonth->get($month->format('Y-m'), collect());

            return [
                'label' => $month->translatedFormat('M Y'),
                'short' => $month->translatedFormat('M y'),
                'qty' => (float) $rows->sum('qty'),
                'total' => (float) $rows->sum('total'),
                'patients' => $rows->filter(fn ($r) => $r->pasien_id && $r->qty > 0)->pluck('pasien_id')->unique()->count(),
            ];
        });

        $wilayah = Wilayah::breakdown($buyers, Wilayah::lookup($buyers->pluck('village_id')));
        $best = $months->sortByDesc('qty')->first();

        // Buyers per age group (age at the period's end) and gender
        $byAge = $buyers->groupBy(fn ($b) => Usia::bucket($b->tanggal_lahir, $end));
        $ages = collect(Usia::labels())->map(fn ($label) => [
            'label' => $label,
            'buyers' => $byAge->get($label, collect())->count(),
            'pct' => Fmt::share($byAge->get($label, collect())->count(), $buyers->count()),
            'qty' => (float) $byAge->get($label, collect())->sum('qty'),
            'total' => (float) $byAge->get($label, collect())->sum('revenue'),
        ])->filter(fn ($a) => $a['label'] !== Usia::UNKNOWN || $a['buyers'] > 0)->values();
        $topAge = $ages->where('label', '!=', Usia::UNKNOWN)->sortByDesc('buyers')->first();
        $genders = $buyers->countBy(fn ($b) => Usia::gender($b->gender));

        return [
            'name' => $name,
            'categoryLabel' => Revenue::CATEGORIES[$category] ?? $category,
            'klinik' => $klinik,
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'qty' => $qty,
            'total' => $total,
            'patients' => $buyers->count(),
            'perPatient' => $buyers->count() > 0 ? $total / $buyers->count() : 0,
            'months' => $months->all(),
            'monthsLabel' => $months->first()['label'] . ' – ' . $months->last()['label'],
            'bestMonth' => $best && $best['qty'] > 0 ? $best : null,
            'chart' => [
                'type' => 'bar',
                'format' => 'number',
                'height' => 220,
                'categories' => $months->pluck('short')->all(),
                'series' => [['name' => 'Terjual', 'values' => $months->pluck('qty')->all(), 'color' => '--dw-series-1']],
            ],
            'areas' => $wilayah['areas'],
            'noWilayah' => $wilayah['noWilayah'],
            'ages' => $ages->all(),
            'topAge' => $topAge && $topAge['buyers'] > 0 ? $topAge : null,
            'gender' => collect(['Perempuan' => Fmt::SERIES[0], 'Laki-laki' => Fmt::SERIES[1], 'Tidak diketahui' => Fmt::OTHER])
                ->map(fn ($color, $label) => ['label' => $label, 'value' => Fmt::num($genders[$label] ?? 0), 'count' => (int) ($genders[$label] ?? 0),
                    'pct' => Fmt::share($genders[$label] ?? 0, $buyers->count()), 'color' => $color])
                ->values()->all(),
        ];
    }
}
