<?php

namespace App\Support\Dashboard\Widgets;

use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Fmt;
use App\Support\Dashboard\Wilayah;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Examined patients (status_kunjungan 2) in the period, all clinics on top (a patient counted once) and then
 * one section per clinic: who they are (age / gender / status), how much they spend (paid invoices of those
 * visits) and where they live (erm_pasiens.village_id → area_* tables) at every level (provinsi / kab-kota /
 * kecamatan / kelurahan-desa); the Sebaran wilayah section switches level and searches in the browser, so the
 * stats are never reloaded for it. New vs returning lives in the Pasien Baru and Retensi widgets.
 */
class PasienWidget implements Widget
{
    private const AGE_BUCKETS = [
        ['< 18', 0, 17],
        ['18–24', 18, 24],
        ['25–34', 25, 34],
        ['35–44', 35, 44],
        ['45–54', 45, 54],
        ['55+', 55, null],
    ];


    public function data(User $user, array $filter): array
    {
        $start = $filter['period_start']->copy()->startOfDay();
        $end = $filter['period_end']->copy()->endOfDay();

        // One row per clinic × patient: visits and paid omset of those visits
        $rows = DB::table('erm_visitations as v')
            ->join('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')
            ->leftJoin('finance_invoices as inv', function ($join) {
                $join->on('inv.visitation_id', '=', 'v.id')
                    ->whereNotNull('inv.payment_date')
                    ->whereIn('inv.status', ['paid', 'partial']);
            })
            ->where('v.status_kunjungan', 2)
            ->whereBetween('v.tanggal_visitation', [$start->toDateString(), $end->toDateString()])
            ->groupBy('v.klinik_id', 'v.pasien_id', 'p.tanggal_lahir', 'p.gender', 'p.status_pasien', 'p.village_id')
            ->selectRaw('v.klinik_id, v.pasien_id, p.tanggal_lahir, p.gender, p.status_pasien, p.village_id,
                COUNT(DISTINCT v.id) as visits, COALESCE(SUM(inv.total_amount), 0) as revenue')
            ->get();

        // Hari pelayanan (days with an examined visit of a real patient: visits without pasien are skipped, like
        // above) and patients per day (a patient counted once a day)
        $days = DB::table('erm_visitations as v')->join('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')
            ->where('v.status_kunjungan', 2)
            ->whereBetween('v.tanggal_visitation', [$start->toDateString(), $end->toDateString()])
            ->groupBy('v.klinik_id')
            ->selectRaw("v.klinik_id, COUNT(DISTINCT DATE(v.tanggal_visitation)) as hari,
                COUNT(DISTINCT DATE(v.tanggal_visitation), v.pasien_id) as pasien_hari")
            ->get()
            ->keyBy('klinik_id');
        $allDays = DB::table('erm_visitations as v')->join('erm_pasiens as p', 'p.id', '=', 'v.pasien_id')
            ->where('v.status_kunjungan', 2)
            ->whereBetween('v.tanggal_visitation', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('COUNT(DISTINCT DATE(v.tanggal_visitation)) as hari, COUNT(DISTINCT DATE(v.tanggal_visitation), v.pasien_id) as pasien_hari')
            ->first();
        $perDay = fn ($d) => [
            'hari' => (int) ($d->hari ?? 0),
            'pasienPerHari' => ($d->hari ?? 0) > 0 ? $d->pasien_hari / $d->hari : 0,
        ];

        $wilayah = Wilayah::lookup($rows->pluck('village_id'));

        // All clinics: a patient seen at two clinics is one patient (visits and omset added up)
        $all = $rows->groupBy('pasien_id')->map(function ($r) {
            $first = $r->first();

            return (object) [
                'pasien_id' => $first->pasien_id, 'tanggal_lahir' => $first->tanggal_lahir, 'gender' => $first->gender,
                'status_pasien' => $first->status_pasien, 'village_id' => $first->village_id,
                'visits' => (int) $r->sum('visits'), 'revenue' => (float) $r->sum('revenue'),
            ];
        })->values();

        return [
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'all' => $this->stats($all, $end, $wilayah) + $perDay($allDays),
            'clinics' => array_map(
                fn ($c) => $c + $perDay($days[$c['klinik']->id] ?? null),
                Clinics::sections($rows, fn ($klinikRows) => $this->stats($klinikRows->values(), $end, $wilayah), true)
            ),
        ];
    }

    /** Statistics of a set of patient rows (pasien_id, tanggal_lahir, gender, status_pasien, village_id, visits, revenue). */
    private function stats(Collection $summary, Carbon $end, Collection $wilayah): array
    {
        $patients = $summary->count();
        $revenue = (float) $summary->sum('revenue');
        $visits = (int) $summary->sum('visits');

        $ages = $summary->map(function ($row) use ($end) {
            try {
                // Carbon 3 returns fractional years; whole years keep 24.9 inside "18–24"
                return $row->tanggal_lahir ? (int) floor(Carbon::parse($row->tanggal_lahir)->diffInYears($end)) : null;
            } catch (\Throwable $e) {
                return null;
            }
        });

        $ageRows = collect(self::AGE_BUCKETS)->map(function ($bucket) use ($ages, $patients, $summary) {
            [$label, $min, $max] = $bucket;
            $keys = $ages->filter(fn ($age) => $age !== null && $age >= $min && ($max === null || $age <= $max))->keys();
            $count = $keys->count();

            return [
                'label' => $label,
                'count' => $count,
                'pct' => Fmt::share($count, $patients),
                'spend' => $count > 0 ? $summary->only($keys->all())->sum('revenue') / $count : 0,
            ];
        });

        $gender = $summary->countBy(fn ($row) => match (strtolower(trim((string) $row->gender))) {
            'l', 'male', 'laki-laki', 'lakilaki' => 'Laki-laki',
            'p', 'female', 'perempuan' => 'Perempuan',
            default => 'Tidak diketahui',
        });

        $statuses = $summary
            ->countBy(fn ($row) => trim((string) $row->status_pasien) ?: 'Regular')
            ->sortDesc()
            ->take(4)
            ->map(fn ($count, $label) => ['label' => $label, 'count' => $count, 'pct' => Fmt::share($count, $patients)])
            ->values();

        // Patients per area at every level (Statistik Pasien switches level and searches in the browser);
        // patients without village_id (old patients with a text address only) are counted apart
        $wilayahStats = Wilayah::breakdown($summary, $wilayah);

        return [
            'patients' => $patients,
            'visits' => $visits,
            'revenue' => $revenue,
            'revenuePerPatient' => $patients > 0 ? $revenue / $patients : 0,
            'revenuePerVisit' => $visits > 0 ? $revenue / $visits : 0,
            'averageAge' => $ages->filter(fn ($a) => $a !== null)->avg(),
            'ages' => $ageRows->all(),
            'unknownAge' => $ages->filter(fn ($age) => $age === null)->count(),
            'gender' => [
                ['label' => 'Perempuan', 'value' => Fmt::num($gender['Perempuan'] ?? 0), 'count' => (int) ($gender['Perempuan'] ?? 0), 'pct' => Fmt::share($gender['Perempuan'] ?? 0, $patients), 'color' => Fmt::SERIES[0]],
                ['label' => 'Laki-laki', 'value' => Fmt::num($gender['Laki-laki'] ?? 0), 'count' => (int) ($gender['Laki-laki'] ?? 0), 'pct' => Fmt::share($gender['Laki-laki'] ?? 0, $patients), 'color' => Fmt::SERIES[1]],
                ['label' => 'Tidak diketahui', 'value' => Fmt::num($gender['Tidak diketahui'] ?? 0), 'count' => (int) ($gender['Tidak diketahui'] ?? 0), 'pct' => Fmt::share($gender['Tidak diketahui'] ?? 0, $patients), 'color' => Fmt::OTHER],
            ],
            'statuses' => $statuses->all(),
            'areas' => $wilayahStats['areas'],
            'noWilayah' => $wilayahStats['noWilayah'],
        ];
    }
}
