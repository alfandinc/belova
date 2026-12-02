<?php

namespace App\Support\Dashboard\Widgets;

use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Dokters;
use App\Support\Dashboard\Fmt;
use App\Support\Dashboard\Revenue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Per doctor in the period, one table per clinic (the doctor's clinic): photo, kunjungan and pasien (examined
 * visits, status_kunjungan 2, by visit date), omset (paid invoices of the doctor's visits by payment date, minus
 * approved returs) with
 * growth vs the previous period of the same length, and omset per kunjungan. The table sorts by kunjungan or
 * omset in the browser; a click opens the doctor's detail (dashboard.dokter-detail).
 */
class KinerjaDokterWidget implements Widget
{
    public function data(User $user, array $filter): array
    {
        $start = $filter['period_start']->copy()->startOfDay();
        $end = $filter['period_end']->copy()->endOfDay();
        $days = (int) $start->diffInDays($end->copy()->startOfDay()) + 1;
        $prevEnd = $start->copy()->subDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1);

        // Net omset per doctor: paid invoices minus approved returs (same basis as Sumber Omset / Omset per Klinik)
        $omset = function ($from, $to) {
            $byDokter = fn ($query, string $sum) => $query
                ->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
                ->whereNotNull('v.dokter_id')
                ->groupBy('v.dokter_id')
                ->selectRaw("v.dokter_id, SUM({$sum}) as total")
                ->pluck('total', 'dokter_id');
            $sold = $byDokter(Revenue::between($from, $to), 'fi.total_amount');
            $retur = $byDokter(Revenue::returBetween($from, $to), 'r.total_amount');

            return $sold->keys()->merge($retur->keys())->unique()
                ->mapWithKeys(fn ($id) => [$id => (float) ($sold[$id] ?? 0) - (float) ($retur[$id] ?? 0)]);
        };
        $current = $omset($start, $end);
        $previous = $omset($prevStart, $prevEnd);

        $visits = DB::table('erm_visitations')
            ->where('status_kunjungan', 2)
            ->whereNotNull('dokter_id')
            ->whereBetween('tanggal_visitation', [$start->toDateString(), $end->toDateString()])
            ->groupBy('dokter_id')
            ->selectRaw('dokter_id, COUNT(*) as visits, COUNT(DISTINCT pasien_id) as patients')
            ->get()
            ->keyBy('dokter_id');

        $ids = $current->keys()->merge($visits->keys())->unique();
        $info = Dokters::info($ids);
        $total = (float) $current->sum();

        $rows = $ids->map(function ($id) use ($info, $current, $previous, $visits, $total) {
            $d = $info->get($id);
            $omset = (float) ($current[$id] ?? 0);
            $v = (int) ($visits[$id]->visits ?? 0);

            return (object) [
                'id' => (int) $id,
                'klinik_id' => $d->klinik_id ?? null,
                'nama' => $d->nama ?? 'Dokter #' . $id,
                'spesialis' => $d->spesialis ?? null,
                'photo' => $d->photo ?? null,
                'initials' => $d->initials ?? '?',
                'total' => $omset,
                'share' => Fmt::share($omset, $total),
                'visits' => $v,
                'patients' => (int) ($visits[$id]->patients ?? 0),
                'average' => $v > 0 ? $omset / $v : 0,
                'trend' => Fmt::trend($omset, (float) ($previous[$id] ?? 0)),
            ];
        })
            ->filter(fn ($r) => $r->total != 0 || $r->visits > 0)
            ->sortByDesc('total')
            ->values();

        return [
            'periodLabel' => $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y'),
            'previousLabel' => $prevStart->translatedFormat('d M') . ' – ' . $prevEnd->translatedFormat('d M Y'),
            'total' => $total,
            'visits' => (int) $rows->sum('visits'),
            'clinics' => Clinics::sections($rows, fn ($doctors) => [
                'total' => (float) $doctors->sum('total'),
                'visits' => (int) $doctors->sum('visits'),
                'rows' => $doctors->values()->all(),
            ], true),
            // Click on a doctor: detail modal (null while a stale route cache lacks the route)
            'detailUrl' => Route::has('dashboard.dokter-detail')
                ? route('dashboard.dokter-detail', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])
                : null,
            // "Head to head": starts with the two doctors with the highest omset
            'compareUrl' => Route::has('dashboard.dokter-compare') && $rows->count() >= 2
                ? route('dashboard.dokter-compare', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])
                : null,
            'compareIds' => $rows->take(2)->pluck('id')->implode(','),
        ];
    }
}
