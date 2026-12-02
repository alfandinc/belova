<?php

namespace App\Support\Dashboard;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Where patients live, for the dashboard: erm_pasiens.village_id → area_villages → districts → regencies →
 * provinces, at every level at once so the page can switch level and search without a reload
 * (partials/wilayah_toolbar + wilayah_panes, script [data-wilayah] in dashboard/index).
 * Used by Statistik Pasien and the item detail modal of the best-seller widgets.
 */
class Wilayah
{
    /** Levels, coarsest first */
    public const LEVELS = [
        'province' => 'Provinsi',
        'regency' => 'Kab/Kota',
        'district' => 'Kecamatan',
        'village' => 'Kel/Desa',
    ];

    public const DEFAULT_LEVEL = 'regency';

    /** Rows a table shows before a search */
    public const TOP = 10;

    /**
     * village_id => (object) [province|regency|district|village => (object) [key, label, parent, search]], e.g.
     * district: label "Laweyan", parent "Kota Surakarta"; search holds the area and every level above it
     * (lower case). One query for all given villages.
     */
    public static function lookup(iterable $villageIds): Collection
    {
        $ids = collect($villageIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::table('area_villages as av')
            ->leftJoin('area_districts as ad', 'ad.id', '=', 'av.district_id')
            ->leftJoin('area_regencies as ar', 'ar.id', '=', 'ad.regency_id')
            ->leftJoin('area_provinces as ap', 'ap.id', '=', 'ar.province_id')
            ->whereIn('av.id', $ids->all())
            ->get(['av.id', 'av.name as village', 'ad.id as district_id', 'ad.name as district', 'ar.id as regency_id', 'ar.name as regency', 'ap.id as province_id', 'ap.name as province'])
            ->mapWithKeys(function ($r) {
                [$p, $k, $d, $v] = [self::title($r->province), self::title($r->regency), self::title($r->district), self::title($r->village)];
                $area = fn ($key, $label, $parent, array $chain) => (object) [
                    'key' => $key, 'label' => $label, 'parent' => $parent, 'search' => mb_strtolower(implode(' ', $chain)),
                ];

                return [$r->id => (object) [
                    'province' => $area('p' . $r->province_id, $p, null, [$p]),
                    'regency' => $area('r' . $r->regency_id, $k, $p, [$k, $p]),
                    'district' => $area('d' . $r->district_id, $d, $k, [$d, $k, $p]),
                    'village' => $area('v' . $r->id, $v, $d . ', ' . $k, [$v, $d, $k, $p]),
                ]];
            });
    }

    /**
     * Patients per area at every level: ['areas' => [level => [[label, parent, search, count, pct, revenue], ...]],
     * 'noWilayah' => patients without a known village]. $patients: one row per patient with village_id and
     * revenue; pct is the share of all $patients (also those without a village). Sorted by patients, then omset.
     */
    public static function breakdown(Collection $patients, Collection $lookup): array
    {
        $total = $patients->count();
        $placed = $patients->filter(fn ($row) => $row->village_id && $lookup->has($row->village_id));

        $areas = collect(self::LEVELS)->map(fn ($label, $level) => $placed
            ->groupBy(fn ($row) => $lookup[$row->village_id]->{$level}->key)
            ->map(function ($group) use ($lookup, $total, $level) {
                $area = $lookup[$group->first()->village_id]->{$level};

                return [
                    'label' => $area->label, 'parent' => $area->parent, 'search' => $area->search,
                    'count' => $group->count(), 'pct' => Fmt::share($group->count(), $total),
                    'revenue' => (float) $group->sum('revenue'),
                ];
            })
            ->sortBy([['count', 'desc'], ['revenue', 'desc']])
            ->values()
            ->all());

        return ['areas' => $areas->all(), 'noWilayah' => $total - $placed->count()];
    }

    /** "KABUPATEN SUKOHARJO" → "Kab. Sukoharjo", "KOTA SURAKARTA" → "Kota Surakarta" (area_* names are upper case) */
    public static function title(?string $name): string
    {
        if (!$name) {
            return '–';
        }

        return preg_replace('/^Kabupaten\s+/u', 'Kab. ', mb_convert_case(mb_strtolower(trim($name)), MB_CASE_TITLE));
    }
}
