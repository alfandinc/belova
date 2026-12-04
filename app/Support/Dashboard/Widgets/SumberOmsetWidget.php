<?php

namespace App\Support\Dashboard\Widgets;

use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Fmt;
use App\Support\Dashboard\Revenue;
use Illuminate\Support\Facades\Route;

/**
 * Where the period's omset comes from, per clinic only (the user does not want an all-clinic block), in three
 * tabs: per layanan (item category), per metode bayar (Umum / each insurer) and per spesialisasi of the visit.
 * Best-selling items live in the Item Terlaris widget.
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
            ->selectRaw('v.klinik_id, SUM(fi.total_amount) as total, COUNT(*) as invoices, ' . Revenue::COUNT_SQL)
            ->groupBy('v.klinik_id'))
            ->get()
            ->concat(Revenue::returByMetodeBayar($start, $end));
        $spesialisasi = Revenue::bySpesialisasi($start, $end);
        $visitCounts = Revenue::visitCounts($start, $end);
        $layananCounts = Revenue::visitCountsByLayanan($start, $end);

        // null (no "Semua item") while a stale route cache does not know the route yet
        $itemsUrl = Route::has('dashboard.omset-items')
            ? route('dashboard.omset-items', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])
            : null;

        $clinics = Clinics::all()->map(function ($klinik) use ($start, $end, $metodeBayar, $spesialisasi, $visitCounts, $layananCounts) {
            $split = Revenue::byCategory($start, $end, $klinik->id);
            $sum = (float) $split->sum();
            $klinikMetode = $metodeBayar->filter(fn ($m) => (string) $m->klinik_id === (string) $klinik->id);
            $metodeSlices = self::namedSlices($klinikMetode->groupBy('mb_nama'), $sum, ['Tanpa metode bayar']);
            $spesialisasiSlices = self::namedSlices(
                $spesialisasi->filter(fn ($r) => (string) $r->klinik_id === (string) $klinik->id)->groupBy('nama'),
                $sum,
                ['Tanpa dokter', 'Spesialisasi belum diisi']
            );
            $klinikLayanan = $layananCounts->filter(fn ($r) => (string) $r->klinik_id === (string) $klinik->id)->keyBy('layanan');
            $counts = $visitCounts[$klinik->id] ?? null;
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
                'sub' => self::countText($klinikLayanan[$key] ?? null),
            ])->values()->all();

            return [
                'klinik' => $klinik,
                'total' => $sum,
                'visits' => (int) ($counts->visits ?? 0),
                'pasien' => (int) ($counts->pasien ?? 0),
                'hari' => (int) ($counts->hari ?? 0),
                'categories' => $slices,
                'chart' => self::pie($slices),
                'metodeBayar' => $klinikMetode->isNotEmpty() ? Revenue::metodeBayarSplit($klinikMetode, (float) $klinikMetode->sum('total')) : null,
                'metodeSlices' => $metodeSlices,
                'metodeChart' => self::pie($metodeSlices),
                'spesialisasiSlices' => $spesialisasiSlices,
                'spesialisasiChart' => self::pie($spesialisasiSlices),
            ];
        })->values();

        return [
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'total' => (float) $clinics->sum('total'),
            'clinics' => $clinics->all(),
            'itemsUrl' => $itemsUrl,
        ];
    }

    /** "12 kunjungan · 10 pasien" of a row / array with visits and pasien (null without visits) */
    private static function countText($row): ?string
    {
        $row = (array) $row;
        $visits = (int) ($row['visits'] ?? 0);

        return $visits > 0 ? Fmt::num($visits) . ' kunjungan · ' . Fmt::num((int) ($row['pasien'] ?? 0)) . ' pasien' : null;
    }

    /**
     * name => rows (total, visits, pasien; retur rows carry 0 visits) as pie slices, largest first: up to 6
     * named slices get the series colors, the rest ("Lainnya", no counts: its patients could be counted
     * twice) and the "no value" names ($gray, e.g. Tanpa dokter) go last in the neutral gray. Nothing with
     * ~0 is shown.
     */
    private static function namedSlices(\Illuminate\Support\Collection $groups, float $total, array $gray): array
    {
        $groups = $groups->map(fn ($rows) => ['total' => (float) $rows->sum('total'), 'visits' => (int) $rows->sum('visits'), 'pasien' => (int) $rows->sum('pasien')])
            ->reject(fn ($g) => abs($g['total']) < 0.5)
            ->sortByDesc('total');
        $named = $groups->reject(fn ($g, $name) => in_array($name, $gray, true));
        $slice = fn ($label, $g, $color) => [
            'label' => $label, 'amount' => (float) $g['total'], 'pct' => Fmt::share($g['total'], $total), 'color' => $color,
            'sub' => self::countText($g),
        ];

        $slices = $named->take(6)->values()->map(fn ($g, $i) => $slice($named->keys()[$i], $g, 'var(--dw-series-' . ($i + 1) . ')'));
        if ($named->count() > 6) {
            $slices->push($slice('Lainnya', ['total' => $named->slice(6)->sum('total')], 'var(--dw-other)'));
        }
        foreach ($gray as $name) {
            if (isset($groups[$name])) {
                $slices->push($slice($name, $groups[$name], 'var(--dw-other)'));
            }
        }

        return $slices->all();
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
