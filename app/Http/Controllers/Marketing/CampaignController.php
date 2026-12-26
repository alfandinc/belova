<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Campaign;
use App\Models\Marketing\ContentPlan;
use App\Models\Marketing\LiveSession;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramKebutuhan;
use App\Models\Marketing\ProgramLink;
use App\Models\Marketing\ProgramTarget;
use App\Models\Marketing\Promo;
use App\Support\Marketing\CampaignHasil;
use App\Support\Marketing\CampaignSalin;
use App\Support\Marketing\Closing;
use App\Support\Marketing\LiveMetrics;
use App\Support\Marketing\MarketingAccess;
use App\Support\Marketing\ProgramRealisasi;
use App\Support\Marketing\RealisasiScope;
use App\Support\Marketing\TargetRollup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Campaigns of a Program Kerja. A campaign runs inside the program period and holds event / promo / konten
 * items, each with its own activity measures and budget lines. Results are judged on the program only: a campaign
 * may note its planned share of the program targets (kontribusi = campaign targets without an item, TargetRollup).
 *
 * Approval: a campaign made while the program is not approved yet is approved together with the program
 * (ProgramController::transition). One added to an approved / running program is submitted on its own.
 * Changing nama / periode / general budget of an approved campaign sends it back to "diajukan".
 */
class CampaignController extends Controller
{
    /** action => [allowed from statuses, to status, who (manage|approve), note (null|optional|required)] */
    private const TRANSITIONS = [
        'ajukan' => [['draft', 'ditolak'], 'diajukan', 'manage', 'optional'],
        'setujui' => [['diajukan'], 'disetujui', 'approve', 'optional'],
        'tolak' => [['diajukan'], 'ditolak', 'approve', 'required'],
        'mulai' => [['disetujui'], 'berjalan', 'manage', null],
        'selesai' => [['berjalan'], 'selesai', 'manage', 'optional'],
        'batal' => [['draft', 'diajukan', 'disetujui', 'ditolak', 'berjalan'], 'batal', 'manage', 'required'],
    ];

    /** Heading of the measures in a campaign's closing summary. */
    public const JUDUL_RINGKASAN = 'Ukuran kegiatan vs hasil:';

    /** Program statuses under which a campaign needs its own approval. */
    public const PROGRAM_APPROVED = ['disetujui', 'berjalan'];

    private function canManage(): bool
    {
        return MarketingAccess::isMarketing(Auth::user());
    }

    private function canApprove(): bool
    {
        return Program::isApprover(Auth::user());
    }

    private function authorizeView(): void
    {
        abort_unless(Program::isViewer(Auth::user()), 403, 'Anda tidak punya akses ke Program Kerja.');
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403, 'Hanya tim Marketing yang dapat mengubah campaign.');
    }

    private function find(int $programId, int $id): Campaign
    {
        return Campaign::where('program_id', $programId)->findOrFail($id);
    }

    private static function date($d): string
    {
        return $d ? Carbon::parse($d)->translatedFormat('d M Y') : '';
    }

    private static function range($s, $e): string
    {
        $s = $s ? Carbon::parse($s) : null;
        $e = $e ? Carbon::parse($e) : null;
        if ($s && $e && !$s->isSameDay($e)) {
            return $s->translatedFormat('d M Y') . ' – ' . $e->translatedFormat('d M Y');
        }

        return $s ? $s->translatedFormat('d M Y') : ($e ? $e->translatedFormat('d M Y') : 'tanpa tanggal');
    }

    // ── read ──────────────────────────────────────────────────────────────

    /**
     * Name, period and link of event / promo / konten / live items.
     *
     * @param iterable $links objects with linkable_type + linkable_id
     * @return array<string, array{type:string, id:int, nama:string, periode:string, start:?string, end:?string, url:?string, info:?string}> keyed "type|id"
     */
    public static function itemInfo(iterable $links): array
    {
        $ids = ['event' => [], 'promo' => [], 'konten' => [], 'live' => []];
        foreach ($links as $l) {
            $ids[$l->linkable_type][] = (int) $l->linkable_id;
        }
        $out = [];
        foreach (MarketingEvent::whereIn('id', $ids['event'] ?: [0])->get(['id', 'nama_event', 'tanggal_mulai', 'tanggal_selesai', 'lokasi']) as $r) {
            $out['event|' . $r->id] = ['type' => 'event', 'id' => $r->id, 'nama' => $r->nama_event, 'periode' => self::range($r->tanggal_mulai, $r->tanggal_selesai),
                'start' => optional($r->tanggal_mulai)->toDateString(), 'end' => optional($r->tanggal_selesai ?: $r->tanggal_mulai)->toDateString(),
                'url' => route('events.show', $r->id), 'info' => $r->lokasi];
        }
        foreach (Promo::withCount('promoItems')->whereIn('id', $ids['promo'] ?: [0])->get() as $r) {
            $out['promo|' . $r->id] = ['type' => 'promo', 'id' => $r->id, 'nama' => $r->name, 'periode' => self::range($r->start_date, $r->end_date),
                'start' => $r->start_date ? Carbon::parse($r->start_date)->toDateString() : null, 'end' => $r->end_date ? Carbon::parse($r->end_date)->toDateString() : null,
                'url' => url('/marketing/promo') . '?edit=' . $r->id, 'info' => null, 'tanpa_diskon' => $r->promo_items_count === 0];
        }
        foreach (ContentPlan::whereIn('id', $ids['konten'] ?: [0])->get(['id', 'judul', 'tanggal_publish', 'status']) as $r) {
            $out['konten|' . $r->id] = ['type' => 'konten', 'id' => $r->id, 'nama' => $r->judul, 'periode' => self::date($r->tanggal_publish),
                'start' => optional($r->tanggal_publish)->toDateString(), 'end' => optional($r->tanggal_publish)->toDateString(),
                'url' => url('/marketing/content-plan') . '?open=' . $r->id, 'info' => $r->status];
        }
        foreach ($ids['live'] ? LiveSession::with('results')->whereIn('id', $ids['live'])->get() : [] as $r) {
            $jumlah = LiveMetrics::ringkas($r->results->map(fn ($h) => ['session_id' => $r->id, 'menit' => $r->menit] + $h->only(['gmv', 'produk_terjual', 'penonton']))->all());
            $out['live|' . $r->id] = ['type' => 'live', 'id' => $r->id, 'nama' => $r->topik, 'periode' => self::date($r->mulai),
                'start' => $r->mulai->toDateString(), 'end' => $r->mulai->toDateString(),
                'url' => route('marketing.live.index') . '?open=' . $r->id, 'info' => $r->results->pluck('platform')->implode(', '),
                'live' => ['penonton' => $jumlah['penonton'], 'produk_terjual' => $jumlah['produk_terjual'], 'gmv' => $jumlah['gmv']]];
        }

        return $out;
    }

    /** Targets as plain arrays for TargetRollup. */
    private static function plain($targets): array
    {
        return collect($targets)->map(fn ($t) => ['metrik' => $t->metrik, 'label' => $t->label, 'target' => (float) $t->target])->all();
    }

    /** Planned contribution of the campaign per program target; the measures of its items are not part of it. */
    public static function totals(Campaign $c): array
    {
        $c->loadMissing('targets');

        return TargetRollup::campaign(self::plain($c->targets->whereNull('linkable_type')));
    }

    /** Planned contribution next to the program target it belongs to (one whose target left the program is skipped). */
    private function kontribusiRows(Campaign $c): array
    {
        $totals = self::totals($c);

        return $c->program->targets
            ->filter(fn ($t) => ($totals[TargetRollup::key($t->metrik, $t->label)] ?? 0) > 0)
            ->map(fn ($t) => [
                'key' => $k = TargetRollup::key($t->metrik, $t->label), 'nama' => $t->nama,
                'satuan' => $t->satuan ?: (ProgramTarget::METRIK[$t->metrik][1] ?? null),
                'target' => $totals[$k], 'target_program' => (float) $t->target,
            ])->values()->all();
    }

    /** Replace the planned contributions; only targets of the program that can be summed are kept. */
    private function saveKontribusi(Campaign $c, Program $p, array $rows): void
    {
        $byKey = $p->targets()->get()->keyBy(fn ($t) => TargetRollup::key($t->metrik, $t->label));
        $c->targets()->whereNull('linkable_type')->delete();
        $done = [];
        foreach (array_values($rows) as $i => $r) {
            $key = TargetRollup::key($r['metrik'], $r['label'] ?? null);
            $t = $byKey->get($key);
            if (!$t || isset($done[$key]) || in_array($t->metrik, ProgramTarget::PERSEN, true) || (float) ($r['target'] ?? 0) <= 0) {
                continue;
            }
            $done[$key] = true;
            ProgramTarget::create([
                'program_id' => $c->program_id, 'campaign_id' => $c->id, 'metrik' => $t->metrik, 'label' => $t->label,
                'target' => $r['target'], 'satuan' => $t->satuan, 'urutan' => $i,
            ]);
        }
    }

    /** The list is the Campaign tab of Timeline & Program. */
    public function index()
    {
        $this->authorizeView();

        return app(RencanaTahunanController::class)->page('campaign');
    }

    /** Campaigns running in ?year of every program, with the open programs a new campaign may go to. */
    public function data(Request $request)
    {
        $this->authorizeView();
        $year = max(2020, min(2100, (int) $request->input('year', Carbon::today()->year)));
        $closed = ['selesai', 'batal'];
        $manage = $this->canManage();

        $campaigns = Campaign::with(['program:id,nama,brand,status', 'kebutuhan', 'links'])
            ->whereHas('program')
            ->where('tanggal_mulai', '<=', $year . '-12-31')
            ->where('tanggal_selesai', '>=', $year . '-01-01')
            ->get();

        return response()->json([
            'data' => $campaigns->map(function (Campaign $c) use ($closed, $manage) {
                $spent = $c->kebutuhan->whereNotNull('realisasi');
                $isi = $c->links->countBy('linkable_type');

                return [
                    'id' => $c->id,
                    'nama' => $c->nama,
                    'deskripsi' => $c->deskripsi,
                    'program_id' => $c->program_id,
                    'program' => $c->program->nama,
                    'brand' => $c->program->brand,
                    'start' => $c->tanggal_mulai->toDateString(),
                    'end' => $c->tanggal_selesai->toDateString(),
                    'status' => $c->status,
                    'item_count' => $c->links->count(),
                    'item_counts' => ['event' => $isi['event'] ?? 0, 'promo' => $isi['promo'] ?? 0, 'konten' => $isi['konten'] ?? 0, 'live' => $isi['live'] ?? 0],
                    'anggaran' => (float) $c->kebutuhan->sum('subtotal'),
                    'realisasi_biaya' => $spent->isEmpty() ? null : (float) $spent->sum('realisasi'),
                    'editable' => $manage && !in_array($c->status, $closed, true) && !in_array($c->program->status, $closed, true),
                ];
            })->values(),
            'programs' => !$manage ? [] : Program::whereNotIn('status', $closed)->orderByDesc('tanggal_mulai')->get()
                ->map(fn (Program $p) => ['id' => $p->id, 'nama' => $p->nama, 'brand' => $p->brand, 'pic_id' => $p->pic_id, 'start' => $p->tanggal_mulai->toDateString(), 'end' => $p->tanggal_selesai->toDateString()]),
        ]);
    }

    /** Short shape for the program page and the Rencana Tahunan row. */
    public function summary(Campaign $c): array
    {
        $c->loadMissing('targets', 'kebutuhan', 'links', 'program');
        // only the program has targets that are judged; a campaign shows the activity measures of its items
        $all = [];
        foreach ($c->links as $l) {
            $t = $c->targets->where('linkable_type', $l->linkable_type)->where('linkable_id', $l->linkable_id)->values();
            if ($t->isNotEmpty()) {
                $all = array_merge($all, ProgramRealisasi::rows($t, RealisasiScope::forItem($c, $l->linkable_type, (int) $l->linkable_id)));
            }
        }
        $spent = $c->kebutuhan->whereNotNull('realisasi');

        return [
            'id' => $c->id,
            'program_id' => $c->program_id,
            'nama' => $c->nama,
            'deskripsi' => $c->deskripsi,
            'start' => $c->tanggal_mulai->toDateString(),
            'end' => $c->tanggal_selesai->toDateString(),
            'periode' => self::range($c->tanggal_mulai, $c->tanggal_selesai),
            'status' => $c->status,
            'status_label' => $c->status_label,
            'aktif' => $c->isAktif(),
            'anggaran' => (float) $c->kebutuhan->sum('subtotal'),
            'realisasi_biaya' => $spent->isEmpty() ? null : (float) $spent->sum('realisasi'),
            'totals' => self::totals($c),
            'item_targets' => $all,
            'capaian' => ProgramRealisasi::capaian($all),
            'target_count' => count($all),
            'item_count' => $c->links->count(),
            'item_counts' => [
                'event' => $c->links->where('linkable_type', 'event')->count(),
                'promo' => $c->links->where('linkable_type', 'promo')->count(),
                'konten' => $c->links->where('linkable_type', 'konten')->count(),
                'live' => $c->links->where('linkable_type', 'live')->count(),
            ],
            'pic' => optional($c->pic)->name,
        ];
    }

    /** Omset of the campaign's events and promos; null while it has not run, or for a unit without invoices (BCL). */
    public static function hasilKeuangan(Campaign $c): ?array
    {
        return in_array($c->status, ['berjalan', 'selesai'], true) && ProgramRealisasi::klinikId($c->program->brand) ? CampaignHasil::of($c) : null;
    }

    /**
     * Copy a campaign as a new draft in a program of the same unit: its text, costs and, when asked, its events and
     * promos as new ones with every date moved along. Konten is made per campaign, so it is not copied.
     */
    public function salin(Request $request, $program, $id)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'program_id' => 'required|integer',
            'nama' => 'required|string|max:150',
            'tanggal_mulai' => 'required|date',
            'sertakan_item' => 'nullable|boolean',
        ], ['nama.required' => 'Isi nama campaign.', 'tanggal_mulai.required' => 'Isi tanggal mulai.', 'program_id.required' => 'Pilih program.']);
        $asal = $this->find((int) $program, (int) $id)->load('program', 'kebutuhan', 'targets', 'links');
        $p = Program::where('brand', $asal->program->brand)->find($data['program_id']);
        if (!$p || in_array($p->status, ['selesai', 'batal'], true)) {
            throw ValidationException::withMessages(['program_id' => 'Pilih program unit yang sama dan belum selesai.']);
        }
        $mulai = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        if ($mulai->lt($p->tanggal_mulai) || $mulai->gt($p->tanggal_selesai)) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Tanggal mulai harus di dalam periode program (' . self::range($p->tanggal_mulai, $p->tanggal_selesai) . ').']);
        }

        $c = DB::transaction(fn () => CampaignSalin::buat($asal, $p, trim($data['nama']), $mulai, (bool) ($data['sertakan_item'] ?? false), (int) Auth::id()));

        return response()->json(['success' => true, 'url' => route('marketing.campaign.show', [$p->id, $c->id])]);
    }

    /** Campaign form page (stepper): new campaign in a program. */
    public function create($program)
    {
        $this->authorizeManage();
        Program::findOrFail($program);

        return view('marketing.program.campaign_form', app(ProgramController::class)->viewData() + ['programId' => (int) $program, 'campaignId' => null]);
    }

    /** Campaign form page (stepper): edit; the page loads the campaign as JSON from show(). */
    public function edit($program, $id)
    {
        $this->authorizeManage();
        $this->find((int) $program, (int) $id);

        return view('marketing.program.campaign_form', app(ProgramController::class)->viewData() + ['programId' => (int) $program, 'campaignId' => (int) $id]);
    }

    public function show(Request $request, $program, $id)
    {
        $this->authorizeView();
        // a normal visit opens the campaign page; the page itself fetches the same URL as JSON
        if (!$request->ajax() && !$request->wantsJson()) {
            $this->find((int) $program, (int) $id);

            return view('marketing.program.campaign_show', app(ProgramController::class)->viewData() + ['programId' => (int) $program, 'campaignId' => (int) $id]);
        }
        $c = $this->find((int) $program, (int) $id)->load(['targets', 'kebutuhan', 'links', 'program', 'pic:id,name', 'approver:id,name', 'creator:id,name']);
        $info = self::itemInfo($c->links);
        $hasil = self::hasilKeuangan($c);

        $items = [];
        foreach ($c->links as $l) {
            $k = $l->linkable_type . '|' . $l->linkable_id;
            $targets = $c->targets->where('linkable_type', $l->linkable_type)->where('linkable_id', $l->linkable_id)->values();
            $biaya = $c->kebutuhan->where('linkable_type', $l->linkable_type)->where('linkable_id', $l->linkable_id)->values();
            $spent = $biaya->whereNotNull('realisasi');
            $items[] = ($info[$k] ?? ['type' => $l->linkable_type, 'id' => (int) $l->linkable_id, 'nama' => '(sudah dihapus)', 'periode' => '', 'url' => null, 'info' => null]) + [
                'targets' => ProgramRealisasi::rows($targets, RealisasiScope::forItem($c, $l->linkable_type, (int) $l->linkable_id)),
                'target_rows' => $targets->map(fn ($t) => ['id' => $t->id, 'metrik' => $t->metrik, 'label' => $t->label, 'target' => $t->target])->values(),
                'hasil' => $hasil['items'][$k] ?? null,
                'biaya' => $biaya->map(fn ($b) => $this->biayaRow($b))->values(),
                'anggaran' => (float) $biaya->sum('subtotal'),
                'realisasi_biaya' => $spent->isEmpty() ? null : (float) $spent->sum('realisasi'),
            ];
        }
        $umum = $c->kebutuhan->whereNull('linkable_type')->values();

        $sum = $this->summary($c);

        return response()->json($sum + [
            'hasil' => $hasil ? collect($hasil)->except('items')->all() : null,
            'salin_ke' => $this->canManage() ? Program::where('brand', $c->program->brand)->whereNotIn('status', ['selesai', 'batal'])->orderByDesc('tanggal_mulai')
                ->get(['id', 'nama', 'tanggal_mulai', 'tanggal_selesai'])
                ->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama, 'start' => $p->tanggal_mulai->toDateString(), 'end' => $p->tanggal_selesai->toDateString()]) : [],
            'ringkasan_closing' => Closing::ringkasan($sum['item_targets'], $sum['anggaran'], $sum['realisasi_biaya'], self::JUDUL_RINGKASAN),
            'evaluasi_bagian' => Closing::pisah($c->evaluasi),
            'kontribusi' => $this->kontribusiRows($c),
            'pic_id' => $c->pic_id,
            'pic' => optional($c->pic)->name,
            'approved_by' => optional($c->approver)->name,
            'approved_at' => optional($c->approved_at)->toIso8601String(),
            'created_by' => optional($c->creator)->name,
            'evaluasi' => $c->evaluasi,
            'proposal' => $c->proposal_path ? ['nama' => $c->proposal_nama, 'url' => route('marketing.campaign.proposal', [$c->program_id, $c->id])] : null,
            'items' => $items,
            'biaya_umum' => $umum->map(fn ($b) => $this->biayaRow($b))->values(),
            'riwayat' => $c->timeline(Program::STATUS),
            'actions' => $this->allowedActions($c),
            'editable' => $this->canManage() && !in_array($c->status, ['selesai', 'batal'], true) && !in_array($c->program->status, ['selesai', 'batal'], true),
            'perlu_acc_sendiri' => in_array($c->program->status, self::PROGRAM_APPROVED, true),
        ]);
    }

    /**
     * A campaign's cost lines grouped for the program's Anggaran ledger: one group per event / promo / konten
     * (name from $info = itemInfo()), then the campaign's own general costs. Grouped by the cost lines themselves,
     * so the groups always add up to the campaign's anggaran.
     */
    public function budgetGroups(Campaign $c, array $info): array
    {
        $groups = [];
        foreach ($c->kebutuhan->groupBy(fn ($b) => $b->linkable_type ? $b->linkable_type . '|' . $b->linkable_id : '') as $key => $rows) {
            $spent = $rows->whereNotNull('realisasi');
            $item = $key !== '' ? ($info[$key] ?? null) : null;
            $groups[] = [
                'type' => $key !== '' ? $rows->first()->linkable_type : 'umum',
                'nama' => $key === '' ? 'Biaya umum campaign' : ($item['nama'] ?? '(sudah dihapus)'),
                'periode' => $item['periode'] ?? null,
                'anggaran' => (float) $rows->sum('subtotal'),
                'realisasi_biaya' => $spent->isEmpty() ? null : (float) $spent->sum('realisasi'),
                'rows' => $rows->sortBy('urutan')->map(fn ($b) => $this->biayaRow($b))->values()->all(),
            ];
        }
        // items first (event, promo, konten), the campaign's general costs last
        $order = ['event' => 0, 'promo' => 1, 'konten' => 2, 'umum' => 3];
        usort($groups, fn ($a, $b) => $order[$a['type']] <=> $order[$b['type']]);

        return $groups;
    }

    private function biayaRow(ProgramKebutuhan $b): array
    {
        return [
            'id' => $b->id, 'kategori' => $b->kategori, 'kategori_label' => ProgramKebutuhan::KATEGORI[$b->kategori] ?? $b->kategori,
            'nama' => $b->nama, 'qty' => $b->qty, 'satuan' => $b->satuan, 'harga' => $b->harga, 'subtotal' => $b->subtotal,
            'realisasi' => $b->realisasi, 'catatan' => $b->catatan,
        ];
    }

    private function allowedActions(Campaign $c): array
    {
        $programApproved = in_array($c->program->status, self::PROGRAM_APPROVED, true);
        $out = [];
        foreach (self::TRANSITIONS as $action => [$from, , $who, $note]) {
            if (!in_array($c->status, $from, true)) {
                continue;
            }
            // before the program is approved, its campaigns go along with it (no own submit / approve)
            if (!$programApproved && in_array($action, ['ajukan', 'setujui', 'tolak', 'mulai'], true)) {
                continue;
            }
            if (($who === 'manage' && !$this->canManage()) || ($who === 'approve' && !$this->canApprove())) {
                continue;
            }
            $out[] = ['action' => $action, 'note' => $note];
        }

        return $out;
    }

    /**
     * Items that may go into a campaign of this program: events of the program's clinic (or without clinic),
     * promos, konten whose brands include the program's. Each flagged with the campaign that already uses it.
     */
    public function items(Request $request, $program)
    {
        $this->authorizeView();
        $p = Program::findOrFail($program);
        $klinikId = ProgramRealisasi::klinikId($p->brand);
        $q = trim((string) $request->input('q', ''));
        $from = $p->tanggal_mulai->copy()->subDays(60)->toDateString();
        $to = $p->tanggal_selesai->copy()->addDays(60)->toDateString();

        $events = MarketingEvent::query()
            ->where(fn ($w) => $klinikId ? $w->where('klinik_id', $klinikId)->orWhereNull('klinik_id') : $w->whereNull('klinik_id'))
            ->when($q !== '', fn ($w) => $w->where('nama_event', 'like', '%' . $q . '%'), fn ($w) => $w
                ->where('tanggal_mulai', '<=', $to . ' 23:59:59')
                ->where(fn ($x) => $x->where('tanggal_selesai', '>=', $from)->orWhereNull('tanggal_selesai')))
            ->orderByDesc('tanggal_mulai')->limit(200)->get(['id']);
        $promos = Promo::query()
            ->when($q !== '', fn ($w) => $w->where('name', 'like', '%' . $q . '%'), fn ($w) => $w
                ->where(fn ($x) => $x->whereNull('start_date')->orWhere('start_date', '<=', $to))
                ->where(fn ($x) => $x->whereNull('end_date')->orWhere('end_date', '>=', $from)))
            ->orderByDesc('start_date')->limit(200)->get(['id']);
        $konten = ContentPlan::query()
            ->whereJsonContains('brand', $p->brand)
            ->when($q !== '', fn ($w) => $w->where('judul', 'like', '%' . $q . '%'), fn ($w) => $w
                ->whereBetween('tanggal_publish', [$from, $to . ' 23:59:59']))
            ->where('status', '!=', 'Cancelled')
            ->orderBy('tanggal_publish')->limit(300)->get(['id']);

        $links = collect();
        foreach (['event' => $events, 'promo' => $promos, 'konten' => $konten] as $type => $rows) {
            foreach ($rows as $r) {
                $links->push((object) ['linkable_type' => $type, 'linkable_id' => $r->id]);
            }
        }
        $used = $links->isEmpty() ? collect() : ProgramLink::with('campaign:id,nama,status', 'program:id,nama')
            ->where(function ($w) use ($links) {
                foreach ($links->groupBy('linkable_type') as $type => $ls) {
                    $w->orWhere(fn ($x) => $x->where('linkable_type', $type)->whereIn('linkable_id', $ls->pluck('linkable_id')));
                }
            })->get()->keyBy(fn ($l) => $l->linkable_type . '|' . $l->linkable_id);

        $out = ['event' => [], 'promo' => [], 'konten' => []];
        foreach (self::itemInfo($links) as $k => $row) {
            $u = $used->get($k);
            // free: not linked, left on this program without campaign, or in a cancelled / rejected campaign (same rule as assertItemsFree)
            $row['dipakai'] = !$u ? null
                : ($u->campaign ? ($u->campaign->isAktif() ? ['campaign_id' => $u->campaign_id, 'nama' => $u->campaign->nama] : null)
                    : ((int) $u->program_id === (int) $p->id ? null : ['campaign_id' => null, 'nama' => 'program ' . optional($u->program)->nama]));
            $out[$row['type']][] = $row;
        }

        return response()->json($out);
    }

    // ── write ─────────────────────────────────────────────────────────────

    /** Rules for one budget line list (campaign-wide or one item's). */
    private static function biayaRules(string $prefix): array
    {
        return [
            $prefix => 'nullable|array|max:40',
            $prefix . '.*.kategori' => ['required', Rule::in(array_keys(ProgramKebutuhan::KATEGORI))],
            $prefix . '.*.nama' => 'required|string|max:150',
            $prefix . '.*.qty' => 'required|numeric|gt:0|max:99999999',
            $prefix . '.*.satuan' => 'nullable|string|max:20',
            $prefix . '.*.harga' => 'required|numeric|min:0|max:999999999999',
            $prefix . '.*.catatan' => 'nullable|string|max:255',
        ];
    }

    private const BIAYA_MESSAGES = ['*.nama.required' => 'Isi nama setiap biaya.', '*.*.nama.required' => 'Isi nama setiap biaya.'];

    /** Campaign form: info + campaign-wide budget. Items are added on the campaign page (itemSave). */
    private function validated(Request $request, Program $p): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'deskripsi' => 'nullable|string|max:5000',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'pic_id' => 'nullable|integer|exists:users,id',
            'kontribusi' => 'nullable|array|max:15',
            'kontribusi.*.metrik' => 'required|string',
            'kontribusi.*.label' => 'nullable|string|max:100',
            'kontribusi.*.target' => 'nullable|numeric|min:0|max:999999999999',
        ] + self::biayaRules('biaya'), [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ] + self::BIAYA_MESSAGES);

        $start = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $end = Carbon::parse($data['tanggal_selesai'])->startOfDay();
        if ($start->lt($p->tanggal_mulai) || $end->gt($p->tanggal_selesai)) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Periode campaign harus di dalam periode program (' . self::range($p->tanggal_mulai, $p->tanggal_selesai) . ').']);
        }

        return $data;
    }

    /**
     * An item may join this program's campaigns: it exists, belongs to the program's clinic / brand, measures fit its kind.
     *
     * @param array $lama metrik the item already has in the campaign (older rows may keep one no longer offered)
     */
    private function checkItem(Program $p, string $type, int $id, array $targets, array $lama = []): void
    {
        $klinikId = ProgramRealisasi::klinikId($p->brand);
        $ok = match ($type) {
            'event' => MarketingEvent::where('id', $id)->where(fn ($w) => $klinikId ? $w->where('klinik_id', $klinikId)->orWhereNull('klinik_id') : $w->whereNull('klinik_id'))->exists(),
            'promo' => Promo::where('id', $id)->exists(),
            'konten' => ContentPlan::where('id', $id)->whereJsonContains('brand', $p->brand)->exists(),
        };
        if (!$ok) {
            throw ValidationException::withMessages(['id' => ProgramLink::TYPE_LABEL[$type] . ' tidak ditemukan atau bukan milik unit bisnis program ini.']);
        }
        $allowed = array_merge(ProgramTarget::metrikFor($type), $lama);
        foreach ($targets as $j => $t) {
            if (!in_array($t['metrik'], $allowed, true)) {
                throw ValidationException::withMessages(['targets.' . $j . '.metrik' => 'Ukuran "' . (ProgramTarget::METRIK[$t['metrik']][0] ?? $t['metrik']) . '" tidak bisa dipakai untuk ' . strtolower(ProgramLink::TYPE_LABEL[$type]) . '.']);
            }
        }
    }

    private function assertItemsFree(Campaign $c, array $items): void
    {
        foreach ($items as $i => $it) {
            $l = ProgramLink::with('campaign:id,nama,status', 'program:id,nama')
                ->where('linkable_type', $it['type'])->where('linkable_id', $it['id'])->first();
            if (!$l || (int) $l->campaign_id === (int) $c->id) {
                continue;
            }
            // a link left on this program without campaign (from before campaigns) may be taken over
            if ($l->campaign_id === null && (int) $l->program_id === (int) $c->program_id) {
                continue;
            }
            // so may an item of a cancelled / rejected campaign
            if ($l->campaign && !$l->campaign->isAktif()) {
                continue;
            }
            $nama = self::itemInfo([$l])[$it['type'] . '|' . $it['id']]['nama'] ?? ProgramLink::TYPE_LABEL[$it['type']];
            $where = $l->campaign ? 'campaign ' . $l->campaign->nama : 'program ' . optional($l->program)->nama;
            throw ValidationException::withMessages(['items.' . $i . '.id' => $nama . ' sudah dipakai di ' . $where . '.']);
        }
    }

    /** Targets, budget lines and links of the campaign, replaced as a whole (keeping typed-in realisasi). */

    /** Create one budget line of the campaign (campaign-wide when $type is null), keeping what was spent on a line with the same kategori + nama. */
    private function addBiaya(Campaign $c, array $b, ?string $type, ?int $id, int $i, $old): void
    {
        $qty = (float) $b['qty'];
        $harga = (float) $b['harga'];
        ProgramKebutuhan::create([
            'program_id' => $c->program_id, 'campaign_id' => $c->id, 'linkable_type' => $type, 'linkable_id' => $id,
            'kategori' => $b['kategori'], 'nama' => trim($b['nama']), 'qty' => $qty, 'satuan' => $b['satuan'] ?? null,
            'harga' => $harga, 'subtotal' => round($qty * $harga, 2),
            'realisasi' => optional($old->get($b['kategori'] . '|' . mb_strtolower(trim($b['nama']))))->realisasi,
            'catatan' => $b['catatan'] ?? null, 'urutan' => $i,
        ]);
    }

    /** Campaign-wide budget lines, replaced as a whole. Items, their targets and budget stay untouched. */
    private function saveContent(Campaign $c, array $data): void
    {
        $q = fn () => $c->kebutuhan()->whereNull('linkable_type');
        $old = $q()->get()->keyBy(fn ($b) => $b->kategori . '|' . mb_strtolower(trim($b->nama)));
        $q()->delete();
        foreach (array_values($data['biaya'] ?? []) as $i => $b) {
            $this->addBiaya($c, $b, null, null, $i, $old);
        }
    }

    /** What an approval covers (nama, periode, campaign-wide budget); items may change without a new approval. */
    private function approvalSnapshot(Campaign $c): array
    {
        $c = $c->fresh(['kebutuhan']);

        return [
            'nama' => $c->nama,
            'start' => $c->tanggal_mulai->toDateString(),
            'end' => $c->tanggal_selesai->toDateString(),
            'biaya' => $c->kebutuhan->whereNull('linkable_type')->map(fn ($b) => $b->kategori . '|' . mb_strtolower($b->nama) . '|' . (float) $b->qty . '|' . (float) $b->harga)->sort()->values()->all(),
        ];
    }

    /**
     * Proposal file of the campaign: PDF / Word / Excel / PowerPoint, private (local disk), downloaded only here.
     * Changing it on an approved campaign of an approved program sends the campaign back for approval.
     */
    public function uploadProposal(Request $request, $program, $id)
    {
        $this->authorizeManage();
        $request->validate([
            'proposal' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx|max:20480',
        ], [
            'proposal.mimes' => 'Proposal harus PDF, Word, Excel atau PowerPoint.',
            'proposal.max' => 'Ukuran proposal maksimal 20 MB.',
        ]);

        $reapprove = DB::transaction(function () use ($request, $program, $id) {
            $c = $this->findEditable((int) $program, (int) $id);
            $file = $request->file('proposal');
            $old = $c->proposal_path;
            $c->update([
                'proposal_path' => $file->store('marketing/campaign/proposal', 'local'),
                'proposal_nama' => mb_substr($file->getClientOriginalName(), 0, 255),
                'updated_by' => Auth::id(),
            ]);
            if ($old) {
                Storage::disk('local')->delete($old);
            }

            return $this->afterProposalChange($c, $old ? 'Proposal diganti setelah disetujui.' : 'Proposal ditambahkan setelah disetujui.', 'Proposal diunggah: ' . $c->proposal_nama);
        });

        return response()->json(['success' => true, 'reapprove' => $reapprove]);
    }

    public function deleteProposal($program, $id)
    {
        $this->authorizeManage();
        $reapprove = DB::transaction(function () use ($program, $id) {
            $c = $this->findEditable((int) $program, (int) $id);
            if (!$c->proposal_path) {
                return false;
            }
            Storage::disk('local')->delete($c->proposal_path);
            $c->update(['proposal_path' => null, 'proposal_nama' => null, 'updated_by' => Auth::id()]);

            return $this->afterProposalChange($c, 'Proposal dihapus setelah disetujui.', 'Proposal dihapus');
        });

        return response()->json(['success' => true, 'reapprove' => $reapprove]);
    }

    public function downloadProposal($program, $id)
    {
        $this->authorizeView();
        $c = $this->find((int) $program, (int) $id);
        abort_unless($c->proposal_path && Storage::disk('local')->exists($c->proposal_path), 404, 'Proposal tidak ditemukan.');

        return Storage::disk('local')->download($c->proposal_path, $c->proposal_nama ?: basename($c->proposal_path));
    }

    private function afterProposalChange(Campaign $c, string $reapproveNote, string $plainNote): bool
    {
        if (in_array($c->status, ['disetujui', 'berjalan'], true) && in_array($c->program->status, self::PROGRAM_APPROVED, true)) {
            $from = $c->status;
            $c->update(['status' => 'diajukan', 'approved_by' => null, 'approved_at' => null]);
            $c->logStatus('ubah_perlu_acc', $from, 'diajukan', $reapproveNote);

            return true;
        }
        $c->logStatus('ubah', null, null, $plainNote);

        return false;
    }

    private function findEditable(int $programId, int $id): Campaign
    {
        $c = Campaign::with('program')->where('program_id', $programId)->lockForUpdate()->findOrFail($id);
        abort_if(in_array($c->status, ['selesai', 'batal'], true) || in_array($c->program->status, ['selesai', 'batal'], true), 422,
            'Campaign / program sudah selesai atau batal.');

        return $c;
    }

    /**
     * Add an event / promo / konten to the campaign, or change the targets and budget of one already in it.
     * `baru` creates the event (kode, nama, tanggal, lokasi) or promo (nama, periode) first. No new approval.
     */
    public function itemSave(Request $request, $program, $id)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'type' => ['required', Rule::in(ProgramLink::TYPES)],
            'id' => 'nullable|integer|required_without:baru',
            'baru' => 'nullable|array',
            'baru.nama' => 'required_with:baru|string|max:255',
            'baru.kode_event' => 'nullable|string|max:100',
            'baru.tanggal_mulai' => 'nullable|date',
            'baru.tanggal_selesai' => 'nullable|date|after_or_equal:baru.tanggal_mulai',
            'baru.lokasi' => 'nullable|string|max:255',
            'targets' => 'nullable|array|max:6',
            'targets.*.metrik' => 'required|string',
            'targets.*.target' => 'required|numeric|gt:0|max:999999999999',
        ] + self::biayaRules('biaya'), [
            'baru.nama.required_with' => 'Isi nama.',
            'baru.tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'targets.*.target.gt' => 'Angka ukuran kegiatan harus lebih dari 0.',
            'id.required_without' => 'Pilih item atau buat baru.',
        ] + self::BIAYA_MESSAGES);
        $type = $data['type'];

        $key = DB::transaction(function () use ($program, $id, $data, $type) {
            $c = $this->findEditable((int) $program, (int) $id);
            $p = $c->program;
            $itemId = isset($data['id']) ? (int) $data['id'] : null;

            if (!empty($data['baru'])) {
                $b = $data['baru'];
                if ($type === 'konten') {
                    throw ValidationException::withMessages(['type' => 'Konten baru dibuat di Content Plan.']);
                }
                if ($type === 'event') {
                    $kode = trim((string) ($b['kode_event'] ?? ''));
                    if ($kode === '' || empty($b['tanggal_mulai'])) {
                        throw ValidationException::withMessages([$kode === '' ? 'baru.kode_event' : 'baru.tanggal_mulai' => $kode === '' ? 'Isi kode event (dipakai sebagai kode referral pasien).' : 'Isi tanggal mulai event.']);
                    }
                    if (MarketingEvent::where('kode_event', $kode)->exists()) {
                        throw ValidationException::withMessages(['baru.kode_event' => 'Kode event "' . $kode . '" sudah dipakai.']);
                    }
                    $klinikId = ProgramRealisasi::klinikId($p->brand);
                    $itemId = MarketingEvent::create([
                        'kode_event' => $kode, 'nama_event' => trim($b['nama']), 'tanggal_mulai' => $b['tanggal_mulai'],
                        'tanggal_selesai' => $b['tanggal_selesai'] ?? null, 'lokasi' => $b['lokasi'] ?? null,
                        'klinik_id' => $klinikId, 'status' => 'aktif',
                    ])->id;
                } else {
                    $itemId = Promo::create([
                        'name' => trim($b['nama']), 'start_date' => $b['tanggal_mulai'] ?? null, 'end_date' => $b['tanggal_selesai'] ?? null,
                    ])->id;
                }
            }

            $this->checkItem($p, $type, $itemId, $data['targets'] ?? [],
                $c->targets()->where('linkable_type', $type)->where('linkable_id', $itemId)->pluck('metrik')->all());
            $this->assertItemsFree($c, [['type' => $type, 'id' => $itemId]]);

            $link = ProgramLink::where('linkable_type', $type)->where('linkable_id', $itemId)->first();
            $isNew = !$link || (int) $link->campaign_id !== (int) $c->id;
            if ($link) {
                $link->update(['program_id' => $c->program_id, 'campaign_id' => $c->id]);
            } else {
                ProgramLink::create(['program_id' => $c->program_id, 'campaign_id' => $c->id, 'linkable_type' => $type, 'linkable_id' => $itemId]);
            }

            // this item's targets and budget, replaced (keeping typed-in realisasi / spent)
            $oldT = $c->targets()->where('linkable_type', $type)->where('linkable_id', $itemId)->get()->keyBy('metrik');
            $oldB = $c->kebutuhan()->where('linkable_type', $type)->where('linkable_id', $itemId)->get()->keyBy(fn ($b) => $b->kategori . '|' . mb_strtolower(trim($b->nama)));
            $c->targets()->where('linkable_type', $type)->where('linkable_id', $itemId)->delete();
            $c->kebutuhan()->where('linkable_type', $type)->where('linkable_id', $itemId)->delete();
            foreach (array_values($data['targets'] ?? []) as $i => $t) {
                ProgramTarget::create([
                    'program_id' => $c->program_id, 'campaign_id' => $c->id, 'linkable_type' => $type, 'linkable_id' => $itemId,
                    'metrik' => $t['metrik'], 'target' => $t['target'], 'satuan' => ProgramTarget::METRIK[$t['metrik']][1] ?? null,
                    'realisasi_manual' => optional($oldT->get($t['metrik']))->realisasi_manual, 'urutan' => $i,
                ]);
            }
            foreach (array_values($data['biaya'] ?? []) as $i => $b) {
                $this->addBiaya($c, $b, $type, $itemId, $i, $oldB);
            }

            $nama = self::itemInfo([(object) ['linkable_type' => $type, 'linkable_id' => $itemId]])[$type . '|' . $itemId]['nama'] ?? '';
            $c->logStatus($isNew ? 'tambah_item' : 'ubah_item', null, null, ProgramLink::TYPE_LABEL[$type] . ': ' . $nama);

            return $type . '|' . $itemId;
        });

        return response()->json(['success' => true, 'key' => $key]);
    }

    /** Take an item out of the campaign, with its targets and budget lines. The event / promo itself stays. */
    public function itemDelete($program, $id, string $type, $itemId)
    {
        $this->authorizeManage();
        abort_unless(in_array($type, ProgramLink::TYPES, true), 404);
        DB::transaction(function () use ($program, $id, $type, $itemId) {
            $c = $this->findEditable((int) $program, (int) $id);
            $link = $c->links()->where('linkable_type', $type)->where('linkable_id', (int) $itemId)->firstOrFail();
            $nama = self::itemInfo([$link])[$type . '|' . (int) $itemId]['nama'] ?? '';
            $c->targets()->where('linkable_type', $type)->where('linkable_id', (int) $itemId)->delete();
            $c->kebutuhan()->where('linkable_type', $type)->where('linkable_id', (int) $itemId)->delete();
            $link->delete();
            $c->logStatus('lepas_item', null, null, ProgramLink::TYPE_LABEL[$type] . ': ' . $nama);
        });

        return response()->json(['success' => true]);
    }

    public function store(Request $request, $program)
    {
        $this->authorizeManage();
        $p = Program::findOrFail($program);
        abort_if(in_array($p->status, ['selesai', 'batal'], true), 422, 'Program sudah selesai / batal.');
        $data = $this->validated($request, $p);

        $c = DB::transaction(function () use ($p, $data) {
            $c = Campaign::create([
                'program_id' => $p->id,
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'pic_id' => $data['pic_id'] ?? null,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
            $this->saveContent($c, $data);
            $this->saveKontribusi($c, $p, $data['kontribusi'] ?? []);
            $c->logStatus('buat', null, 'draft');

            return $c;
        });

        return response()->json(['success' => true, 'id' => $c->id, 'perlu_acc_sendiri' => in_array($p->status, self::PROGRAM_APPROVED, true)]);
    }

    public function update(Request $request, $program, $id)
    {
        $this->authorizeManage();
        $p = Program::findOrFail($program);
        abort_if(in_array($p->status, ['selesai', 'batal'], true), 422, 'Program sudah selesai / batal.');
        $data = $this->validated($request, $p);

        $reapprove = DB::transaction(function () use ($p, $id, $data) {
            $c = Campaign::where('program_id', $p->id)->lockForUpdate()->findOrFail($id);
            abort_if(in_array($c->status, ['selesai', 'batal'], true), 422, 'Campaign yang sudah selesai / batal tidak bisa diubah.');

            $before = $this->approvalSnapshot($c);
            $c->fill([
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'pic_id' => $data['pic_id'] ?? null,
                'updated_by' => Auth::id(),
            ])->save();
            $this->saveContent($c, $data);
            if (array_key_exists('kontribusi', $data)) {
                $this->saveKontribusi($c, $p, $data['kontribusi'] ?? []);
            }

            $reapprove = $before != $this->approvalSnapshot($c) && in_array($c->status, ['disetujui', 'berjalan'], true)
                && in_array($p->status, self::PROGRAM_APPROVED, true);
            if ($reapprove) {
                $from = $c->status;
                $c->update(['status' => 'diajukan', 'approved_by' => null, 'approved_at' => null]);
                $c->logStatus('ubah_perlu_acc', $from, 'diajukan', 'Nama / periode / biaya umum berubah setelah disetujui.');
            } else {
                $c->logStatus('ubah');
            }

            return $reapprove;
        });

        return response()->json(['success' => true, 'reapprove' => $reapprove]);
    }

    /** Realisasi typed in (manual targets, money spent per budget line) and evaluasi: no new approval. */
    public function hasil(Request $request, $program, $id)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'evaluasi' => 'nullable|string|max:10000',
            'realisasi' => 'nullable|array',
            'realisasi.*' => 'nullable|numeric|min:0|max:999999999999',
            'terpakai' => 'nullable|array',
            'terpakai.*' => 'nullable|numeric|min:0|max:999999999999',
        ]);
        $c = $this->find((int) $program, (int) $id)->load('targets', 'kebutuhan');
        abort_if($c->status === 'batal', 422, 'Campaign sudah dibatalkan.');
        abort_if($c->status === 'selesai' && $request->has('evaluasi') && !trim((string) ($data['evaluasi'] ?? '')), 422, 'Catatan evaluasi tidak boleh kosong.');

        // each window sends only its own part (capaian, biaya terpakai or evaluasi): leave the rest alone
        $withEval = $request->has('evaluasi');
        DB::transaction(function () use ($c, $data, $withEval) {
            $c->update(($withEval ? ['evaluasi' => Closing::gantiCatatan($c->evaluasi, (string) ($data['evaluasi'] ?? '')) ?: null] : []) + ['updated_by' => Auth::id()]);
            foreach ($c->kebutuhan as $k) {
                if (array_key_exists((string) $k->id, $data['terpakai'] ?? [])) {
                    $v = $data['terpakai'][(string) $k->id];
                    $k->update(['realisasi' => $v === null || $v === '' ? null : $v]);
                }
            }
            foreach ($c->targets as $t) {
                if (!$t->isOtomatis() && array_key_exists((string) $t->id, $data['realisasi'] ?? [])) {
                    $v = $data['realisasi'][(string) $t->id];
                    $t->update(['realisasi_manual' => $v === null || $v === '' ? null : $v]);
                }
            }
            $c->logStatus('hasil');
        });

        return response()->json(['success' => true]);
    }

    public function transition(Request $request, $program, $id, string $action)
    {
        abort_unless(isset(self::TRANSITIONS[$action]), 404);
        [$from, $to, $who, $note] = self::TRANSITIONS[$action];
        abort_unless($who === 'manage' ? $this->canManage() : $this->canApprove(), 403,
            $who === 'approve' ? 'Hanya Manager / Head Manager / CEO yang dapat menyetujui campaign.' : 'Hanya tim Marketing yang dapat melakukan ini.');

        $notes = trim((string) $request->input('notes', ''));
        if ($note === 'required' && $notes === '') {
            return response()->json(['message' => 'Catatan / alasan wajib diisi.', 'errors' => ['notes' => ['Catatan / alasan wajib diisi.']]], 422);
        }

        DB::transaction(function () use ($program, $id, $action, $from, $to, $notes) {
            $c = Campaign::where('program_id', $program)->lockForUpdate()->findOrFail($id);
            $p = $c->program;
            abort_unless(in_array($c->status, $from, true), 422, 'Status campaign sudah berubah (sekarang: ' . $c->status_label . '). Muat ulang halaman.');
            if (in_array($action, ['ajukan', 'setujui', 'tolak', 'mulai'], true) && !in_array($p->status, self::PROGRAM_APPROVED, true)) {
                abort(422, 'Campaign ini ikut disetujui bersama programnya. Ajukan programnya.');
            }
            $old = $c->status;
            $update = ['status' => $to, 'updated_by' => Auth::id()];
            if ($action === 'setujui') {
                $update += ['approved_by' => Auth::id(), 'approved_at' => now()];
            }
            if ($action === 'selesai') {
                $catatan = $notes !== '' ? $notes : Closing::pisah($c->evaluasi)['catatan'];
                abort_if($catatan === '', 422, 'Tulis catatan evaluasi sebelum menyelesaikan campaign.');
                $sum = $this->summary($c);
                $update['evaluasi'] = Closing::gabung(Closing::ringkasan($sum['item_targets'], $sum['anggaran'], $sum['realisasi_biaya'], self::JUDUL_RINGKASAN), $catatan, today()->translatedFormat('j M Y'));
            }
            $c->update($update);
            $c->logStatus($action, $old, $to, $notes ?: null);
        });

        return response()->json(['success' => true]);
    }

    public function destroy($program, $id)
    {
        $this->authorizeManage();
        $c = $this->find((int) $program, (int) $id);
        abort_unless(in_array($c->status, ['draft', 'ditolak', 'batal'], true), 422, 'Hanya campaign Draft / Ditolak / Batal yang bisa dihapus.');
        DB::transaction(function () use ($c) {
            self::release($c);
            $c->delete();
        });

        return response()->json(['success' => true]);
    }

    /** Frees the items, targets and budget lines of a campaign that is removed (soft delete skips the FK cascade). */
    public static function release(Campaign $c): void
    {
        $c->links()->delete();
        $c->targets()->delete();
        $c->kebutuhan()->delete();
    }
}
