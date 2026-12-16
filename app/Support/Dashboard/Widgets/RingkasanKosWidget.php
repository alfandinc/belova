<?php

namespace App\Support\Dashboard\Widgets;

use App\Http\Controllers\BCL\InventoriesController;
use App\Models\BCL\Fin_jurnal;
use App\Models\BCL\Rooms;
use App\Models\BCL\tr_renter;
use App\Models\User;
use App\Services\BCL\RentalService;
use App\Support\Dashboard\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Kos BCL at a glance: room status today (same rules as the room map), cash in/out for the dashboard
 * period vs the previous period, receivables, and what needs attention.
 */
class RingkasanKosWidget implements Widget
{
    private const DAYS_AHEAD = 7;

    public function data(User $user, array $filter): array
    {
        $rental = app(RentalService::class);
        $today = Carbon::today();
        $todayStr = $today->format('Y-m-d');

        // ---- room status today
        $totalRooms = Rooms::count();
        $active = tr_renter::whereNull('cancelled_at')
            ->whereDate('tgl_mulai', '<=', $todayStr)
            ->whereDate('tgl_selesai', '>', $todayStr)
            ->get(['trans_id', 'room_id', 'id_renter', 'tgl_selesai']);
        $activeRooms = $active->pluck('room_id')->unique();
        $overdueRooms = $rental->overstaysByRoom()->keys()->diff($activeRooms);
        $future = tr_renter::whereNull('cancelled_at')->whereDate('tgl_mulai', '>', $todayStr)->get(['room_id', 'id_renter', 'tgl_mulai']);
        $bookedRooms = $future->pluck('room_id')->unique()->diff($activeRooms)->diff($overdueRooms);

        $occupied = $activeRooms->count();
        $overdue = $overdueRooms->count();
        $booked = $bookedRooms->count();
        $vacant = max($totalRooms - $occupied - $overdue - $booked, 0);

        // Ending within a week and not renewed yet (renewal = same renter starting on the end date).
        $expiring = $active->filter(fn ($trx) => Carbon::parse($trx->tgl_selesai)->lte($today->copy()->addDays(self::DAYS_AHEAD))
            && !$future->contains(fn ($b) => $b->id_renter == $trx->id_renter && $b->tgl_mulai === $trx->tgl_selesai))->count();

        // ---- cash for the period (same basis as the room page's monthly summary)
        $start = $filter['period_start']->copy()->startOfDay();
        $end = $filter['period_end']->copy()->startOfDay();
        $days = (int) $start->diffInDays($end) + 1;
        $prevEnd = $start->copy()->subDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1);
        $cash = fn (Carbon $from, Carbon $to) => Fin_jurnal::where('kode_akun', RentalService::ACCOUNT_CASH)
            ->whereBetween('tanggal', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->selectRaw('COALESCE(SUM(debet), 0) as masuk, COALESCE(SUM(kredit), 0) as keluar')
            ->first();
        $now = $cash($start, $end);
        $prev = $cash($prevStart, $prevEnd);
        $rentIncome = (float) Fin_jurnal::where('kode_akun', RentalService::ACCOUNT_REVENUE)->where('pos', 'K')
            ->whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])->sum('kredit');

        // ---- receivables + inventory maintenance due
        $unpaid = $rental->unpaidItems();
        $inventory = DB::query()->fromSub(app(InventoriesController::class)->statusQuery(), 's')
            ->selectRaw("SUM(status = 'overdue') as overdue, SUM(status = 'soon') as soon")->first();

        [$byDuration, $byCategory, $trxCount, $trxValue] = $this->transactions($start, $end, $activeRooms);

        $year = (int) $filter['period_end']->year;
        $nights = $this->occupiedNights();

        $accrual = $this->accrual($year, $start, $end);

        $overdueRenters = $rental->overstaysByRoom()->only($overdueRooms->all())->pluck('id_renter');
        $residents = $this->residents($start, $end, $prevStart, $prevEnd, $active->pluck('id_renter')->merge($overdueRenters)->unique(), $overdueRenters);

        return [
            'categoryStats' => $this->categoryStats($start, $end),
            'residents' => $residents,
            'accrual' => $accrual,
            'income' => $this->incomeByType($start, $end),
            'year' => $year,
            'occupancy12' => $this->occupancyChart($year, $totalRooms, $nights),
            'occupancyYears' => $this->occupancyYears($totalRooms, $nights),
            'trxCount' => $trxCount,
            'trxValue' => $trxValue,
            'durationPie' => self::pie(array_map(fn ($r) => array_filter([
                'label' => $r['label'], 'amount' => $r['value'], 'sub' => Fmt::num($r['count']) . ' transaksi', 'color' => $r['color'] ?? null,
            ], fn ($v) => $v !== null), $byDuration)),
            'categoryPie' => self::pie(array_map(fn ($r) => [
                'label' => $r['label'], 'amount' => $r['value'],
                'sub' => Fmt::num($r['count']) . ' transaksi · terisi hari ini ' . $r['occupied'] . '/' . $r['rooms'] . ' kamar',
            ], $byCategory)),
            'statusPie' => self::pie([
                ['label' => 'Dihuni', 'amount' => $occupied, 'value' => $occupied . ' kamar', 'color' => 'var(--dw-series-1)'],
                ['label' => 'Lewat masa sewa', 'amount' => $overdue, 'value' => $overdue . ' kamar', 'color' => 'var(--dw-critical)'],
                ['label' => 'Kosong, ada booking', 'amount' => $booked, 'value' => $booked . ' kamar', 'color' => 'var(--dw-warning)'],
                ['label' => 'Kosong', 'amount' => $vacant, 'value' => $vacant . ' kamar', 'color' => 'var(--dw-other)'],
            ], 'number'),
            'totalRooms' => $totalRooms,
            'filled' => $occupied + $overdue,
            'occupancy' => $totalRooms > 0 ? (int) round(($occupied + $overdue) / $totalRooms * 100) : 0,
            'cashIn' => (float) $now->masuk,
            'cashOut' => (float) $now->keluar,
            'net' => (float) $now->masuk - (float) $now->keluar,
            'rentIncome' => $rentIncome,
            'cashInTrend' => Fmt::trend((float) $now->masuk, (float) $prev->masuk),
            'cashOutTrend' => Fmt::trend((float) $now->keluar, (float) $prev->keluar, false),
            'previousLabel' => $prevStart->translatedFormat('d M') . ' – ' . $prevEnd->translatedFormat('d M Y'),
            'receivable' => (float) $unpaid->sum('kurang'),
            'unpaidCount' => $unpaid->count(),
            'attention' => array_values(array_filter([
                ['icon' => 'alert-octagon', 'tone' => 'critical', 'count' => $overdue, 'title' => 'Lewat masa sewa', 'meta' => 'Belum perpanjang / belum dikonfirmasi keluar', 'href' => route('bcl.rooms')],
                ['icon' => 'clock', 'tone' => 'warning', 'count' => $expiring, 'title' => 'Habis ≤ ' . self::DAYS_AHEAD . ' hari', 'meta' => 'Belum diperpanjang', 'href' => route('bcl.rooms')],
                ['icon' => 'credit-card', 'tone' => 'warning', 'count' => $unpaid->count(), 'title' => 'Belum lunas', 'meta' => 'Sisa ' . Fmt::rp($unpaid->sum('kurang')), 'href' => route('bcl.rooms')],
                ['icon' => 'tool', 'tone' => 'warning', 'count' => (int) $inventory->overdue, 'title' => 'Inventaris telat dirawat', 'meta' => 'Jadwal perawatan rutin terlewat' . ((int) $inventory->soon > 0 ? ' · ' . (int) $inventory->soon . ' lagi jatuh tempo minggu ini' : ''), 'href' => route('bcl.inventories.index')],
            ], fn ($row) => $row['count'] > 0)),
        ];
    }

    /** Day number (days since 1970, UTC) of a Y-m-d date: plain integers keep day loops over years fast. */
    private static function dayNo($date): int
    {
        return intdiv(strtotime(substr((string) $date, 0, 10) . ' 00:00:00 UTC'), 86400);
    }

    /**
     * Pendapatan diakui (accrual): every rental's contract value spread evenly over its nights [tgl_mulai,
     * tgl_selesai), so a long rental paid up front counts in the months it is lived in. Room rentals =
     * bcl_tr_renter.harga (cancelled ones left out); extras = harga × lama_sewa × qty over their own dates
     * (left out when their rental is cancelled); a contract without nights counts on its start day; potongan
     * jaminan (pendapatan lain) on its journal day. Next to it: rent payments received (revenue journal,
     * kredit − debet) and "diterima di muka" = paid but not lived yet, as of today, per document.
     */
    private function accrual(int $year, Carbon $start, Carbon $end): array
    {
        $contracts = DB::table('bcl_tr_renter')->whereNull('cancelled_at')
            ->get(['trans_id as doc', 'tgl_mulai', 'tgl_selesai', DB::raw('harga as total')])
            ->concat(DB::table('bcl_extra_rent as e')
                ->leftJoin('bcl_tr_renter as t', 't.trans_id', '=', 'e.parent_trans')
                ->whereNull('t.cancelled_at')
                ->get(['e.kode as doc', 'e.tgl_mulai', 'e.tgl_selesai', DB::raw('e.harga * e.lama_sewa * e.qty as total')]));

        $today = self::dayNo(Carbon::today()->format('Y-m-d'));
        $byDay = [];
        $earnedToday = [];   // doc => recognised up to and including today
        foreach ($contracts as $c) {
            $total = (float) $c->total;
            if ($total == 0.0 || !$c->tgl_mulai) {
                continue;
            }
            $first = self::dayNo($c->tgl_mulai);
            $nights = $c->tgl_selesai ? max(self::dayNo($c->tgl_selesai) - $first, 1) : 1;
            $rate = $total / $nights;
            for ($d = $first; $d < $first + $nights; $d++) {
                $byDay[$d] = ($byDay[$d] ?? 0) + $rate;
            }
            $earnedToday[$c->doc] = ($earnedToday[$c->doc] ?? 0) + $rate * max(0, min($nights, $today - $first + 1));
        }
        // Potongan jaminan: no period, on its journal day
        foreach (Fin_jurnal::where('kode_akun', RentalService::ACCOUNT_OTHER_INCOME)
            ->selectRaw('tanggal, SUM(kredit) - SUM(debet) as total')->groupBy('tanggal')->get() as $row) {
            $d = self::dayNo($row->tanggal);
            $byDay[$d] = ($byDay[$d] ?? 0) + (float) $row->total;
        }

        // Rent payments received per day (revenue journal, net of corrections) and per document up to today
        $paid = Fin_jurnal::where('kode_akun', RentalService::ACCOUNT_REVENUE)
            ->selectRaw('tanggal, doc_id, SUM(kredit) - SUM(debet) as total')->groupBy('tanggal', 'doc_id')->get();
        $paidByDay = [];
        $paidToday = [];
        foreach ($paid as $row) {
            $d = self::dayNo($row->tanggal);
            $paidByDay[$d] = ($paidByDay[$d] ?? 0) + (float) $row->total;
            if ($d <= $today) {
                $paidToday[$row->doc_id] = ($paidToday[$row->doc_id] ?? 0) + (float) $row->total;
            }
        }
        $unearned = collect($paidToday)->map(fn ($p, $doc) => max(0, $p - ($earnedToday[$doc] ?? 0)))->sum();

        $sum = fn (array $days, int $from, int $to) => array_sum(array_filter($days, fn ($d) => $d >= $from && $d <= $to, ARRAY_FILTER_USE_KEY));
        $months = range(1, 12);
        $monthRange = fn ($m) => [self::dayNo(sprintf('%04d-%02d-01', $year, $m)), self::dayNo(Carbon::create($year, $m, 1)->endOfMonth()->format('Y-m-d'))];
        $from = self::dayNo($start->format('Y-m-d'));
        $to = self::dayNo($end->format('Y-m-d'));

        return [
            'earned' => $sum($byDay, $from, $to),
            'received' => $sum($paidByDay, $from, $to),
            'unearned' => (float) $unearned,
            'chart' => [
                'type' => 'bar',
                'format' => 'rupiah',
                'height' => 240,
                'categories' => array_map(fn ($m) => Carbon::create($year, $m, 1)->translatedFormat('M'), $months),
                'series' => [
                    ['name' => 'Pendapatan diakui', 'values' => array_map(fn ($m) => round($sum($byDay, ...$monthRange($m))), $months), 'color' => '--dw-series-1'],
                    ['name' => 'Pembayaran diterima', 'values' => array_map(fn ($m) => round($sum($paidByDay, ...$monthRange($m))), $months), 'color' => '--dw-other'],
                ],
            ],
        ];
    }

    /**
     * Pendapatan of the period by type, from the journal (net: kredit − debet, so corrections count):
     * revenue lines whose doc_id is an extra (bcl_extra_rent.kode) go to that extra's name (Extra bed, Extend
     * kamar, LAN, …), the other revenue lines are "Sewa kamar"; pendapatan lain (potongan jaminan) apart.
     *
     * @return array{rows: list<array>, total: float}
     */
    private function incomeByType(Carbon $start, Carbon $end): array
    {
        $rows = DB::table('bcl_fin_jurnal as j')
            ->leftJoin('bcl_extra_rent as e', 'e.kode', '=', 'j.doc_id')
            ->whereIn('j.kode_akun', [RentalService::ACCOUNT_REVENUE, RentalService::ACCOUNT_OTHER_INCOME])
            ->whereBetween('j.tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->selectRaw("j.kode_akun, UPPER(TRIM(e.nama)) as extra, SUM(j.kredit) - SUM(j.debet) as total")
            ->groupBy('j.kode_akun', 'extra')
            ->get();

        $amounts = collect();
        foreach ($rows as $r) {
            $label = $r->kode_akun === RentalService::ACCOUNT_OTHER_INCOME
                ? 'Potongan jaminan'
                : ($r->extra ? ucwords(strtolower($r->extra)) : 'Sewa kamar');
            $amounts[$label] = ($amounts[$label] ?? 0) + (float) $r->total;
        }
        $amounts = $amounts->filter(fn ($v) => abs($v) >= 0.5);
        $total = (float) $amounts->sum();

        // Sewa kamar first, the extras by amount, potongan jaminan last
        $order = fn ($label) => $label === 'Sewa kamar' ? 0 : ($label === 'Potongan jaminan' ? 2 : 1);
        $colors = ['var(--dw-series-1)', 'var(--dw-series-2)', 'var(--dw-series-3)', 'var(--dw-series-4)', 'var(--dw-series-5)', 'var(--dw-series-6)'];

        return [
            'total' => $total,
            'rows' => $amounts->sortByDesc(fn ($v) => $v)->sortBy(fn ($v, $label) => $order($label))
                ->map(fn ($v, $label) => ['label' => $label, 'amount' => (float) $v, 'pct' => Fmt::share($v, $total)])
                ->values()
                ->map(fn ($row, $i) => $row + ['color' => $row['label'] === 'Potongan jaminan' ? 'var(--dw-other)' : $colors[$i % count($colors)]])
                ->all(),
        ];
    }

    /**
     * Room-nights occupied per room and day (a room counted once a day, also when two rentals overlap on a
     * renewal day) from every rental that is not cancelled, up to today (no future bookings). Night = the days
     * from tgl_mulai up to the day before tgl_selesai. Returns 'Y-m' => occupied room-nights.
     */
    private function occupiedNights(): array
    {
        $today = self::dayNo(Carbon::today()->format('Y-m-d'));
        $rentals = DB::table('bcl_tr_renter')->whereNull('cancelled_at')
            ->whereDate('tgl_mulai', '<=', Carbon::today()->format('Y-m-d'))
            ->get(['room_id', 'tgl_mulai', 'tgl_selesai']);

        $seen = [];
        $byDay = [];
        foreach ($rentals as $r) {
            $last = min(self::dayNo($r->tgl_selesai) - 1, $today);
            for ($d = self::dayNo($r->tgl_mulai); $d <= $last; $d++) {
                if (!isset($seen[$r->room_id][$d])) {
                    $seen[$r->room_id][$d] = true;
                    $byDay[$d] = ($byDay[$d] ?? 0) + 1;
                }
            }
        }

        $nights = [];
        foreach ($byDay as $d => $count) {
            $ym = gmdate('Y-m', $d * 86400);
            $nights[$ym] = ($nights[$ym] ?? 0) + $count;
        }

        return $nights;
    }

    /**
     * Tingkat hunian per month of $year (line with values) with the year before (dashed): occupied room-nights /
     * (rooms × days of the month, up to today). Uses today's room count (rooms have no history).
     */
    private function occupancyChart(int $year, int $rooms, array $nights): array
    {
        $today = Carbon::today();
        $rate = function (int $y, int $m) use ($nights, $rooms, $today) {
            $first = Carbon::create($y, $m, 1);
            if ($rooms === 0 || $first->gt($today)) {
                return null;
            }
            $days = $first->isSameMonth($today) ? $today->day : $first->daysInMonth;

            return round(($nights[$first->format('Y-m')] ?? 0) / ($rooms * $days) * 100, 1);
        };
        $months = range(1, 12);
        $current = array_map(fn ($m) => $rate($year, $m), $months);
        $previous = array_map(fn ($m) => $rate($year - 1, $m), $months);
        $prevDecember = $rate($year - 1, 12);

        // Per month: rate, change vs the month before (percentage points; January vs December of last year)
        // and vs the same month last year
        $rows = [];
        foreach ($months as $i => $m) {
            if ($current[$i] === null) {
                continue;
            }
            $before = $i === 0 ? $prevDecember : $current[$i - 1];
            $rows[] = [
                'label' => Carbon::create($year, $m, 1)->translatedFormat('F'),
                'pct' => $current[$i],
                'vsPrevMonth' => $before === null ? null : round($current[$i] - $before, 1),
                'lastYear' => $previous[$i],
                'vsLastYear' => $previous[$i] === null ? null : round($current[$i] - $previous[$i], 1),
                'partial' => Carbon::create($year, $m, 1)->isSameMonth($today),
            ];
        }

        return [
            'chart' => [
                'type' => 'line',
                'format' => 'percent',
                'height' => 250,
                'labels' => [0],
                'categories' => array_map(fn ($m) => Carbon::create($year, $m, 1)->translatedFormat('M'), $months),
                'series' => [
                    ['name' => (string) $year, 'values' => $current, 'color' => '--dw-series-1'],
                    ['name' => (string) ($year - 1), 'values' => $previous, 'color' => '--dw-other', 'dashed' => true],
                ],
            ],
            'rows' => $rows,
        ];
    }

    /** Average tingkat hunian per year since the first rental: [year, pct, nights, capacity], newest first. */
    private function occupancyYears(int $rooms, array $nights): array
    {
        if ($rooms === 0) {
            return [];
        }
        $today = Carbon::today();
        $nights = collect($nights);
        if ($nights->isEmpty()) {
            return [];
        }
        // The first year counts from the month of the first rental, the current year up to today
        $start = Carbon::createFromFormat('Y-m-d', $nights->keys()->sort()->first() . '-01')->startOfDay();
        $byYear = $nights->groupBy(fn ($n, $ym) => (int) substr($ym, 0, 4), true)->map->sum();

        return $byYear->map(function ($nights, $year) use ($rooms, $today, $start) {
            $from = Carbon::create($year, 1, 1)->max($start);
            $to = $year === $today->year ? $today : Carbon::create($year, 12, 31);
            $days = (int) $from->diffInDays($to) + 1;
            $capacity = $rooms * $days;

            return [
                'year' => $year, 'pct' => Fmt::share($nights, $capacity), 'nights' => (int) $nights, 'capacity' => $capacity,
                'note' => $year === $today->year ? 's/d hari ini' : ($from->month > 1 ? 'mulai ' . $from->translatedFormat('M') : null),
            ];
        })->sortKeysDesc()->values()->all();
    }

    /**
     * Rental transactions made in the period (by transaction date, cancelled ones left out), split by rental
     * term and length (harian, 1 / 2 minggu, 1 / 3 / 6 bulan, 1 tahun, …) and by room category. The category rows also show how many
     * rooms of that category are occupied today.
     */
    private function transactions(Carbon $start, Carbon $end, $activeRooms): array
    {
        $trx = DB::table('bcl_tr_renter as t')
            ->leftJoin('bcl_rooms as r', 'r.id', '=', 't.room_id')
            ->leftJoin('bcl_room_category as c', 'c.id_category', '=', 'r.room_category')
            ->whereNull('t.cancelled_at')
            ->whereBetween('t.tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get(['t.jangka_sewa', 't.lama_sewa', 't.harga', 'r.room_category', 'c.category_name']);

        // Per term and length (1 bulan, 3 bulan, 6 bulan, 2 minggu, …); daily rentals together as "Harian".
        // Only terms rented in the period; past 6 slices the smallest go to "Lainnya" (gray).
        $units = ['hari' => [1, 'hari'], 'minggu' => [2, 'minggu'], 'bulan' => [3, 'bulan'], 'tahun' => [4, 'tahun']];
        $byDuration = $trx->groupBy(function ($row) use ($units) {
            $unit = strtolower(trim((string) $row->jangka_sewa));
            if (!isset($units[$unit])) {
                return '9|0|Lainnya';
            }
            if ($unit === 'hari') {
                return '1|0|Harian';
            }

            return $units[$unit][0] . '|' . sprintf('%03d', max(1, (int) $row->lama_sewa)) . '|' . max(1, (int) $row->lama_sewa) . ' ' . $units[$unit][1];
        })->sortKeys()->map(fn ($rows, $key) => [
            'label' => explode('|', $key, 3)[2], 'count' => $rows->count(), 'value' => (float) $rows->sum('harga'),
        ])->values();
        if ($byDuration->count() > 6) {
            $keep = $byDuration->sortByDesc('value')->take(5)->keys();
            $rest = $byDuration->except($keep->all());
            $byDuration = $byDuration->only($keep->all())->values()
                ->push(['label' => 'Lainnya (' . $rest->pluck('label')->implode(', ') . ')', 'count' => $rest->sum('count'), 'value' => $rest->sum('value'), 'color' => 'var(--dw-other)']);
        }

        // Every category that has rooms, plus any category only seen in this period's transactions.
        $rooms = Rooms::get(['id', 'room_category']);
        $names = DB::table('bcl_room_category')->pluck('category_name', 'id_category');
        $categoryIds = $rooms->pluck('room_category')->merge($trx->pluck('room_category'))->unique();
        $byCategory = $categoryIds->map(function ($id) use ($trx, $rooms, $names, $activeRooms) {
            $rows = $trx->where('room_category', $id);
            $catRooms = $rooms->where('room_category', $id);

            return [
                'label' => $names[$id] ?? 'Tanpa kategori',
                'count' => $rows->count(),
                'value' => (float) $rows->sum('harga'),
                'rooms' => $catRooms->count(),
                'occupied' => $catRooms->pluck('id')->intersect($activeRooms)->count(),
            ];
        })->sortByDesc(fn ($row) => $row['count'] * 100000 + $row['rooms'])->values();

        return [$byDuration->values()->all(), $byCategory->all(), $trx->count(), (float) $trx->sum('harga')];
    }

    /**
     * Per room category for the period: average occupancy (occupied room-nights ÷ rooms × days, up to today),
     * potensi pendapatan (rooms × monthly price × months in the period, part months pro rata) and realisasi
     * (room rental value spread evenly over its nights, the nights inside the period; extras left out).
     * Monthly price = the newest "1 Bulan" package of the category; without one the shortest month/year
     * package per month, else a week/day package × 30 days.
     */
    private function categoryStats(Carbon $start, Carbon $end): array
    {
        $rooms = Rooms::get(['id', 'room_category']);
        $names = DB::table('bcl_room_category')->pluck('category_name', 'id_category');

        // ---- monthly price per category
        $prices = DB::table('bcl_pricelist')->orderByDesc('id')->get(['room_category', 'price', 'jangka_waktu', 'jangka_sewa'])
            ->groupBy('room_category')
            ->map(function ($lists) {
                $months = fn ($pl) => match (strtolower(trim((string) $pl->jangka_sewa))) {
                    'bulan' => (int) $pl->jangka_waktu,
                    'tahun' => 12 * (int) $pl->jangka_waktu,
                    default => 0,
                };
                $monthly = $lists->first(fn ($pl) => $months($pl) === 1);
                if ($monthly) {
                    return ['price' => (float) $monthly->price, 'source' => null];
                }
                $package = $lists->filter(fn ($pl) => $months($pl) > 1)->sortBy(fn ($pl) => $months($pl))->first();
                if ($package) {
                    return ['price' => (float) $package->price / $months($package), 'source' => 'dari paket ' . $package->jangka_waktu . ' ' . $package->jangka_sewa];
                }
                $short = $lists->first(fn ($pl) => in_array(strtolower(trim((string) $pl->jangka_sewa)), ['minggu', 'hari'], true) && (int) $pl->jangka_waktu > 0);
                if ($short) {
                    $days = (int) $short->jangka_waktu * (strtolower(trim((string) $short->jangka_sewa)) === 'minggu' ? 7 : 1);

                    return ['price' => round((float) $short->price / $days * 30), 'source' => 'dari paket ' . $short->jangka_waktu . ' ' . $short->jangka_sewa . ' × 30 hari'];
                }

                return null;
            });

        // ---- months in the period: whole months count 1, part months by their days
        $monthCount = 0.0;
        for ($m = $start->copy()->startOfMonth(); $m->lte($end); $m->addMonthNoOverflow()) {
            $from = $m->copy()->max($start);
            $to = $m->copy()->endOfMonth()->startOfDay()->min($end);
            $monthCount += ((int) $from->diffInDays($to) + 1) / $m->daysInMonth;
        }

        // ---- occupancy: room-nights per category from the period start up to today (or the period end)
        $from = self::dayNo($start->format('Y-m-d'));
        $to = min(self::dayNo($end->format('Y-m-d')), self::dayNo(Carbon::today()->format('Y-m-d')));
        $occDays = max($to - $from + 1, 0);
        $roomCategory = $rooms->pluck('room_category', 'id');

        $rentals = DB::table('bcl_tr_renter as t')
            ->leftJoin('bcl_rooms as r', 'r.id', '=', 't.room_id')   // deleted rooms too: their revenue stays in the category
            ->whereNull('t.cancelled_at')
            ->whereDate('t.tgl_mulai', '<=', $end->format('Y-m-d'))
            ->where(fn ($q) => $q->whereNull('t.tgl_selesai')->orWhereDate('t.tgl_selesai', '>', $start->format('Y-m-d'))
                ->orWhereColumn('t.tgl_selesai', '<=', 't.tgl_mulai'))
            ->get(['t.room_id', 't.tgl_mulai', 't.tgl_selesai', 't.harga', 'r.room_category']);

        $seen = [];
        $nights = [];
        $earned = [];
        $periodEnd = self::dayNo($end->format('Y-m-d'));
        foreach ($rentals as $r) {
            if (!$r->tgl_mulai) {
                continue;
            }
            $first = self::dayNo($r->tgl_mulai);
            $count = $r->tgl_selesai ? max(self::dayNo($r->tgl_selesai) - $first, 1) : 1;
            $last = $first + $count - 1;

            // Realisasi: the rental's nights inside the period (a rental without nights on its start day)
            $inside = max(0, min($last, $periodEnd) - max($first, $from) + 1);
            if ($inside > 0 && (float) $r->harga != 0.0) {
                $earned[$r->room_category] = ($earned[$r->room_category] ?? 0) + (float) $r->harga / $count * $inside;
            }

            // Occupancy: current rooms only, a room counted once a day
            $cat = $roomCategory[$r->room_id] ?? null;
            if ($cat === null || !$r->tgl_selesai) {
                continue;
            }
            for ($d = max($first, $from), $stop = min(self::dayNo($r->tgl_selesai) - 1, $to); $d <= $stop; $d++) {
                if (!isset($seen[$r->room_id][$d])) {
                    $seen[$r->room_id][$d] = true;
                    $nights[$cat] = ($nights[$cat] ?? 0) + 1;
                }
            }
        }

        $rows = $rooms->groupBy('room_category')->map(function ($catRooms, $id) use ($names, $prices, $monthCount, $occDays, $nights, $earned) {
            $count = $catRooms->count();
            $price = $prices[$id] ?? null;
            $potential = $price ? $count * $price['price'] * $monthCount : null;
            $real = (float) ($earned[$id] ?? 0);
            $capacity = $count * $occDays;

            return [
                'label' => $names[$id] ?? 'Tanpa kategori',
                'rooms' => $count,
                'price' => $price['price'] ?? null,
                'priceSource' => $price['source'] ?? null,
                'nights' => (int) ($nights[$id] ?? 0),
                'capacity' => $capacity,
                'occupancy' => $capacity > 0 ? round(($nights[$id] ?? 0) / $capacity * 100, 1) : null,
                'potential' => $potential,
                'realized' => $real,
                'achieved' => $potential ? round($real / $potential * 100, 1) : null,
            ];
        })->sortByDesc('rooms')->values();

        $potential = (float) $rows->sum(fn ($r) => $r['potential'] ?? 0);
        $realized = (float) $rows->sum('realized');
        $nightsTotal = $rows->sum('nights');
        $capacityTotal = $rows->sum('capacity');

        return [
            'rows' => $rows->all(),
            'months' => round($monthCount, 2),
            'occDays' => $occDays,
            'total' => [
                'rooms' => $rows->sum('rooms'),
                'occupancy' => $capacityTotal > 0 ? round($nightsTotal / $capacityTotal * 100, 1) : null,
                'potential' => $potential,
                'realized' => $realized,
                'achieved' => $potential > 0 ? round($realized / $potential * 100, 1) : null,
            ],
        ];
    }

    /** Districts/regencies whose single-word name is also an everyday address word: never read as a place. */
    private const PLACE_STOPWORDS = ['KOTA', 'BARAT', 'TIMUR', 'UTARA', 'SELATAN', 'TENGAH', 'BARU', 'LAMA', 'JAYA', 'INDAH',
        'DALAM', 'KULON', 'WETAN', 'LOR', 'KIDUL', 'PASAR', 'KAMPUNG', 'DESA', 'PERUM', 'BLOK', 'GANG', 'JALAN', 'RAYA'];

    /** Solo Raya regencies (bare names as in self::placeLookup()). */
    private const SOLO_RAYA = ['SURAKARTA', 'SUKOHARJO', 'KARANGANYAR', 'BOYOLALI', 'KLATEN', 'SRAGEN', 'WONOGIRI'];

    /**
     * Penghuni: who stayed at least one night in the period (rental not cancelled, [tgl_mulai, tgl_selesai)
     * overlapping it), split into baru (first rental ever starts in the period) and lama; who left (last rental
     * ends in the period, up to today, not still staying past it); and their profile: age (from birthday, 15–80
     * counted), length of stay since the first rental, asal daerah (read from the address) and vehicles.
     */
    private function residents(Carbon $start, Carbon $end, Carbon $prevStart, Carbon $prevEnd, $activeIds, $overdueIds): array
    {
        $today = Carbon::today();
        $rentals = DB::table('bcl_tr_renter')->whereNull('cancelled_at')->whereNotNull('id_renter')
            ->get(['id_renter', 'tgl_mulai', 'tgl_selesai']);
        $first = $rentals->groupBy('id_renter')->map(fn ($rows) => $rows->min('tgl_mulai'));
        $last = $rentals->groupBy('id_renter')->map(fn ($rows) => $rows->max('tgl_selesai'));

        $stayed = fn (Carbon $from, Carbon $to) => $rentals
            ->filter(fn ($r) => $r->tgl_mulai <= $to->format('Y-m-d') && $r->tgl_selesai > $from->format('Y-m-d'))
            ->pluck('id_renter')->unique()->values();
        $newIn = fn ($ids, Carbon $from) => $ids->filter(fn ($id) => ($first[$id] ?? '') >= $from->format('Y-m-d'));

        $ids = $stayed($start, $end);
        $new = $newIn($ids, $start);
        $prevNew = $newIn($stayed($prevStart, $prevEnd), $prevStart);
        $leftTo = $end->copy()->min($today)->format('Y-m-d');
        $left = $last->filter(fn ($date, $id) => $date >= $start->format('Y-m-d') && $date <= $leftTo
            && !$activeIds->contains($id) && !$overdueIds->contains($id))->count();

        $people = DB::table('bcl_renter')->whereIn('id', $ids->all())->get(['id', 'alamat', 'birthday', 'kendaraan']);
        $asOf = $end->copy()->min($today);

        // ---- age
        $ages = $people->map(fn ($p) => $p->birthday ? (int) floor(Carbon::parse($p->birthday)->diffInYears($asOf)) : null)
            ->filter(fn ($age) => $age !== null && $age >= 15 && $age <= 80)->values();
        $ageGroups = ['< 20 th' => [0, 19], '20–24 th' => [20, 24], '25–29 th' => [25, 29], '30–39 th' => [30, 39], '40+ th' => [40, 200]];
        $ageRows = collect($ageGroups)->map(fn ($range, $label) => ['label' => $label, 'n' => $ages->filter(fn ($a) => $a >= $range[0] && $a <= $range[1])->count()])->values()->all();
        $ageRows[] = ['label' => 'Tgl lahir kosong / tidak wajar', 'n' => $people->count() - $ages->count(), 'color' => 'var(--dw-other)'];

        // ---- length of stay since the first rental
        $months = $ids->map(fn ($id) => isset($first[$id]) ? (int) floor(Carbon::parse($first[$id])->diffInMonths($asOf)) : 0);
        $stayGroups = ['< 1 bulan' => [0, 0], '1–3 bulan' => [1, 2], '3–6 bulan' => [3, 5], '6–12 bulan' => [6, 11], '> 1 tahun' => [12, 10000]];
        $stayRows = collect($stayGroups)->map(fn ($range, $label) => ['label' => $label, 'n' => $months->filter(fn ($m) => $m >= $range[0] && $m <= $range[1])->count()])->values()->all();

        // ---- asal daerah per area (Solo Raya apart from the rest of Jawa Tengah; Jabodetabek-ish provinces as
        // they are): top 5 areas, the rest together, unreadable addresses apart; each with its top 3 cities
        $title = fn ($name) => preg_replace(['/^Dki /', '/^Di /'], ['DKI ', 'DI '], ucwords(strtolower($name)));
        $places = $people->map(fn ($p) => $this->placeOf((string) $p->alamat));
        $read = $places->filter()->map(fn ($p) => $p + ['area' => in_array($p['regency'], self::SOLO_RAYA, true)
            ? 'Solo Raya'
            : ($p['province'] === 'JAWA TENGAH' ? 'Jawa Tengah (luar Solo Raya)' : ($p['province'] === 'DI YOGYAKARTA' ? 'DI Yogyakarta' : $title($p['province'] ?: 'Lainnya')))]);
        $cities = fn ($rows) => $rows->countBy('regency')->sortDesc()->take(3)
            ->map(fn ($n, $c) => $title($c) . ($c === 'SURAKARTA' ? ' (Solo)' : '') . ' ' . $n)->implode(', ');
        $byArea = $read->groupBy('area')->sortByDesc(fn ($rows) => $rows->count());
        $placeRows = $byArea->take(5)->map(fn ($rows, $area) => ['label' => $area, 'n' => $rows->count(), 'sub' => $cities($rows)])->values()->all();
        if ($byArea->count() > 5) {
            $rest = $byArea->slice(5);
            $placeRows[] = ['label' => 'Daerah lain', 'n' => $rest->sum(fn ($rows) => $rows->count()), 'sub' => $rest->keys()->take(4)->implode(', ') . ($rest->count() > 4 ? ', +' . ($rest->count() - 4) . ' lainnya' : ''), 'color' => 'var(--dw-series-6)'];
        }
        $placeRows[] = ['label' => 'Alamat tidak terbaca', 'n' => $places->count() - $read->count(), 'color' => 'var(--dw-other)'];
        $soloRaya = $byArea->get('Solo Raya', collect())->count();

        $vehicle = $people->filter(fn ($p) => !in_array(strtolower(trim((string) $p->kendaraan)), ['', '-', 'tidak', 'tidak ada', 'tdk ada', 'none', '0'], true))->count();

        $toPie = fn (array $rows) => self::pie(array_map(fn ($r) => array_filter([
            'label' => $r['label'], 'amount' => $r['n'], 'value' => Fmt::num($r['n']) . ' orang', 'sub' => $r['sub'] ?? null, 'color' => $r['color'] ?? null,
        ], fn ($v) => $v !== null), $rows), 'number');

        return [
            'total' => $ids->count(),
            'active' => $activeIds->count(),
            'overdue' => $overdueIds->count(),
            'new' => $new->count(),
            'old' => $ids->count() - $new->count(),
            'newTrend' => Fmt::trend($new->count(), $prevNew->count()),
            'left' => $left,
            'avgAge' => $ages->isEmpty() ? null : round($ages->avg(), 1),
            'minAge' => $ages->min(),
            'maxAge' => $ages->max(),
            'agesKnown' => $ages->count(),
            'avgStay' => $months->isEmpty() ? null : round($months->avg(), 1),
            'vehicle' => $vehicle,
            'soloRaya' => $soloRaya,
            'placesRead' => $read->count(),
            'agePie' => $toPie($ageRows),
            'stayPie' => $toPie($stayRows),
            'placePie' => $toPie($placeRows),
        ];
    }

    /**
     * ['regency' => bare name e.g. "SURAKARTA", 'province' => name] read from a free-text address: the kabupaten/kota or kecamatan
     * name that ends last in the text wins (addresses end with the place), a regency over a kecamatan on a tie.
     * An ambiguous kecamatan name goes to Jawa Tengah / DIY when one of them has it, else it is not read.
     */
    private function placeOf(string $address): ?array
    {
        [$regencies, $districts] = self::placeLookup();
        $words = preg_split('/\s+/', trim(preg_replace('/[^A-Z0-9]+/', ' ', strtoupper($address))), -1, PREG_SPLIT_NO_EMPTY);
        $best = null;   // [end, isRegency, length, regency]
        foreach ($words as $i => $_) {
            for ($n = 4; $n >= 1; $n--) {
                if ($i + $n > count($words)) {
                    continue;
                }
                $gram = implode(' ', array_slice($words, $i, $n));
                if ($n === 1 && (strlen($gram) < 4 || in_array($gram, self::PLACE_STOPWORDS, true))) {
                    continue;
                }
                $hit = isset($regencies[$gram]) ? [$i + $n, 1, $n, $gram] : (isset($districts[$gram]) && $districts[$gram] !== '' ? [$i + $n, 0, $n, $districts[$gram]] : null);
                if ($hit && ($best === null || $hit <=> $best) > 0) {
                    $best = $hit;
                }
            }
        }

        if ($best === null) {
            return null;
        }
        $alias = ['SOLO' => 'SURAKARTA', 'JOGJA' => 'YOGYAKARTA', 'JOGJAKARTA' => 'YOGYAKARTA', 'YOGYA' => 'YOGYAKARTA'];
        $regency = $alias[$best[3]] ?? $best[3];

        return ['regency' => $regency, 'province' => $regencies[$regency] ?? ''];
    }

    /**
     * [regency bare name => province name, kecamatan name => regency bare name ('' when ambiguous)], from the area_*
     * tables, cached for a day. Bare name = without "KABUPATEN " / "KOTA " (Kab. and Kota Magelang are one).
     */
    private static function placeLookup(): array
    {
        static $lookup = null;

        return $lookup ??= Cache::remember('dashboard.bcl.place_lookup.v2', 86400, function () {
            $bare = fn ($name) => trim(preg_replace('/[^A-Z0-9]+/', ' ', preg_replace('/^(KABUPATEN|KOTA)\s+/', '', strtoupper($name))));
            $regencyRows = DB::table('area_regencies')->get(['id', 'name', 'province_id']);
            $regencyName = $regencyRows->mapWithKeys(fn ($r) => [$r->id => $bare($r->name)]);
            $province = $regencyRows->pluck('province_id', 'id');
            $provinces = DB::table('area_provinces')->pluck('name', 'id');
            // bare regency name => province name (Kab. and Kota of one name share a province but for a few
            // like Banjar: the first one wins)
            $regencies = [];
            foreach ($regencyRows as $r) {
                $regencies[$regencyName[$r->id]] ??= (string) ($provinces[$r->province_id] ?? '');
            }
            $regencies['SOLO'] = 'JAWA TENGAH';   // read as Surakarta below
            $regencies['JOGJA'] = $regencies['YOGYA'] = $regencies['JOGJAKARTA'] = 'DI YOGYAKARTA';

            $districts = [];
            foreach (DB::table('area_districts')->get(['name', 'regency_id'])->groupBy(fn ($d) => $bare($d->name)) as $name => $rows) {
                $targets = $rows->pluck('regency_id')->unique();
                if ($targets->count() > 1) {
                    // Prefer Jawa Tengah (33) / DIY (34) when exactly one of the candidates is there
                    $local = $targets->filter(fn ($id) => in_array((int) ($province[$id] ?? 0), [33, 34], true));
                    $targets = $local->count() === 1 ? $local : collect();
                }
                $districts[$name] = $targets->count() === 1 ? $regencyName[$targets->first()] : '';
            }

            return [$regencies, $districts];
        });
    }

    /**
     * Pie (x-dash.pie) of rows ['label', 'amount', 'sub', optional 'value' text, optional 'color']: slices with
     * colors (series tokens unless given) and the chart config; $format 'rupiah' or 'number' for the tooltip.
     */
    private static function pie(array $rows, string $format = 'rupiah'): array
    {
        $total = array_sum(array_column($rows, 'amount'));
        $slices = array_map(fn ($row, $i) => $row + [
            'pct' => Fmt::share($row['amount'], $total),
            'color' => $row['color'] ?? 'var(--dw-series-' . min($i + 1, 6) . ')',
        ], $rows, array_keys($rows));
        $shown = array_values(array_filter($slices, fn ($s) => $s['amount'] > 0));

        return [
            'slices' => $slices,
            'chart' => [
                'type' => 'pie',
                'format' => $format,
                'height' => 180,
                'labels' => array_column($shown, 'label'),
                'values' => array_map(fn ($s) => round($s['amount']), $shown),
                'colors' => array_map(fn ($s) => preg_replace('/^var\((--[\w-]+)\)$/', '$1', $s['color']), $shown),
                'hasData' => $shown !== [],
            ],
        ];
    }
}
