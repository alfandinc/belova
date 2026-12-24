<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\EventsController;
use App\Models\Marketing\ContentPlan;
use App\Models\Marketing\HariPenting;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Program;
use App\Models\Marketing\Promo;
use App\Support\Marketing\ItemUnit;
use App\Support\Marketing\MarketingAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Timeline (Rencana Tahunan): one 12-month timeline of what already exists elsewhere — Hari Penting, Promo,
 * Events and the number of Content Plan posts per month. Nothing is stored here; every item links back to its own page.
 * Every logged-in user may look; only Marketing & Admin add / change hari penting.
 */
class RencanaTahunanController extends Controller
{
    /** Hari Penting kategori that keep their name in the compact year view (the rest show as a marker only). */
    public const KATEGORI_UTAMA = ['Libur Nasional'];

    public const PROMO_COLOR = '#e8590c';
    public const EVENT_COLOR = '#2f63d8';

    protected function canManage(): bool
    {
        return MarketingAccess::isMarketing(Auth::user());
    }

    /** The Content Plan is only in the menu of these roles. */
    protected function canMarketingPages(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole(['Marketing', 'Admin', 'Finance']);
    }

    public function index()
    {
        return $this->page('timeline');
    }

    /**
     * Timeline & Program: every tab in one page, $tab opened first. Timeline and Event are for everyone, Program Kerja and Campaign for its viewers,
     * Promo for the roles that have it in the menu (and for who may open its own address, checked by the route).
     */
    public function page(string $tab)
    {
        return view('marketing.rencana_tahunan.index', [
            'tab' => $tab,
            'brands' => self::brandsWithColors(),
            'timeline' => $this->timelineData(),
            'program' => Program::isViewer(Auth::user()) ? app(ProgramController::class)->viewData() : null,
            'event' => app(EventsController::class)->viewData(),
            'promo' => $tab === 'promo' || MarketingAccess::canViewPromo(Auth::user()) ? app(PromoController::class)->viewData() : null,
        ]);
    }

    private function timelineData(): array
    {
        return [
            'canManage' => $this->canManage(),
            'canMarketingPages' => $this->canMarketingPages(),
            'kategori' => HariPenting::KATEGORI,
            'kategoriUtama' => self::KATEGORI_UTAMA,
            'brands' => self::brandsWithColors(),
            'canProgram' => Program::isViewer(Auth::user()),
            'canProgramAdd' => $this->canManage(),
            'year' => Carbon::today()->year,
        ];
    }

    /** Brand choices with each clinic's own colour from erm_klinik.color (Klinik Setting), when set. */
    public static function brandsWithColors(): array
    {
        try {
            $colors = DB::table('erm_klinik')->whereNotNull('color')->where('color', '!=', '')->pluck('color', 'nama');
        } catch (\Throwable $e) {
            $colors = collect(); // a server without the color column keeps the default brand colours
        }

        return array_map(function ($b) use ($colors) {
            $c = $colors[$b['title']] ?? null;
            if ($c && preg_match('/^#[0-9a-fA-F]{6}$/', $c)) {
                $b['color'] = $c;
            }

            return $b;
        }, ContentPlanController::brandOptions());
    }

    /**
     * Content of a period (a month of the year view, a day of the month / week view) with its latest
     * Instagram insight: what the Konten row's cell opens. ER = (likes + comments + saves + shares) / reach.
     */
    public function konten(Request $request)
    {
        abort_unless($this->canMarketingPages(), 403);
        $data = $request->validate([
            'start' => 'required|date',
            'end' => 'required|date|after_or_equal:start',
            'brand' => 'nullable|string|max:100',
        ]);
        $from = Carbon::parse($data['start'])->startOfDay();
        $to = Carbon::parse($data['end'])->endOfDay();
        abort_if($from->diffInDays($to) > 370, 422, 'Periode terlalu panjang.');
        $brand = $data['brand'] ?? null;

        $plans = ContentPlan::query()
            ->with('assignedTo:id,name')
            ->whereBetween('tanggal_publish', [$from, $to])
            ->where('status', 'Published') // only what went out counts in Rencana Tahunan
            ->orderBy('tanggal_publish')
            ->get()
            // brand filter like the timeline: content of that klinik + content for every klinik (no brand)
            ->filter(fn ($c) => !$brand || empty($c->brand) || in_array($brand, (array) $c->brand, true))
            ->values();

        // latest insight snapshot of each content (one row per content per day)
        $insights = collect();
        if ($plans->isNotEmpty()) {
            $latest = DB::table('marketing_content_insights')
                ->whereIn('content_plan_id', $plans->pluck('id'))
                ->select('content_plan_id', DB::raw('MAX(tanggal) as tanggal'))
                ->groupBy('content_plan_id');
            $insights = DB::table('marketing_content_insights as ci')
                ->joinSub($latest, 'l', fn ($j) => $j->on('l.content_plan_id', '=', 'ci.content_plan_id')->on('l.tanggal', '=', 'ci.tanggal'))
                ->get(['ci.content_plan_id', 'ci.tanggal', 'ci.views', 'ci.reach', 'ci.likes', 'ci.comments', 'ci.saves', 'ci.shares'])
                ->keyBy('content_plan_id');
        }

        $rows = $plans->map(function ($c) use ($insights) {
            $i = $insights->get($c->id);
            $interaksi = $i ? (int) $i->likes + (int) $i->comments + (int) $i->saves + (int) $i->shares : null;

            return [
                'id' => $c->id,
                'judul' => $c->judul,
                'tanggal' => optional($c->tanggal_publish)->toIso8601String(),
                'status' => $c->status,
                'status_label' => ContentPlanController::STATUS_LABELS[$c->status] ?? $c->status,
                'brand' => array_values((array) $c->brand),
                'platform' => array_values((array) $c->platform),
                'jenis' => array_values((array) $c->jenis_konten),
                'pilar' => $c->konten_pilar,
                'pic' => optional($c->assignedTo)->name,
                'link' => collect((array) $c->link_publikasi)->filter()->first(),
                'insight' => $i ? [
                    'tanggal' => $i->tanggal,
                    'views' => (int) $i->views, 'reach' => (int) $i->reach, 'likes' => (int) $i->likes,
                    'comments' => (int) $i->comments, 'saves' => (int) $i->saves, 'shares' => (int) $i->shares,
                    'interaksi' => $interaksi,
                    'er' => (int) $i->reach > 0 ? round($interaksi / (int) $i->reach * 100, 2) : null,
                ] : null,
                'url' => url('/marketing/content-plan') . '?open=' . $c->id,
            ];
        });

        $withInsight = $rows->pluck('insight')->filter();
        $ers = $withInsight->pluck('er')->filter(fn ($v) => $v !== null);

        return response()->json([
            'data' => $rows->values(),
            'total' => [
                'konten' => $rows->count(),
                'belum_insight' => $rows->whereNull('insight')->count(),
                'dengan_insight' => $withInsight->count(),
                'views' => $withInsight->sum('views'),
                'reach' => $withInsight->sum('reach'),
                'interaksi' => $withInsight->sum('interaksi'),
                'er' => $ers->isNotEmpty() ? round($ers->avg(), 2) : null,
            ],
        ]);
    }

    public function data(Request $request)
    {
        $year = (int) $request->input('year', Carbon::today()->year);
        $year = max(2020, min(2100, $year));
        $from = Carbon::create($year, 1, 1)->startOfDay();
        $to = Carbon::create($year, 12, 31)->startOfDay();
        $today = Carbon::today();


        $items = [];

        foreach (HariPenting::occurrencesBetween($from, $to) as $o) {
            $p = HariPentingController::present($o, $today);
            $lane = $p['kategori'] === HariPenting::MUSIM ? 'musim' : 'hari';
            $items[] = [
                'key' => 'hp-' . $p['id'] . '-' . $p['start'],
                'lane' => $lane,
                'title' => $p['title'],
                'start' => $p['start'],
                'end' => $p['end'],
                'brand' => $p['brand'],
                'color' => $p['color'],
                'sub' => $p['kategori'] ?: 'Lainnya',
                'description' => $p['description'],
                'ingatkan_hari' => $p['ingatkan_hari'],
                'hp' => $p,
            ];
        }

        $promos = Promo::query()
            ->withCount('promoItems')
            ->where(fn ($q) => $q->whereNotNull('start_date')->orWhereNotNull('end_date'))
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $to->toDateString()))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $from->toDateString()))
            ->get();
        $promoUnits = ItemUnit::ofPromos();
        $lihatPromo = MarketingAccess::canViewPromo(Auth::user());
        foreach ($promos as $promo) {
            $start = $promo->start_date ?: $promo->end_date;
            // no end date = still running: drawn to the end of the year
            $end = $promo->end_date ?: ($promo->start_date->lt($to) ? $to : $promo->start_date);
            $items[] = [
                'key' => 'promo-' . $promo->id,
                'lane' => 'promo',
                'title' => $promo->name,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'open_end' => $promo->end_date === null,
                'brand' => $promoUnits[$promo->id] ?? null,
                'color' => self::PROMO_COLOR,
                'sub' => $promo->promo_items_count . ' item promo',
                'description' => $promo->description,
                'url' => $lihatPromo ? url('/marketing/promo') . '?edit=' . $promo->id : null,
            ];
        }

        $events = MarketingEvent::query()
            ->with('klinik:id,nama')
            ->where('tanggal_mulai', '<=', $to->copy()->endOfDay())
            ->where(fn ($q) => $q->where('tanggal_selesai', '>=', $from)
                ->orWhere(fn ($w) => $w->whereNull('tanggal_selesai')->where('tanggal_mulai', '>=', $from)))
            ->get();
        foreach ($events as $event) {
            $start = $event->tanggal_mulai->copy()->startOfDay();
            $end = ($event->tanggal_selesai ?: $event->tanggal_mulai)->copy()->startOfDay();
            if ($end->lt($start)) {
                $end = $start->copy();
            }
            $klinikNama = optional($event->klinik)->nama;
            $items[] = [
                'key' => 'event-' . $event->id,
                'lane' => 'event',
                'title' => $event->nama_event,
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'brand' => ItemUnit::ofKlinik($klinikNama),
                'color' => self::EVENT_COLOR,
                'sub' => $event->status === 'selesai' ? 'Selesai' : 'Aktif',
                'description' => $event->deskripsi_event,
                'lokasi' => $event->lokasi,
                'target_market' => $event->target_market,
                'klinik' => $klinikNama,
                'status' => $event->status,
                'ada_proposal' => !empty($event->dokumen_proposal),
                'ada_laporan' => !empty($event->dokumen_laporan),
                'url' => route('events.show', $event->id),
            ];
        }

        // Program Kerja + its campaigns (viewer roles only); cancelled / rejected ones are left out
        if (Program::isViewer(Auth::user())) {
            // event / promo items say which campaign they belong to
            $linkCampaign = \App\Models\Marketing\ProgramLink::query()
                ->join('marketing_campaigns as c', 'c.id', '=', 'marketing_program_links.campaign_id')
                ->whereNull('c.deleted_at')->whereNotIn('c.status', \App\Models\Marketing\Campaign::NON_AKTIF)
                ->get(['marketing_program_links.linkable_type', 'marketing_program_links.linkable_id', 'c.nama'])
                ->mapWithKeys(fn ($l) => [$l->linkable_type . '-' . $l->linkable_id => $l->nama]);
            foreach ($items as &$it) {
                if (in_array($it['lane'], ['event', 'promo'], true) && isset($linkCampaign[$it['key']])) {
                    $it['campaign'] = $linkCampaign[$it['key']];
                }
            }
            unset($it);

            $programs = Program::query()
                ->with(['targets', 'links', 'kebutuhan', 'allKebutuhan', 'campaigns.targets', 'campaigns.kebutuhan', 'campaigns.links', 'campaigns.pic:id,name', 'pic:id,name'])
                ->where('status', '!=', 'batal')
                ->where('tanggal_mulai', '<=', $to->toDateString())
                ->where('tanggal_selesai', '>=', $from->toDateString())
                ->get();
            $ctrl = app(ProgramController::class);
            foreach ($programs as $program) {
                $s = $ctrl->summary($program);
                $items[] = [
                    'key' => 'program-' . $program->id,
                    'lane' => 'program',
                    'title' => $program->nama,
                    'start' => $s['start'],
                    'end' => $s['end'],
                    'brand' => $program->brand,
                    'color' => '#64748b',
                    'sub' => $s['tujuan_label'],
                    'description' => null,
                    'anggaran' => $s['anggaran'],
                    'status' => $program->status,
                    'status_label' => $s['status_label'],
                    'capaian' => $s['capaian'],
                    'pic' => $s['pic'],
                    'targets' => $s['targets'],
                    'url' => url('/marketing/program/' . $program->id),
                ];

                $cc = app(CampaignController::class);
                foreach ($program->campaigns as $c) {
                    if (!$c->isAktif() || $c->tanggal_mulai->gt($to) || $c->tanggal_selesai->lt($from)) {
                        continue;
                    }
                    $cs = $cc->summary($c->setRelation('program', $program));
                    $items[] = [
                        'key' => 'campaign-' . $c->id,
                        'lane' => 'campaign',
                        'title' => $c->nama,
                        'start' => $cs['start'],
                        'end' => $cs['end'],
                        'brand' => $program->brand,
                        'color' => '#64748b',
                        'sub' => 'Program ' . $program->nama,
                        'description' => $c->deskripsi,
                        'program' => $program->nama,
                        'anggaran' => $cs['anggaran'],
                        'status' => $c->status,
                        'status_label' => $cs['status_label'],
                        'capaian' => $cs['capaian'],
                        'item_count' => $cs['item_count'],
                        'targets' => $cs['item_targets'],
                        'url' => url('/marketing/program/' . $program->id . '/campaign/' . $c->id),
                    ];
                }
            }
        }

        // Content Plan: only published posts, counted per month / day (per brand for the klinik filter)
        $konten = [];
        if ($this->canMarketingPages()) {
            $konten = ContentPlan::query()
                ->whereBetween('tanggal_publish', [$from->toDateString(), $to->copy()->endOfDay()])
                ->where('status', 'Published')
                ->get(['id', 'brand', 'status', 'tanggal_publish'])
                ->map(fn ($c) => [
                    'd' => Carbon::parse($c->tanggal_publish)->toDateString(),
                    'b' => array_values(array_filter((array) $c->brand)),
                    'p' => $c->status === 'Published' ? 1 : 0,
                ])->values();
        }

        return response()->json([
            'year' => $year,
            'today' => $today->toDateString(),
            'items' => array_values(collect($items)->sortBy('start')->all()),
            'konten' => $konten,
        ]);
    }
}
