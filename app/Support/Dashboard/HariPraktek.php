<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Hari praktek / hari libur in a period, counted up to today (later days have not happened yet):
 * - klinik: a day with a transacted invoice of that clinic is a praktek day (same basis as Kunjungan "/hari");
 * - dokter: a day in the doctor's HRD jadwal (hrd_dokter_schedules) is a praktek day.
 * Praktek days split into "dengan asesmen" (a visit whose asesmen perawat / CPPT was filled, status_dokumen
 * asesmen or cppt) and "tanpa asesmen" (only visits without one: beli obat / produk, marketplace, …).
 * Every other day is libur; the libur list notes Sunday, national holiday (hrd_libur_nasional) and, for a
 * doctor, days with examined patients although there was no jadwal.
 */
class HariPraktek
{
    /** SQL: the visit v has an asesmen (perawat asesmen or CPPT filled) */
    private const ASESMEN_SQL = "COALESCE(v.status_dokumen, '') <> ''";

    /**
     * klinik_id => ['all' => Y-m-d with a transacted invoice, 'asesmen' => those with an invoice of a visit
     * with asesmen] in [$from, $to] (report date, clinic cut off)
     */
    public static function klinikDays(Carbon $from, Carbon $to): \Illuminate\Support\Collection
    {
        return Revenue::between($from, $to)
            ->join('erm_visitations as v', 'v.id', '=', 'fi.visitation_id')
            ->selectRaw('v.klinik_id, ' . Revenue::reportDateSql() . ' as day, MAX(CASE WHEN ' . self::ASESMEN_SQL . ' THEN 1 ELSE 0 END) as asesmen')
            ->groupBy('v.klinik_id', 'day')
            ->get()
            ->groupBy(fn ($r) => (string) $r->klinik_id)
            ->map(fn ($rows) => [
                'all' => $rows->pluck('day')->map(fn ($d) => (string) $d)->values()->all(),
                'asesmen' => $rows->where('asesmen', 1)->pluck('day')->map(fn ($d) => (string) $d)->values()->all(),
            ]);
    }

    /** Summary for one doctor: praktek = jadwal days; days with examined patients are marked on libur days */
    public static function dokter(int $dokterId, Carbon $start, Carbon $end): array
    {
        $range = [$start->toDateString(), $end->toDateString()];
        $jadwal = DB::table('hrd_dokter_schedules')->where('dokter_id', $dokterId)->whereBetween('date', $range)
            ->distinct()->pluck('date')->all();
        $visits = DB::table('erm_visitations as v')->where('v.dokter_id', $dokterId)->where('v.status_kunjungan', 2)
            ->whereBetween('v.tanggal_visitation', $range);
        $visitDays = (clone $visits)->distinct()->pluck('v.tanggal_visitation')->all();
        $asesmenDays = (clone $visits)->whereRaw(self::ASESMEN_SQL)->distinct()->pluck('v.tanggal_visitation')->all();

        return self::summary($jadwal, $start, $end, $visitDays, $asesmenDays) + ['visitDays' => count(self::upToToday($visitDays, $start, $end))];
    }

    /**
     * @param  iterable  $praktekDates  dates (Y-m-d…) that count as praktek
     * @param  iterable  $markDates  dates to note on a libur day ("ada pasien")
     * @param  iterable|null  $asesmenDates  dates with an asesmen; given = praktek split into dengan / tanpa asesmen
     * @return array{days:int, praktek:int, libur:int, asesmen:?int, tanpaAsesmen:?int, untilLabel:string,
     *   months:list<array{label:string, dates:list<array>}>, tanpaAsesmenMonths:list<array>}
     */
    public static function summary(iterable $praktekDates, Carbon $start, Carbon $end, iterable $markDates = [], ?iterable $asesmenDates = null): array
    {
        $from = $start->copy()->startOfDay();
        $to = $end->copy()->startOfDay()->min(Carbon::today());
        $praktek = array_flip(self::upToToday($praktekDates, $start, $end));
        $marked = array_flip(self::upToToday($markDates, $start, $end));
        $asesmen = $asesmenDates === null ? null : array_flip(self::upToToday($asesmenDates, $start, $end));

        $result = [
            'days' => 0, 'praktek' => 0, 'libur' => 0,
            'asesmen' => $asesmen === null ? null : 0, 'tanpaAsesmen' => $asesmen === null ? null : 0,
            'untilLabel' => $to->translatedFormat('d M Y'), 'months' => [], 'tanpaAsesmenMonths' => [],
        ];
        if ($to->lt($from)) {
            return $result;
        }

        $holidays = self::holidays($from, $to);
        $months = [];
        $tanpa = [];
        $entry = fn (Carbon $day, array $notes) => [
            'date' => $day->toDateString(),
            'label' => $day->translatedFormat('D, d M'),
            'weekend' => $day->isSunday(),
            'holiday' => isset($holidays[$day->toDateString()]),
            'note' => implode(' · ', array_values(array_filter($notes))),
        ];
        foreach (CarbonPeriod::create($from, '1 day', $to) as $day) {
            $key = $day->toDateString();
            $ym = $day->format('Y-m');
            $result['days']++;
            if (isset($praktek[$key])) {
                $result['praktek']++;
                if ($asesmen !== null) {
                    if (isset($asesmen[$key])) {
                        $result['asesmen']++;
                    } else {
                        $result['tanpaAsesmen']++;
                        $tanpa[$ym]['label'] = $day->translatedFormat('F Y');
                        $tanpa[$ym]['dates'][] = $entry($day, [$holidays[$key] ?? null]);
                    }
                }

                continue;
            }
            $result['libur']++;
            $months[$ym]['label'] = $day->translatedFormat('F Y');
            $months[$ym]['dates'][] = $entry($day, [$holidays[$key] ?? null, isset($marked[$key]) ? 'ada pasien tanpa jadwal' : null]);
        }
        $result['months'] = array_values($months);
        $result['tanpaAsesmenMonths'] = array_values($tanpa);

        return $result;
    }

    /** Distinct Y-m-d of $dates inside [$start, min($end, today)] */
    private static function upToToday(iterable $dates, Carbon $start, Carbon $end): array
    {
        $from = $start->toDateString();
        $to = min($end->toDateString(), Carbon::today()->toDateString());

        return collect($dates)->map(fn ($d) => substr((string) $d, 0, 10))
            ->filter(fn ($d) => $d >= $from && $d <= $to)->unique()->values()->all();
    }

    /** Y-m-d => holiday name; empty when the table is missing (production schema can lag behind) */
    private static function holidays(Carbon $from, Carbon $to): array
    {
        try {
            return \App\Models\HRD\LiburNasional::namesByDate($from->toDateString(), $to->toDateString());
        } catch (\Throwable $e) {
            return [];
        }
    }
}
