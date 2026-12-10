<?php

namespace App\Support\Dashboard\Widgets;

use App\Models\User;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\Fmt;
use App\Support\Dashboard\HariPraktek;
use App\Support\Dashboard\Revenue;
use App\Support\Dashboard\RevenueTargets;
use Carbon\Carbon;

/**
 * Omset per clinic as of the end of the selected period: MTD with growth vs last month (same days),
 * month target and pace, YTD with growth vs last year, and the YTD target.
 */
class RevenueKlinikWidget implements Widget
{
    public function data(User $user, array $filter): array
    {
        $ref = $filter['period_end']->copy()->startOfDay();
        if ($ref->isFuture()) {
            $ref = Carbon::today();
        }

        $monthStart = $ref->copy()->startOfMonth();
        $prevMonthStart = $monthStart->copy()->subMonthNoOverflow();
        $prevMonthRef = $prevMonthStart->copy()->day(min($ref->day, $prevMonthStart->daysInMonth));
        $yearStart = $ref->copy()->startOfYear();
        $lastYearRef = $ref->copy()->subYearNoOverflow();

        $mtd = Revenue::byKlinik($monthStart, $ref);
        $mtdPrev = Revenue::byKlinik($prevMonthStart, $prevMonthRef);
        $ytd = Revenue::byKlinik($yearStart, $ref);
        $ytdPrev = Revenue::byKlinik($lastYearRef->copy()->startOfYear(), $lastYearRef);
        $monthTargets = RevenueTargets::forPeriod($monthStart, $ref)['byKlinik'];
        $ytdTargets = RevenueTargets::forPeriod($yearStart, $ref);

        // Kunjungan (visits with a transacted invoice, same basis as omset), same periods as the omset
        $lastYearStart = $lastYearRef->copy()->startOfYear();
        $visits = [
            'mtd' => Revenue::visitCounts($monthStart, $ref), 'mtdPrev' => Revenue::visitCounts($prevMonthStart, $prevMonthRef),
            'ytd' => Revenue::visitCounts($yearStart, $ref), 'ytdPrev' => Revenue::visitCounts($lastYearStart, $lastYearRef),
        ];
        $visitTotals = [
            'mtd' => Revenue::visitTotals($monthStart, $ref), 'mtdPrev' => Revenue::visitTotals($prevMonthStart, $prevMonthRef),
            'ytd' => Revenue::visitTotals($yearStart, $ref), 'ytdPrev' => Revenue::visitTotals($lastYearStart, $lastYearRef),
        ];
        $visitStats = function (callable $of) {
            $stat = fn ($now, $prev) => [
                'visits' => (int) ($now->visits ?? 0),
                'pasien' => (int) ($now->pasien ?? 0),
                'perHari' => ($now->hari ?? 0) > 0 ? $now->visits / $now->hari : 0,
                'trend' => Fmt::trend((float) ($now->visits ?? 0), (float) ($prev->visits ?? 0)),
            ];

            return ['mtd' => $stat($of('mtd'), $of('mtdPrev')), 'ytd' => $stat($of('ytd'), $of('ytdPrev'))];
        };

        $pace = $ref->day / $ref->daysInMonth * 100;
        $totalMtd = (float) $mtd->sum();

        // Carry-over: Jan..this month's targets and omset per clinic (saldo from January, see RevenueTargets::carryOver)
        $yearTargets = RevenueTargets::monthsOfYear($ref->year);
        $yearActuals = Revenue::monthlyByKlinik($yearStart, $ref);
        $months = range(1, $ref->month);
        $series = fn (?string $klinikId) => [
            collect($months)->mapWithKeys(fn ($m) => [$m => $klinikId === null ? (float) ($yearTargets[$m] ?? collect())->sum() : (float) ($yearTargets[$m][$klinikId] ?? 0)])->all(),
            collect($months)->mapWithKeys(function ($m) use ($ref, $yearActuals, $klinikId) {
                $month = $yearActuals[sprintf('%04d-%02d', $ref->year, $m)] ?? collect();

                return [$m => $klinikId === null ? (float) $month->sum() : (float) ($month[$klinikId] ?? 0)];
            })->all(),
        ];
        $carryOver = function (?string $klinikId, float $mtd) use ($series, $ref, $monthStart) {
            $c = RevenueTargets::carryOver($ref->year, $ref->month, ...$series($klinikId));

            return $c + [
                'effectivePct' => $c['effective'] > 0 ? Fmt::share($mtd, $c['effective']) : null,
                'effectiveGap' => RevenueTargets::gap($mtd, $c['effective'], $monthStart, $ref),
            ];
        };

        // Hari praktek (a day with a transacted invoice, same basis as Kunjungan "/hari") / libur, MTD and YTD
        $klinikDays = HariPraktek::klinikDays($yearStart, $ref);
        // $days: ['all' => praktek days, 'asesmen' => days with a visit with asesmen]
        $hari = fn (array $days) => [
            'mtd' => HariPraktek::summary($days['all'] ?? [], $monthStart, $ref, [], $days['asesmen'] ?? []),
            'ytd' => HariPraktek::summary($days['all'] ?? [], $yearStart, $ref, [], $days['asesmen'] ?? []),
        ];

        // Fixed clinic order (Premiere, Skin, Dental) so each clinic's card keeps its place
        $rows = Clinics::all()
            ->map(function ($klinik) use ($mtd, $mtdPrev, $ytd, $ytdPrev, $monthTargets, $ytdTargets, $totalMtd, $monthStart, $yearStart, $ref, $carryOver, $visits, $visitStats, $klinikDays, $hari) {
                $m = (float) ($mtd[$klinik->id] ?? 0);
                $y = (float) ($ytd[$klinik->id] ?? 0);
                $mt = (float) ($monthTargets[$klinik->id] ?? 0);
                $yt = (float) ($ytdTargets['byKlinik'][$klinik->id] ?? 0);

                return (object) [
                    'carry' => $carryOver((string) $klinik->id, $m),
                    'kunjungan' => $visitStats(fn ($period) => $visits[$period][$klinik->id] ?? null),
                    'hari' => $hari($klinikDays->get((string) $klinik->id, [])),
                    'klinik' => $klinik,
                    'mtd' => $m,
                    'share' => Fmt::share($m, $totalMtd),
                    'mom' => Fmt::trend($m, (float) ($mtdPrev[$klinik->id] ?? 0)),
                    'monthTarget' => $mt,
                    'monthPct' => $mt > 0 ? Fmt::share($m, $mt) : null,
                    'monthGap' => RevenueTargets::gap($m, $mt, $monthStart, $ref),
                    'ytd' => $y,
                    'yoy' => Fmt::trend($y, (float) ($ytdPrev[$klinik->id] ?? 0)),
                    'ytdTarget' => $yt,
                    'ytdPct' => $yt > 0 ? Fmt::share($y, $yt) : null,
                    'ytdGap' => RevenueTargets::gap($y, $yt, $yearStart, $ref),
                ];
            })
            ->values();

        $sumMonthTarget = (float) $monthTargets->sum();

        return [
            'refLabel' => $ref->translatedFormat('d M Y'),
            'monthLabel' => $ref->translatedFormat('F'),
            'ytdTargetLabel' => $ytdTargets['label'],
            'pace' => $pace,
            'rows' => $rows->all(),
            'total' => (object) [
                'carry' => $carryOver(null, $totalMtd),
                'kunjungan' => $visitStats(fn ($period) => $visitTotals[$period]),
                // any clinic open that day
                'hari' => $hari([
                    'all' => $klinikDays->pluck('all')->flatten()->unique()->values()->all(),
                    'asesmen' => $klinikDays->pluck('asesmen')->flatten()->unique()->values()->all(),
                ]),
                'mtd' => $totalMtd,
                'mom' => Fmt::trend($totalMtd, (float) $mtdPrev->sum()),
                'monthTarget' => $sumMonthTarget,
                'monthPct' => $sumMonthTarget > 0 ? Fmt::share($totalMtd, $sumMonthTarget) : null,
                'monthGap' => RevenueTargets::gap($totalMtd, $sumMonthTarget, $monthStart, $ref),
                'ytdGap' => RevenueTargets::gap((float) $ytd->sum(), (float) $ytdTargets['total'], $yearStart, $ref),
                'ytd' => (float) $ytd->sum(),
                'yoy' => Fmt::trend((float) $ytd->sum(), (float) $ytdPrev->sum()),
                'ytdTarget' => (float) $ytdTargets['total'],
                'ytdPct' => $ytdTargets['total'] > 0 ? Fmt::share($ytd->sum(), $ytdTargets['total']) : null,
            ],
        ];
    }
}
