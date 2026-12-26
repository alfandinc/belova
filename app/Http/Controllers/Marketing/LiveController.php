<?php

namespace App\Http\Controllers\Marketing;

use App\Exports\Marketing\LiveExport;
use App\Http\Controllers\Controller;
use App\Models\Marketing\LiveResult;
use App\Models\Marketing\LiveSession;
use App\Support\Marketing\CampaignUsage;
use App\Support\Marketing\LiveMetrics;
use App\Support\Marketing\MarketingAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Report of live broadcasts on TikTok / Shopee / Instagram. The figures are typed in from the platform's own report
 * (LiveMetrics); GMV is that report's figure, cancelled orders included, and never part of the clinic's omset.
 */
class LiveController extends Controller
{
    /** Earlier lives of the same unit and platform that a live is compared with. */
    private const PEMBANDING = 10;

    /** Months that the analytics can show. */
    private const RENTANG = [3, 6, 12];

    private const DISK = 'local';

    private function canManage(): bool
    {
        return MarketingAccess::isMarketing(Auth::user());
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403, 'Hanya tim Marketing yang dapat mencatat live.');
    }

    public function index()
    {
        return view('marketing.live.index', [
            'ready' => LiveSession::ready(),
            'canManage' => $this->canManage(),
            'brands' => ContentPlanController::brandOptions(),
            'campaigns' => $this->canManage() ? ContentPlanController::programOptions() : [],
            'hosts' => LiveSession::ready() ? LiveSession::orderBy('host')->distinct()->pluck('host') : collect(),
            'kolom' => LiveMetrics::KOLOM,
            'platforms' => collect(LiveMetrics::PLATFORM)->map(fn ($wajib, $p) => [
                'wajib' => $wajib, 'isian' => LiveMetrics::isian($p), 'kolom' => LiveMetrics::kolom($p),
            ]),
        ]);
    }

    // ── report ────────────────────────────────────────────────────────────

    /** @return array{unit: ?string, platform: ?string, host: ?string} */
    private function filters(Request $request): array
    {
        return ['unit' => $request->input('unit') ?: null, 'platform' => $request->input('platform') ?: null, 'host' => $request->input('host') ?: null];
    }

    private function bulan(Request $request): Carbon
    {
        $b = (string) $request->input('bulan');

        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $b) ? Carbon::createFromFormat('!Y-m', $b) : Carbon::today()->startOfMonth();
    }

    /** One row per platform of every live in the period, newest first. */
    private function rows(Carbon $from, Carbon $to, array $f): Collection
    {
        $sessions = LiveSession::with(['results' => fn ($q) => $q->when($f['platform'], fn ($w, $p) => $w->where('platform', $p)), 'creator:id,name'])
            ->whereBetween('mulai', [$from, $to])
            ->when($f['unit'], fn ($q, $u) => $q->where('brand', $u))
            ->when($f['host'], fn ($q, $h) => $q->where('host', $h))
            ->orderByDesc('mulai')->orderByDesc('id')->get();
        $campaigns = CampaignUsage::names('live', $sessions->pluck('id'));

        return $sessions->flatMap(fn (LiveSession $s) => $s->results->map(fn (LiveResult $r) => [
            'id' => $r->id,
            'session_id' => $s->id,
            'brand' => $s->brand,
            'topik' => $s->topik,
            'host' => $s->host,
            'mulai' => $s->mulai->format('Y-m-d H:i'),
            'selesai' => $s->selesai->format('Y-m-d H:i'),
            'menit' => $s->menit,
            'jam_tayang' => LiveMetrics::jamTayang($s->mulai->hour),
            'platform' => $r->platform,
            'campaign' => $campaigns[$s->id] ?? null,
            'catatan' => $s->catatan,
            'dibuat_oleh' => $s->creator?->name,
        ] + $r->setRelation('session', $s)->angka() + array_fill_keys(array_keys(LiveMetrics::KOLOM), null)))->values();
    }

    /** Figures of the month, next to the month before: the same days of it while the month is still running. */
    private function laporan(Request $request): array
    {
        $f = $this->filters($request);
        $bulan = $this->bulan($request);
        $lalu = $bulan->copy()->subMonth();
        $berjalan = $bulan->isSameMonth(Carbon::today());
        $sampai = $berjalan ? $lalu->copy()->day(min(Carbon::today()->day, $lalu->daysInMonth))->endOfDay() : $lalu->copy()->endOfMonth();
        $rows = $this->rows($bulan, $bulan->copy()->endOfMonth(), $f);
        $ini = LiveMetrics::ringkas($rows->all());
        $dulu = LiveMetrics::ringkas($this->rows($lalu, $sampai, $f)->all());

        return [
            'bulan' => $bulan,
            'data' => $rows,
            'ringkasan' => $ini,
            'sebelum' => $dulu,
            'sebelum_label' => ($berjalan ? '1 – ' . $sampai->translatedFormat('j M') : $lalu->translatedFormat('F')) . ' ' . $lalu->year,
            'per_host' => LiveMetrics::per($rows->all(), 'host'),
            'per_jam' => LiveMetrics::per($rows->all(), 'jam_tayang'),
            'per_platform' => LiveMetrics::per($rows->all(), 'platform'),
        ];
    }

    public function data(Request $request)
    {
        $lap = $this->laporan($request);

        return response()->json(['bulan' => $lap['bulan']->format('Y-m'), 'hosts' => LiveSession::orderBy('host')->distinct()->pluck('host')] + $lap);
    }

    /** The last 3, 6 or 12 months up to the chosen one: month by month, and the best lives, hosts, campaigns and times. */
    public function analitik(Request $request)
    {
        $n = in_array((int) $request->input('rentang'), self::RENTANG, true) ? (int) $request->input('rentang') : 6;
        $akhir = $this->bulan($request);
        $awal = $akhir->copy()->subMonths($n - 1);
        $hari = $akhir->isSameMonth(Carbon::today()) ? Carbon::today()->day : null;
        // the months before it are the comparison, up to the same day when the last month is still running
        $laluAkhir = $akhir->copy()->subMonths($n);
        $laluSampai = $hari ? $laluAkhir->copy()->day(min($hari, $laluAkhir->daysInMonth))->endOfDay() : $laluAkhir->copy()->endOfMonth();
        $laluAwal = $awal->copy()->subMonths($n);

        $semua = $this->rows($laluAwal, $akhir->copy()->endOfMonth(), $this->filters($request));
        [$ini, $lalu] = $semua->partition(fn ($r) => $r['mulai'] >= $awal->format('Y-m-d H:i'));
        $dulu = $lalu->filter(fn ($r) => $r['mulai'] <= $laluSampai->format('Y-m-d H:i'));
        $per = function (string $key) use ($ini, $dulu) {
            $lama = array_column(LiveMetrics::per($dulu->all(), $key), null, 'nama');

            return array_map(fn ($r) => $r + ['sebelum' => $lama[$r['nama']] ?? null], LiveMetrics::per($ini->all(), $key));
        };
        // campaigns can share a name, so they are kept apart by their page
        $campaign = $ini->filter(fn ($r) => $r['campaign'])->map(fn ($r) => $r + ['campaign_key' => $r['campaign']['url'] ?? $r['campaign']['nama']]);
        $asal = $campaign->keyBy('campaign_key');

        return response()->json([
            'periode' => $this->periode($awal, $akhir),
            'sebelum_label' => $this->periode($laluAwal, $laluAkhir) . ($hari ? ' (sampai ' . $laluSampai->translatedFormat('j M') . ')' : ''),
            'hosts' => LiveSession::orderBy('host')->distinct()->pluck('host'),
            'ringkasan' => LiveMetrics::ringkas($ini->all()),
            'sebelum' => LiveMetrics::ringkas($dulu->all()),
            'per_bulan' => LiveMetrics::perBulan($semua->all(), collect(range(0, $n - 1))->map(fn ($i) => $awal->copy()->addMonths($i)->format('Y-m'))->all(), $hari),
            'hari_ini' => $hari,
            'live' => LiveMetrics::perSesi($ini->all()),
            'per_host' => $per('host'),
            'per_platform' => $per('platform'),
            'per_campaign' => array_map(fn ($r) => ['nama' => $asal[$r['nama']]['campaign']['nama'], 'url' => $asal[$r['nama']]['campaign']['url']] + $r, LiveMetrics::per($campaign->all(), 'campaign_key')),
            'per_waktu' => LiveMetrics::perWaktu($ini->all()),
        ]);
    }

    private function periode(Carbon $a, Carbon $b): string
    {
        return $a->translatedFormat($a->year === $b->year ? 'M' : 'M Y') . ' – ' . $b->translatedFormat('M Y');
    }

    public function excel(Request $request)
    {
        $lap = $this->laporan($request);

        return Excel::download(new LiveExport($lap), 'laporan-live-' . $lap['bulan']->format('Y-m') . '.xlsx');
    }

    /** One live with every figure, compared with the lives before it. */
    public function show($id)
    {
        $s = LiveSession::with('results', 'creator:id,name')->findOrFail($id);
        $urut = array_flip(array_keys(LiveMetrics::PLATFORM));

        return response()->json([
            'id' => $s->id,
            'brand' => $s->brand,
            'topik' => $s->topik,
            'host' => $s->host,
            'tanggal' => $s->mulai->toDateString(),
            'jam_mulai' => $s->mulai->format('H:i'),
            'jam_selesai' => $s->selesai->format('H:i'),
            'menit' => $s->menit,
            'catatan' => $s->catatan,
            'dibuat_oleh' => $s->creator?->name,
            'campaign' => CampaignUsage::names('live', [$s->id])[$s->id] ?? null,
            'campaign_id' => CampaignUsage::idOf('live', $s->id),
            'hasil' => $s->results->sortBy(fn ($r) => $urut[$r->platform] ?? 99)->map(function (LiveResult $r) use ($s) {
                $angka = $r->setRelation('session', $s)->angka();
                $lama = LiveResult::with('session')->where('platform', $r->platform)
                    ->join('marketing_live_sessions as s', 's.id', '=', 'marketing_live_results.live_session_id')
                    ->where('s.brand', $s->brand)
                    ->where(fn ($q) => $q->where('s.mulai', '<', $s->mulai)->orWhere(fn ($w) => $w->where('s.mulai', $s->mulai)->where('s.id', '<', $s->id)))
                    ->orderByDesc('s.mulai')->orderByDesc('s.id')->limit(self::PEMBANDING)
                    ->get('marketing_live_results.*')->map->angka()->all();

                return [
                    'platform' => $r->platform,
                    'angka' => $angka,
                    'banding' => LiveMetrics::banding($angka, $lama),
                    'jumlah_pembanding' => count($lama),
                    'screenshot' => $r->screenshot ? route('marketing.live.screenshot', $r->id) . '?v=' . $r->updated_at?->timestamp : null,
                ];
            })->values(),
        ]);
    }

    public function screenshot($id)
    {
        $path = LiveResult::findOrFail($id)->screenshot;
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404, 'Screenshot tidak ditemukan.');

        return Storage::disk(self::DISK)->response($path);
    }

    // ── write ─────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        return $this->simpan($request, new LiveSession(['created_by' => Auth::id()]));
    }

    public function update(Request $request, $id)
    {
        return $this->simpan($request, LiveSession::findOrFail($id));
    }

    private function simpan(Request $request, LiveSession $s)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'brand' => ['required', Rule::in(array_column(ContentPlanController::brandOptions(), 'value'))],
            'topik' => 'required|string|max:200',
            'host' => 'required|string|max:100',
            'tanggal' => 'required|date_format:Y-m-d',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|different:jam_mulai',
            'catatan' => 'nullable|string|max:2000',
            'campaign_id' => 'nullable|integer',
            'platform' => 'required|array|min:1',
            'platform.*' => ['distinct', Rule::in(array_keys(LiveMetrics::PLATFORM))],
            'hasil' => 'nullable|array',
            'hasil.*.screenshot' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'brand.required' => 'Pilih unit.', 'topik.required' => 'Isi topik.', 'host.required' => 'Isi nama host.',
            'tanggal.required' => 'Isi tanggal.', 'jam_mulai.required' => 'Isi jam mulai.', 'jam_selesai.required' => 'Isi jam selesai.',
            'jam_selesai.different' => 'Jam selesai tidak boleh sama dengan jam mulai.', 'platform.required' => 'Pilih minimal satu platform.',
            'hasil.*.screenshot.image' => 'Screenshot harus berupa gambar.', 'hasil.*.screenshot.mimes' => 'Screenshot harus JPG, PNG atau WEBP.',
            'hasil.*.screenshot.max' => 'Screenshot maksimal 5 MB.', 'hasil.*.screenshot.uploaded' => 'Screenshot gagal diupload, coba gambar yang lebih kecil.',
        ]);
        $mulai = Carbon::createFromFormat('Y-m-d H:i', $data['tanggal'] . ' ' . $data['jam_mulai'])->startOfMinute();
        $selesai = $mulai->copy()->setTimeFromTimeString($data['jam_selesai']);
        if ($selesai->lt($mulai)) {
            $selesai->addDay(); // past midnight
        }
        if ($mulai->isFuture()) {
            throw ValidationException::withMessages(['tanggal' => 'Live ini belum dimulai. Catat setelah live selesai.']);
        }
        $hasil = $this->bacaHasil($request, $data['platform']);
        $host = preg_replace('/\s+/', ' ', trim($data['host']));
        // "rina" and "Rina" are one host in the report
        $host = LiveSession::where('host', $host)->when($s->exists, fn ($q) => $q->where('id', '!=', $s->id))->orderBy('id')->value('host') ?? $host;

        $hapus = $simpanan = [];
        try {
            DB::transaction(function () use ($request, $s, $data, $mulai, $selesai, $hasil, $host, &$hapus, &$simpanan) {
                $s->fill([
                    'brand' => $data['brand'], 'topik' => trim($data['topik']), 'host' => $host, 'mulai' => $mulai, 'selesai' => $selesai,
                    'catatan' => $data['catatan'] ?? null, 'updated_by' => Auth::id(),
                ])->save();
                foreach ($s->results()->whereNotIn('platform', array_keys($hasil))->get() as $r) {
                    $hapus[] = $r->screenshot;
                    $r->delete();
                }
                foreach ($hasil as $platform => $angka) {
                    $r = LiveResult::firstOrNew(['live_session_id' => $s->id, 'platform' => $platform]);
                    $file = $request->file("hasil.$platform.screenshot");
                    if ($file || $request->boolean("hasil.$platform.hapus_screenshot")) {
                        $hapus[] = $r->screenshot;
                        $angka['screenshot'] = $file ? $simpanan[] = $file->store('marketing/live', self::DISK) : null;
                    }
                    $r->fill($angka)->save();
                }
                CampaignUsage::pasang('live', $s->id, $s->topik, $s->brand, isset($data['campaign_id']) ? (int) $data['campaign_id'] : null);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($simpanan);
            throw $e;
        }
        Storage::disk(self::DISK)->delete(array_filter($hapus));

        return response()->json(['success' => true, 'id' => $s->id, 'bulan' => $s->mulai->format('Y-m')]);
    }

    /**
     * The typed figures of each chosen platform; every mistake is reported at once, on its own field.
     *
     * @return array<string, array<string, int|float|null>>
     */
    private function bacaHasil(Request $request, array $platforms): array
    {
        $out = $errors = [];
        foreach ($platforms as $p) {
            foreach (LiveMetrics::isian($p) as $k) {
                [$label, $type] = LiveMetrics::KOLOM[$k];
                $typed = $request->input("hasil.$p.$k");
                try {
                    $out[$p][$k] = LiveMetrics::baca($type, is_scalar($typed) ? (string) $typed : null);
                    if ($out[$p][$k] === null && in_array($k, LiveMetrics::wajib($p), true)) {
                        $errors["hasil.$p.$k"] = "$p: isi $label.";
                    }
                } catch (InvalidArgumentException $e) {
                    $errors["hasil.$p.$k"] = "$p, $label: " . $e->getMessage();
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $out;
    }

    public function destroy($id)
    {
        $this->authorizeManage();
        $s = LiveSession::with('results')->findOrFail($id);
        abort_if($pesan = CampaignUsage::deleteBlocker('live', $s->id), 422, (string) $pesan);
        $files = $s->results->pluck('screenshot')->filter()->all();
        DB::transaction(function () use ($s) {
            CampaignUsage::release('live', $s->id, $s->topik);
            $s->results()->delete();
            $s->delete();
        });
        Storage::disk(self::DISK)->delete($files);

        return response()->json(['success' => true]);
    }
}
