<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\HariPenting;
use App\Support\Marketing\MarketingAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Hari Penting: calendar of national / health days and internal events for the marketing team.
 * Everyone in the marketing route group may look; only Marketing & Admin may change it.
 */
class HariPentingController extends Controller
{
    /** Fixed-date days that repeat every year (moving holidays like Idul Fitri / Imlek are typed per year). */
    public const PRESET = [
        ['01-01', 'Tahun Baru Masehi', 'Libur Nasional'],
        ['01-25', 'Hari Gizi Nasional', 'Hari Kesehatan'],
        ['02-04', 'Hari Kanker Sedunia', 'Hari Kesehatan'],
        ['02-14', 'Hari Valentine', 'Momen Promo'],
        ['03-04', 'Hari Obesitas Sedunia', 'Hari Kesehatan'],
        ['03-08', 'Hari Perempuan Internasional', 'Momen Promo'],
        ['03-20', 'Hari Kesehatan Mulut Sedunia', 'Hari Kesehatan'],
        ['04-07', 'Hari Kesehatan Sedunia', 'Hari Kesehatan'],
        ['04-21', 'Hari Kartini', 'Hari Nasional'],
        ['05-01', 'Hari Buruh', 'Libur Nasional'],
        ['05-02', 'Hari Pendidikan Nasional', 'Hari Nasional'],
        ['05-20', 'Hari Kebangkitan Nasional', 'Hari Nasional'],
        ['05-31', 'Hari Tanpa Tembakau Sedunia', 'Hari Kesehatan'],
        ['06-01', 'Hari Lahir Pancasila', 'Libur Nasional'],
        ['06-29', 'Hari Keluarga Nasional', 'Hari Nasional'],
        ['07-23', 'Hari Anak Nasional', 'Hari Nasional'],
        ['08-17', 'HUT Kemerdekaan RI', 'Libur Nasional'],
        ['09-12', 'Hari Kesehatan Gigi Nasional', 'Hari Kesehatan'],
        ['10-01', 'Hari Kesaktian Pancasila', 'Hari Nasional'],
        ['10-10', 'Hari Kesehatan Jiwa Sedunia', 'Hari Kesehatan'],
        ['10-28', 'Hari Sumpah Pemuda', 'Hari Nasional'],
        ['11-10', 'Hari Pahlawan', 'Hari Nasional'],
        ['11-12', 'Hari Kesehatan Nasional', 'Hari Kesehatan'],
        ['11-14', 'Hari Diabetes Sedunia', 'Hari Kesehatan'],
        ['12-01', 'Hari AIDS Sedunia', 'Hari Kesehatan'],
        ['12-22', 'Hari Ibu', 'Momen Promo'],
        ['12-25', 'Hari Raya Natal', 'Libur Nasional'],
    ];

    protected function canManage(): bool
    {
        return MarketingAccess::isMarketing(Auth::user());
    }

    protected function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403, 'Hanya tim Marketing yang dapat mengubah hari penting.');
    }

    protected static function brandValues(): array
    {
        return array_column(ContentPlanController::brandOptions(), 'value');
    }

    public function index()
    {
        return view('marketing.hari_penting.index', [
            'canManage' => $this->canManage(),
            'kategori' => HariPenting::KATEGORI,
            'brands' => ContentPlanController::brandOptions(),
        ]);
    }

    /** One occurrence as the page / content plan board shows it. */
    public static function present(array $o, ?Carbon $today = null): array
    {
        $row = $o['model'];
        $today = $today ?: Carbon::today();
        $same = $o['start']->equalTo($o['end']);

        return [
            'id' => $row->id,
            'title' => $row->title,
            'kategori' => $row->kategori,
            'brand' => $row->brand,
            'color' => $row->warna,
            'start' => $o['start']->toDateString(),
            'end' => $o['end']->toDateString(),
            'range' => $same ? $o['start']->translatedFormat('d M Y') : $o['start']->translatedFormat('d M') . ' – ' . $o['end']->translatedFormat('d M Y'),
            'days_left' => $today->lte($o['end']) ? max(0, (int) $today->diffInDays($o['start'], false)) : null,
            'description' => $row->description,
            'berulang_tahunan' => (bool) $row->berulang_tahunan,
            'ingatkan_hari' => (int) $row->ingatkan_hari,
            // the stored first date (edit form), not this year's occurrence
            'start_date' => $row->start_date->toDateString(),
            'end_date' => optional($row->end_date)->toDateString(),
            'created_by' => optional($row->creator)->name,
        ];
    }

    protected function range(Request $request, int $defaultDays): array
    {
        try {
            $from = $request->filled('start') ? Carbon::parse($request->start) : Carbon::today();
            $to = $request->filled('end') ? Carbon::parse($request->end) : $from->copy()->addDays($defaultDays);
        } catch (\Throwable $e) {
            $from = Carbon::today();
            $to = $from->copy()->addDays($defaultDays);
        }
        // never more than ~2 years in one request
        if ($from->diffInDays($to) > 800) {
            $to = $from->copy()->addDays(800);
        }

        return [$from, $to];
    }

    /** FullCalendar feed (start / end are sent by the calendar; end is exclusive). */
    public function events(Request $request)
    {
        [$from, $to] = $this->range($request, 42);
        $to = $to->copy()->subDay();
        $kategori = array_filter((array) $request->input('kategori', []));

        $events = HariPenting::occurrencesBetween($from, $to, $request->input('brand') ?: null)
            ->filter(fn ($o) => !$kategori || in_array($o['model']->kategori ?: 'Lainnya', $kategori, true))
            ->map(function ($o) {
                $p = self::present($o);

                return [
                    'id' => $p['id'] . '-' . $p['start'],
                    'title' => $p['title'],
                    'start' => $p['start'],
                    'end' => $o['end']->copy()->addDay()->toDateString(), // FullCalendar exclusive end
                    'allDay' => true,
                    'color' => $p['color'],
                    'extendedProps' => $p,
                ];
            })->values();

        return response()->json($events);
    }

    /** "Akan datang" list next to the calendar. */
    public function upcoming(Request $request)
    {
        $days = min(max((int) $request->input('days', 60), 7), 366);
        $today = Carbon::today();

        $rows = HariPenting::occurrencesBetween($today, $today->copy()->addDays($days))
            ->map(fn ($o) => self::present($o, $today))->values();

        return response()->json(['data' => $rows]);
    }

    protected function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'kategori' => ['required', 'string', Rule::in(array_keys(HariPenting::KATEGORI))],
            'brand' => ['nullable', 'string', Rule::in(self::brandValues())],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'berulang_tahunan' => 'nullable|boolean',
            'ingatkan_hari' => 'nullable|integer|min:0|max:90',
            'description' => 'nullable|string|max:5000',
        ];
    }

    protected function payload(Request $request): array
    {
        $data = $request->validate($this->rules(), [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'kategori.required' => 'Pilih kategori.',
        ]);
        // the colour follows the kategori (no custom colours)
        $data['color'] = null;
        $data['berulang_tahunan'] = $request->boolean('berulang_tahunan');
        $data['ingatkan_hari'] = (int) ($data['ingatkan_hari'] ?? 7);
        if (!empty($data['end_date']) && $data['end_date'] === $data['start_date']) {
            $data['end_date'] = null;
        }
        // a yearly event must fit inside one year (otherwise the occurrences overlap)
        if ($data['berulang_tahunan'] && !empty($data['end_date'])
            && Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) > 300) {
            abort(response()->json(['message' => 'Event berulang tahunan maksimal 300 hari.', 'errors' => ['end_date' => ['Event berulang tahunan maksimal 300 hari.']]], 422));
        }

        return $data;
    }

    public function store(Request $request)
    {
        $this->authorizeManage();
        $data = $this->payload($request);
        $data['created_by'] = Auth::id();
        $hari = HariPenting::create($data);

        return response()->json(['success' => true, 'data' => $hari]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeManage();
        $hari = HariPenting::findOrFail($id);
        $data = $this->payload($request);
        $data['updated_by'] = Auth::id();
        $hari->update($data);

        return response()->json(['success' => true, 'data' => $hari]);
    }

    public function destroy($id)
    {
        $this->authorizeManage();
        HariPenting::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    /** Preset list, each marked when a yearly event with the same name already exists. */
    public function preset()
    {
        $this->authorizeManage();
        $existing = HariPenting::pluck('title')->map(fn ($t) => mb_strtolower(trim($t)))->all();

        return response()->json(['data' => array_map(fn ($p) => [
            'key' => $p[0] . '|' . $p[1],
            'tanggal' => Carbon::createFromFormat('Y-m-d', '2024-' . $p[0])->translatedFormat('d F'),
            'title' => $p[1],
            'kategori' => $p[2],
            'exists' => in_array(mb_strtolower($p[1]), $existing, true),
        ], self::PRESET)]);
    }

    public function storePreset(Request $request)
    {
        $this->authorizeManage();
        $keys = (array) $request->input('keys', []);
        $existing = HariPenting::pluck('title')->map(fn ($t) => mb_strtolower(trim($t)))->all();
        $year = Carbon::today()->year;
        $added = 0;
        foreach (self::PRESET as $p) {
            if (!in_array($p[0] . '|' . $p[1], $keys, true) || in_array(mb_strtolower($p[1]), $existing, true)) {
                continue;
            }
            // starts this year so past years stay clean; 29 Feb never appears in the list
            HariPenting::create([
                'title' => $p[1],
                'kategori' => $p[2],
                'start_date' => $year . '-' . $p[0],
                'berulang_tahunan' => true,
                'ingatkan_hari' => 14,
                'all_day' => true,
                'created_by' => Auth::id(),
            ]);
            $added++;
        }

        return response()->json(['success' => true, 'added' => $added]);
    }
}
