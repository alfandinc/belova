<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Detail of one doctor for the Kinerja Dokter modal: totals in the dashboard period, kunjungan and omset per
 * month over the 12 months up to the period's end, omset per category (Revenue::dokterCategories), the
 * tindakan / obat / lab given most (Revenue::categoryBuyers filtered on the doctor), and the doctor's patients
 * by age, gender and wilayah. Kunjungan = examined visits (status_kunjungan 2) by visit date; omset = paid
 * invoices of the doctor's visits by payment date (same as the widget).
 */
class DokterDetail
{
    private const MONTHS = 12;

    private const TOP_ITEMS = 8;

    public static function build(int $dokterId, Carbon $start, Carbon $end): array
    {
        $dokter = Dokters::info([$dokterId])->get($dokterId);
        $from = $start->copy()->startOfDay();
        $to = $end->copy()->endOfDay();

        $visits = fn () => DB::table('erm_visitations as v')
            ->where('v.dokter_id', $dokterId)
            ->where('v.status_kunjungan', 2);

        // --- Period totals; net omset = the categories' sum (paid invoices minus returs, as in the widget)
        $categories = Revenue::dokterCategories($from, $to, $dokterId);
        $omset = (float) $categories->sum();
        $periodVisits = $visits()->whereBetween('v.tanggal_visitation', [$start->toDateString(), $end->toDateString()]);
        $visitCount = (clone $periodVisits)->count();

        // --- 12 months: kunjungan by visit month, omset by payment month
        $monthsStart = $end->copy()->startOfMonth()->subMonthsNoOverflow(self::MONTHS - 1);
        $visitsByMonth = $visits()
            ->whereBetween('v.tanggal_visitation', [$monthsStart->toDateString(), $end->toDateString()])
            ->selectRaw("DATE_FORMAT(v.tanggal_visitation, '%Y-%m') as ym, COUNT(*) as visits, COUNT(DISTINCT v.pasien_id) as patients")
            ->groupBy('ym')->get()->keyBy('ym');
        $perMonth = fn ($query, string $dateSql, string $sum) => $query
            ->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->where('v.dokter_id', $dokterId)
            ->selectRaw("DATE_FORMAT({$dateSql}, '%Y-%m') as ym, SUM({$sum}) as total")
            ->groupBy('ym')->pluck('total', 'ym');
        $soldByMonth = $perMonth(Revenue::between($monthsStart->copy()->startOfDay(), $to), Revenue::reportDateSql(), 'fi.total_amount');
        $returByMonth = $perMonth(Revenue::returBetween($monthsStart->copy()->startOfDay(), $to), Revenue::returDateSql(), 'r.total_amount');
        $omsetByMonth = $soldByMonth->keys()->merge($returByMonth->keys())->unique()
            ->mapWithKeys(fn ($ym) => [$ym => (float) ($soldByMonth[$ym] ?? 0) - (float) ($returByMonth[$ym] ?? 0)]);
        $months = collect(range(0, self::MONTHS - 1))->map(function ($i) use ($monthsStart, $visitsByMonth, $omsetByMonth) {
            $m = $monthsStart->copy()->addMonthsNoOverflow($i);
            $key = $m->format('Y-m');

            return [
                'label' => $m->translatedFormat('M Y'),
                'short' => $m->translatedFormat('M y'),
                'visits' => (int) ($visitsByMonth[$key]->visits ?? 0),
                'patients' => (int) ($visitsByMonth[$key]->patients ?? 0),
                'total' => (float) ($omsetByMonth[$key] ?? 0),
            ];
        });

        // --- Omset per category, as a pie
        $catTotal = $omset;
        $slices = collect(Revenue::CATEGORIES)->map(fn ($label, $key) => [
            'label' => $label, 'amount' => (float) $categories[$key], 'pct' => Fmt::share($categories[$key], $catTotal),
            'color' => Revenue::CATEGORY_COLORS[$key],
        ])->values();
        $shown = $slices->filter(fn ($s) => $s['amount'] > 0)->values();

        // --- Tindakan / obat / lab given most (by quantity), with the number of patients
        $items = collect(Revenue::ITEM_CATEGORIES)->mapWithKeys(function ($category) use ($from, $to, $dokterId) {
            $labels = Revenue::JENIS[$category] ?? [];
            $rows = Revenue::categoryBuyers($from, $to, $category, null, $dokterId);

            return [$category => $rows->groupBy('name')
                ->map(fn ($r, $name) => (object) [
                    'name' => $name,
                    'jenis' => $labels[$r->first()->jenis] ?? null,
                    'qty' => (float) $r->sum('qty'),
                    'total' => (float) $r->sum('total'),
                    'patients' => $r->whereNotNull('pasien_id')->pluck('pasien_id')->unique()->count(),
                ])
                ->filter(fn ($i) => $i->qty > 0)
                ->sortBy([['qty', 'desc'], ['total', 'desc']])
                ->take(self::TOP_ITEMS)
                ->values()
                ->all()];
        });

        // --- Patients of the period: one row per patient with the paid omset of their visits with this doctor
        $patients = (clone $periodVisits)
            ->join('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')
            ->leftJoin('finance_invoices as inv', function ($join) {
                $join->on('inv.visitation_id', '=', 'v.id')->whereNotNull('inv.payment_date')->whereIn('inv.status', ['paid', 'partial']);
            })
            ->groupBy('v.pasien_id', 'p.tanggal_lahir', 'p.gender', 'p.village_id')
            ->selectRaw('v.pasien_id, p.tanggal_lahir, p.gender, p.village_id, COUNT(DISTINCT v.id) as visits, COALESCE(SUM(inv.total_amount), 0) as revenue')
            ->get()
            ->each(fn ($r) => $r->revenue = (float) $r->revenue);
        $patientCount = $patients->count();

        $byAge = $patients->groupBy(fn ($p) => Usia::bucket($p->tanggal_lahir, $end));
        $ages = collect(Usia::labels())->map(fn ($label) => [
            'label' => $label,
            'count' => $byAge->get($label, collect())->count(),
            'pct' => Fmt::share($byAge->get($label, collect())->count(), $patientCount),
            'revenue' => (float) $byAge->get($label, collect())->sum('revenue'),
        ])->filter(fn ($a) => $a['label'] !== Usia::UNKNOWN || $a['count'] > 0)->values();
        $genders = $patients->countBy(fn ($p) => Usia::gender($p->gender));
        $wilayah = Wilayah::breakdown($patients, Wilayah::lookup($patients->pluck('village_id')));
        $returning = $patients->where('visits', '>', 1)->count();

        return [
            'dokter' => $dokter,
            'klinik' => Clinics::find($dokter->klinik_id ?? null),
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'omset' => $omset,
            'visits' => $visitCount,
            'patients' => $patientCount,
            'perVisit' => $visitCount > 0 ? $omset / $visitCount : 0,
            'returning' => $returning,
            // jadwal days vs libur days of the period (up to today); a click lists the libur dates
            'hari' => HariPraktek::dokter($dokterId, $start, $end),
            'months' => $months->all(),
            'monthsLabel' => $months->first()['label'] . ' – ' . $months->last()['label'],
            'chart' => [
                'type' => 'bar', 'format' => 'number', 'height' => 220,
                'categories' => $months->pluck('short')->all(),
                'series' => [['name' => 'Kunjungan', 'values' => $months->pluck('visits')->all(), 'color' => '--dw-series-1']],
            ],
            'categories' => $slices->all(),
            'categoryChart' => [
                'type' => 'pie', 'format' => 'rupiah', 'height' => 200,
                'labels' => $shown->pluck('label')->all(),
                'values' => $shown->map(fn ($s) => round($s['amount']))->all(),
                'colors' => $shown->map(fn ($s) => preg_replace('/^var\((--[\w-]+)\)$/', '$1', $s['color']))->all(),
                'hasData' => $shown->isNotEmpty(),
            ],
            'items' => $items->all(),
            'ages' => $ages->all(),
            'gender' => collect(['Perempuan' => Fmt::SERIES[0], 'Laki-laki' => Fmt::SERIES[1], 'Tidak diketahui' => Fmt::OTHER])
                ->map(fn ($color, $label) => ['label' => $label, 'value' => Fmt::num($genders[$label] ?? 0), 'count' => (int) ($genders[$label] ?? 0),
                    'pct' => Fmt::share($genders[$label] ?? 0, $patientCount), 'color' => $color])
                ->values()->all(),
            'areas' => $wilayah['areas'],
            'noWilayah' => $wilayah['noWilayah'],
        ];
    }
}
