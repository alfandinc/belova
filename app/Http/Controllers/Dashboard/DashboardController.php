<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\Dashboard\Clinics;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Dashboard\QuickLinks;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * The page itself only lists the user's widgets (config/dashboard_widgets.php, per role permission);
     * each widget's data is fetched afterwards from widget(), so a heavy widget never holds up the page
     * (or the redirect right after login).
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        return view('dashboard.index', [
            'dashboardWidgets' => DashboardWidgets::forUser($user),
            'employeePosition' => $user?->employee?->primaryPosition(),
            'quickLinks' => QuickLinks::forUser($user),
            'dashboardFilter' => $this->filter($request),
            // Unread "jadwal diubah" notifications, shown on the header's "Jadwal Saya" button
            'jadwalUnread' => $user->unreadNotifications()
                ->where('type', \App\Notifications\JadwalBerubahNotification::class)
                ->count(),
        ]);
    }

    /** One widget's rendered HTML for the current period and widget options (AJAX). */
    public function widget(Request $request, string $key)
    {
        $user = Auth::user();
        $widget = DashboardWidgets::forUser($user)->firstWhere('key', $key);
        abort_unless($widget, 404);

        $dashboardFilter = $this->filter($request);
        DashboardWidgets::load(collect([$widget]), $user, $dashboardFilter);

        return response()->json([
            'html' => view('dashboard.partials.widget', compact('widget', 'dashboardFilter'))->render(),
        ]);
    }

    /** Widgets that may open the "Lihat semua" list and the item detail */
    private const ITEM_WIDGETS = ['sumber_omset', 'tindakan_terlaris', 'obat_terlaris', 'lab_terlaris'];

    /**
     * Every sold item of one category (tindakan / obat / lab) in the period ("Lihat semua" of the best-seller
     * widgets and Sumber Omset), grouped by jenis (Revenue::JENIS: tindakan medis / vaksin / slimming,
     * obat / produk / lainnya): of one clinic when klinik_id is given, otherwise all clinics with a column
     * per clinic. A row opens the item detail (itemDetail).
     */
    public function omsetItems(Request $request)
    {
        abort_unless(DashboardWidgets::forUser(Auth::user())->whereIn('key', self::ITEM_WIDGETS)->isNotEmpty(), 403);

        $category = in_array($request->input('category'), Revenue::ITEM_CATEGORIES, true) ? $request->input('category') : 'tindakan';
        $klinik = Clinics::all()->get((int) $request->input('klinik_id'));
        $filter = $this->filter($request);

        return response()->json(\App\Support\Dashboard\DashboardCache::remember('omset-items',
            [$category, $klinik?->id, $filter['start_date'], $filter['end_date']], $filter['period_end'],
            fn () => $this->omsetItemsPayload($category, $klinik, $filter)));
    }

    private function omsetItemsPayload(string $category, ?object $klinik, array $filter): array
    {
        $items = Revenue::items($filter['period_start']->copy()->startOfDay(), $filter['period_end']->copy()->endOfDay(), $category, null);

        if ($klinik) {
            $key = (string) $klinik->id;
            $items = $items->filter(fn ($item) => ($item->byKlinik[$key] ?? 0) > 0)
                ->map(fn ($item) => (object) [
                    'name' => $item->name,
                    'jenis' => $item->jenis,
                    'total' => (float) $item->byKlinik[$key],
                    'qty' => (float) ($item->qtyByKlinik[$key] ?? 0),
                ])
                ->sortByDesc('total')
                ->values();
        }

        // One table per jenis (only those with sales); a category without jenis is one table
        $jenis = Revenue::JENIS[$category] ?? null;
        $groups = $jenis
            ? collect($jenis)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'items' => $items->where('jenis', $key)->values()])
                ->filter(fn ($g) => $g['items']->isNotEmpty())->values()
            : collect([['key' => null, 'label' => null, 'items' => $items]]);

        return [
            'html' => view('dashboard.partials.omset_items', [
                'groups' => $groups,
                'items' => $items,
                'category' => $category,
                'klinik' => $klinik,
                'clinics' => $klinik ? collect() : Clinics::all(),
                'total' => (float) $items->sum('total'),
                'periodLabel' => $filter['period_start']->translatedFormat('d M Y') . ' – ' . $filter['period_end']->translatedFormat('d M Y'),
                'detailUrl' => route('dashboard.item-detail', ['start_date' => $filter['start_date'], 'end_date' => $filter['end_date']]),
                // "Per bulan" / "Per wilayah" / "Per usia" views of the same list
                'analysis' => \App\Support\Dashboard\ItemAnalysis::build($category, $klinik, $filter['period_start'], $filter['period_end']),
            ])->render(),
        ];
    }

    /**
     * One item of a best-seller table (Tindakan / Obat & Produk / Lab Terlaris): totals, sales per month and
     * buyers per wilayah, for the modal. Only for users who see one of those widgets.
     */
    public function itemDetail(Request $request)
    {
        abort_unless(DashboardWidgets::forUser(Auth::user())->whereIn('key', self::ITEM_WIDGETS)->isNotEmpty(), 403);

        $category = array_key_exists($request->input('category'), Revenue::CATEGORIES) ? $request->input('category') : abort(404);
        $name = trim((string) $request->input('name'));
        abort_if($name === '', 404);
        $klinik = Clinics::all()->get((int) $request->input('klinik_id'));
        $filter = $this->filter($request);

        return response()->json(\App\Support\Dashboard\DashboardCache::remember('item-detail',
            [$category, $name, $klinik?->id, $filter['start_date'], $filter['end_date']], $filter['period_end'],
            function () use ($category, $name, $klinik, $filter) {
                $detail = \App\Support\Dashboard\ItemDetail::build($category, $name, $klinik, $filter['period_start'], $filter['period_end']);

                return [
                    'title' => $name,
                    'html' => view('dashboard.partials.item_detail', compact('detail'))->render(),
                ];
            }));
    }

    /**
     * One doctor of Kinerja Dokter: totals, kunjungan and omset per month, omset per layanan, items given most,
     * and the patients' age / gender / wilayah, for the modal. Only for users who see the widget.
     */
    public function dokterDetail(Request $request)
    {
        abort_unless(DashboardWidgets::forUser(Auth::user())->firstWhere('key', 'kinerja_dokter'), 403);

        $dokterId = (int) $request->input('dokter_id');
        abort_unless($dokterId > 0 && \Illuminate\Support\Facades\DB::table('erm_dokters')->where('id', $dokterId)->exists(), 404);
        $filter = $this->filter($request);

        return response()->json(\App\Support\Dashboard\DashboardCache::remember('dokter-detail',
            [$dokterId, $filter['start_date'], $filter['end_date']], $filter['period_end'],
            function () use ($dokterId, $filter) {
                $detail = \App\Support\Dashboard\DokterDetail::build($dokterId, $filter['period_start'], $filter['period_end']);

                return [
                    'title' => $detail['dokter']->nama ?? 'Dokter',
                    'html' => view('dashboard.partials.dokter_detail', compact('detail'))->render(),
                ];
            }));
    }

    /**
     * Head to head of 2–3 doctors (Kinerja Dokter): the same numbers as dokterDetail, side by side, with a
     * doctor picker per column. ids[] = doctor ids in column order.
     */
    public function dokterCompare(Request $request)
    {
        abort_unless(DashboardWidgets::forUser(Auth::user())->firstWhere('key', 'kinerja_dokter'), 403);

        $ids = collect((array) $request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->take(3)->values();
        $known = \Illuminate\Support\Facades\DB::table('erm_dokters')->whereIn('id', $ids->all())->pluck('id')->map(fn ($id) => (int) $id);
        $ids = $ids->filter(fn ($id) => $known->contains($id))->values();
        abort_if($ids->count() < 2, 422, 'Pilih minimal 2 dokter.');
        $filter = $this->filter($request);

        $details = $ids->map(fn ($id) => \App\Support\Dashboard\DokterDetail::build($id, $filter['period_start'], $filter['period_end']))->all();

        // Picker: every active doctor (plus the chosen ones), grouped by clinic
        $options = \App\Support\Dashboard\Dokters::info(
            \Illuminate\Support\Facades\DB::table('erm_dokters')
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('erm_dokters', 'is_active'), fn ($q) => $q->where('is_active', 1))
                ->pluck('id')->merge($ids)
        )->sortBy('nama')->groupBy(fn ($d) => Clinics::find($d->klinik_id)->nama);

        return response()->json([
            'title' => 'Head to head dokter',
            'html' => view('dashboard.partials.dokter_compare', [
                'details' => $details,
                'ids' => $ids->all(),
                'options' => $options,
                'periodLabel' => $filter['period_start']->translatedFormat('d M Y') . ' – ' . $filter['period_end']->translatedFormat('d M Y'),
            ])->render(),
        ]);
    }

    private function filter(Request $request): array
    {
        $now = Carbon::now();
        $start = $this->parseStartDate($request->input('start_date'), $now);
        $end = $this->parseEndDate($request->input('end_date'), $start, $now);

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [
            'year' => (int) $end->year,
            'month' => (int) $start->month,
            'period_start' => $start,
            'period_end' => $end,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'label' => $start->format('Y-m-d') . ' - ' . $end->format('Y-m-d'),
        ];
    }

    private function parseStartDate(?string $value, Carbon $now): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $now->copy()->startOfMonth();
        } catch (\Throwable $e) {
            return $now->copy()->startOfMonth();
        }
    }

    private function parseEndDate(?string $value, Carbon $startDate, Carbon $now): Carbon
    {
        try {
            if (! $value) {
                return $now->copy();
            }

            $parsed = Carbon::parse($value)->endOfDay();

            if ($parsed->isSameMonth($now) && $parsed->year === $now->year && $parsed->greaterThan($now)) {
                return $now->copy();
            }

            return $parsed;
        } catch (\Throwable $e) {
            return $startDate->copy()->endOfMonth();
        }
    }
}
