<?php

namespace App\Support\Dashboard\Widgets;

use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Fmt;
use App\Support\Dashboard\Revenue;
use Illuminate\Support\Facades\Route;

/**
 * Where the period's omset comes from, per clinic only (the user does not want an all-clinic block): one
 * category pie per clinic with its visit metode bayar (Umum / Asuransi). Best-selling items live in the
 * Item Terlaris widget.
 */
class SumberOmsetWidget implements Widget
{
    /** The tindakan split (Revenue::tindakanJenis); other slices use Revenue::CATEGORIES / CATEGORY_COLORS */
    private const LABELS = ['medis' => 'Tindakan medis', 'vaksin' => 'Vaksin', 'slimming' => 'Slimming'];

    private const COLORS = ['medis' => 'var(--dw-series-1)', 'vaksin' => 'var(--dw-series-5)', 'slimming' => 'var(--dw-series-6)'];

    public function data(User $user, array $filter): array
    {
        $start = $filter['period_start']->copy()->startOfDay();
        $end = $filter['period_end']->copy()->endOfDay();

        // Net omset by the visit's metode bayar (Umum / insurer), per clinic
        $metodeBayar = Revenue::withMetodeBayar(Revenue::between($start, $end)
            ->leftJoin('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->selectRaw('v.klinik_id, SUM(fi.total_amount) as total, COUNT(*) as invoices')
            ->groupBy('v.klinik_id'))
            ->get()
            ->concat(Revenue::returByMetodeBayar($start, $end));

        // null (no "Semua item") while a stale route cache does not know the route yet
        $itemsUrl = Route::has('dashboard.omset-items')
            ? route('dashboard.omset-items', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])
            : null;

        $clinics = Clinics::all()->map(function ($klinik) use ($start, $end, $metodeBayar) {
            $split = Revenue::byCategory($start, $end, $klinik->id);
            $sum = (float) $split->sum();
            $klinikMetode = $metodeBayar->filter(fn ($m) => (string) $m->klinik_id === (string) $klinik->id);
            // Tindakan split into medis / vaksin / slimming (Paket flags); vaksin and slimming only when sold
            $jenis = Revenue::tindakanJenis($start, $end, $klinik->id, (float) $split['tindakan']);
            $amounts = collect(['medis' => $jenis['medis'], 'vaksin' => $jenis['vaksin'], 'slimming' => $jenis['slimming']])
                ->merge($split->except('tindakan'))
                ->reject(fn ($amount, $key) => in_array($key, ['vaksin', 'slimming'], true) && abs($amount) < 0.5);
            $slices = $amounts->map(fn ($amount, $key) => [
                'label' => self::LABELS[$key] ?? Revenue::CATEGORIES[$key],
                'amount' => (float) $amount,
                'pct' => Fmt::share($amount, $sum),
                'color' => self::COLORS[$key] ?? Revenue::CATEGORY_COLORS[$key],
            ])->values()->all();

            return [
                'klinik' => $klinik,
                'total' => $sum,
                'categories' => $slices,
                'chart' => self::pie($slices),
                'metodeBayar' => $klinikMetode->isNotEmpty() ? Revenue::metodeBayarSplit($klinikMetode, (float) $klinikMetode->sum('total')) : null,
            ];
        })->values();

        return [
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'total' => (float) $clinics->sum('total'),
            'clinics' => $clinics->all(),
            'itemsUrl' => $itemsUrl,
        ];
    }

    /**
     * data-dash-chart config of a pie: slices with a positive amount (a period can refund more of a category
     * than it sells), colors as token names so the chart follows the light / dark theme.
     */
    private static function pie(array $slices): array
    {
        $shown = collect($slices)->filter(fn ($s) => $s['amount'] > 0)->values();

        return [
            'type' => 'pie',
            'format' => 'rupiah',
            'height' => 200,
            'labels' => $shown->pluck('label')->all(),
            'values' => $shown->map(fn ($s) => round($s['amount']))->all(),
            'colors' => $shown->map(fn ($s) => preg_replace('/^var\((--[\w-]+)\)$/', '$1', $s['color']))->all(),
            'hasData' => $shown->isNotEmpty(),
        ];
    }
}
