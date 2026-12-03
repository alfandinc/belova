<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\ContentPlan;
use App\Models\Marketing\MarketingEvent;
use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramKebutuhan;
use App\Models\Marketing\ProgramLink;
use App\Models\Marketing\ProgramTarget;
use App\Models\Marketing\Promo;
use App\Support\Marketing\MarketingAccess;
use App\Support\Marketing\ProgramRealisasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Program Marketing: Marketing / Admin make and run programs, Manager / Head Manager / Ceo approve them.
 *
 *   draft ──ajukan──▶ diajukan ──setujui──▶ disetujui ──mulai──▶ berjalan ──selesai──▶ selesai
 *     ▲                  │ tolak (alasan wajib)
 *     └──── ditolak ◀────┘                     (batal from any open status; alasan wajib)
 *
 * Changing nama / unit / periode / kebutuhan / proposal / targets of an approved or running program sends it back
 * to "diajukan". Realisasi (targets, money spent), evaluasi and linked promo / event never need a new approval.
 */
class ProgramController extends Controller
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

    public const ACTION_LABELS = [
        'buat' => 'Membuat program',
        'ubah' => 'Mengubah program',
        'ubah_perlu_acc' => 'Mengubah program (perlu ACC ulang)',
        'ajukan' => 'Mengajukan ke Manager',
        'setujui' => 'Menyetujui',
        'tolak' => 'Menolak',
        'mulai' => 'Memulai program',
        'selesai' => 'Menyelesaikan program',
        'batal' => 'Membatalkan',
        'hasil' => 'Memperbarui hasil / evaluasi',
    ];

    private function user()
    {
        return Auth::user();
    }

    private function canManage(): bool
    {
        return MarketingAccess::isMarketing($this->user());
    }

    private function canApprove(): bool
    {
        return Program::isApprover($this->user());
    }

    private function authorizeView(): void
    {
        abort_unless(Program::isViewer($this->user()), 403, 'Anda tidak punya akses ke Program Marketing.');
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403, 'Hanya tim Marketing yang dapat mengubah program.');
    }

    public function index()
    {
        $this->authorizeView();

        return view('marketing.program.index', [
            'canManage' => $this->canManage(),
            'canApprove' => $this->canApprove(),
            'brands' => RencanaTahunanController::brandsWithColors(),
            'status' => Program::STATUS,
            'tujuan' => Program::TUJUAN,
            'metrik' => array_map(fn ($m) => ['label' => $m[0], 'satuan' => $m[1], 'otomatis' => $m[2]], ProgramTarget::METRIK),
            'users' => MarketingAccess::users(),
            'actionLabels' => self::ACTION_LABELS,
            'kategoriKebutuhan' => ProgramKebutuhan::KATEGORI,
            'sumberPasien' => collect(\App\Models\ERM\Pasien::referralTypes())->mapWithKeys(fn ($t) => [$t => \App\Models\ERM\Pasien::referralTypeLabel($t)])->all(),
        ]);
    }

    /** List of one year (programs overlapping it), with achievement. */
    public function data(Request $request)
    {
        $this->authorizeView();
        $year = max(2020, min(2100, (int) $request->input('year', Carbon::today()->year)));

        $programs = Program::query()
            ->with(['targets', 'links', 'kebutuhan', 'pic:id,name'])
            ->where('tanggal_mulai', '<=', $year . '-12-31')
            ->where('tanggal_selesai', '>=', $year . '-01-01')
            ->orderBy('tanggal_mulai')->orderBy('id')
            ->get();

        // waiting for ACC, whatever the year: the approver's to-do list
        $pending = Program::query()->with(['targets', 'links', 'kebutuhan', 'pic:id,name'])
            ->where('status', 'diajukan')->orderBy('tanggal_mulai')->get();

        return response()->json([
            'data' => $programs->map(fn (Program $p) => $this->summary($p))->values(),
            'pending' => $pending->map(fn (Program $p) => $this->summary($p))->values(),
        ]);
    }

    /** Short shape for lists and the Rencana Tahunan row. */
    public function summary(Program $p): array
    {
        $targets = ProgramRealisasi::targets($p);

        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'tujuan' => $p->tujuan,
            'tujuan_label' => Program::TUJUAN[$p->tujuan] ?? $p->tujuan,
            'brand' => $p->brand,
            'start' => $p->tanggal_mulai->toDateString(),
            'end' => $p->tanggal_selesai->toDateString(),
            'status' => $p->status,
            'status_label' => $p->status_label,
            'pic' => optional($p->pic)->name,
            // anggaran = sum of the needs; terpakai = sum of what was entered as spent (null while nothing is)
            'anggaran' => (float) $p->kebutuhan->sum('subtotal'),
            'kebutuhan_count' => $p->kebutuhan->count(),
            'ada_proposal' => (bool) $p->proposal_path,
            'realisasi_biaya' => $p->kebutuhan->whereNotNull('realisasi')->isEmpty() ? null : (float) $p->kebutuhan->sum('realisasi'),
            'targets' => $targets,
            'capaian' => ProgramRealisasi::capaian($targets),
            'promo_count' => $p->links->where('linkable_type', 'promo')->count(),
            'event_count' => $p->links->where('linkable_type', 'event')->count(),
        ];
    }

    public function show($id)
    {
        $this->authorizeView();
        $p = Program::with(['targets', 'links', 'kebutuhan', 'pic:id,name', 'approver:id,name', 'creator:id,name'])->findOrFail($id);

        $promoIds = $p->links->where('linkable_type', 'promo')->pluck('linkable_id');
        $eventIds = $p->links->where('linkable_type', 'event')->pluck('linkable_id');
        $promos = Promo::whereIn('id', $promoIds)->get(['id', 'name', 'start_date', 'end_date'])
            ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->name, 'periode' => $this->range($r->start_date, $r->end_date)])->values();
        $events = MarketingEvent::whereIn('id', $eventIds)->get(['id', 'nama_event', 'tanggal_mulai', 'tanggal_selesai'])
            ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->nama_event, 'periode' => $this->range($r->tanggal_mulai, $r->tanggal_selesai), 'url' => route('events.show', $r->id)])->values();
        $konten = ContentPlan::where('program_id', $p->id)->orderBy('tanggal_publish')
            ->get(['id', 'judul', 'status', 'tanggal_publish'])
            ->map(fn ($c) => ['id' => $c->id, 'judul' => $c->judul, 'status' => $c->status, 'tanggal' => optional($c->tanggal_publish)->toDateString()])->values();

        $mine = (int) $p->created_by === (int) Auth::id();

        return response()->json($this->summary($p) + [
            'kebutuhan' => $p->kebutuhan->map(fn ($k) => [
                'id' => $k->id, 'kategori' => $k->kategori, 'kategori_label' => ProgramKebutuhan::KATEGORI[$k->kategori] ?? $k->kategori,
                'nama' => $k->nama, 'qty' => $k->qty, 'satuan' => $k->satuan, 'harga' => $k->harga, 'subtotal' => $k->subtotal,
                'realisasi' => $k->realisasi, 'catatan' => $k->catatan,
            ])->values(),
            'proposal' => $p->proposal_path ? ['nama' => $p->proposal_nama, 'url' => route('marketing.program.proposal', $p->id)] : null,
            'evaluasi' => $p->evaluasi,
            'pic_id' => $p->pic_id,
            'approved_by' => optional($p->approver)->name,
            'approved_at' => optional($p->approved_at)->toIso8601String(),
            'created_by' => optional($p->creator)->name,
            'mine' => $mine,
            'target_rows' => $p->targets->map(fn ($t) => [
                'id' => $t->id, 'metrik' => $t->metrik, 'label' => $t->label, 'target' => $t->target, 'satuan' => $t->satuan,
            ])->values(),
            'promos' => $promos,
            'events' => $events,
            'konten' => $konten,
            'riwayat' => $p->timeline(Program::STATUS),
            'actions' => $this->allowedActions($p),
            'editable' => $this->canManage() && !in_array($p->status, ['selesai', 'batal'], true),
        ]);
    }

    private function range($start, $end): string
    {
        $s = $start ? Carbon::parse($start) : null;
        $e = $end ? Carbon::parse($end) : null;
        if ($s && $e) {
            return $s->translatedFormat('d M Y') . ' – ' . $e->translatedFormat('d M Y');
        }

        return $s ? $s->translatedFormat('d M Y') : ($e ? $e->translatedFormat('d M Y') : 'tanpa tanggal');
    }

    private function allowedActions(Program $p): array
    {
        $out = [];
        foreach (self::TRANSITIONS as $action => [$from, , $who, $note]) {
            if (!in_array($p->status, $from, true)) {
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
     * Promo & events to link. Without `q`: the ones around the program period (60 days either side), each
     * flagged when it really overlaps the period. With `q`: a name search over every date.
     */
    public function options(Request $request)
    {
        $this->authorizeView();
        try {
            $start = Carbon::parse($request->input('start', Carbon::today()->startOfYear()->toDateString()))->startOfDay();
            $end = Carbon::parse($request->input('end', Carbon::today()->endOfYear()->toDateString()))->startOfDay();
        } catch (\Throwable $e) {
            $start = Carbon::today()->startOfYear();
            $end = Carbon::today()->endOfYear()->startOfDay();
        }
        $from = $start->copy()->subDays(60);
        $to = $end->copy()->addDays(60);
        $q = trim((string) $request->input('q', ''));

        $overlaps = function ($s, $e) use ($start, $end): bool {
            $s = $s ? Carbon::parse($s)->startOfDay() : null;
            $e = $e ? Carbon::parse($e)->startOfDay() : $s;

            return (!$s || $s->lte($end)) && (!$e || $e->gte($start));
        };

        $promos = Promo::query()->withCount('promoItems')
            ->when($q !== '', fn ($w) => $w->where('name', 'like', '%' . $q . '%'), fn ($w) => $w
                ->where(fn ($x) => $x->whereNull('start_date')->orWhere('start_date', '<=', $to->toDateString()))
                ->where(fn ($x) => $x->whereNull('end_date')->orWhere('end_date', '>=', $from->toDateString())))
            ->orderByDesc('start_date')->limit($q !== '' ? 50 : 300)->get(['id', 'name', 'start_date', 'end_date'])
            ->map(fn ($r) => [
                'id' => $r->id, 'nama' => $r->name, 'periode' => $this->range($r->start_date, $r->end_date),
                'info' => $r->promo_items_count . ' item promo', 'overlap' => $overlaps($r->start_date, $r->end_date),
            ]);
        $events = MarketingEvent::query()->with('klinik:id,nama')
            ->when($q !== '', fn ($w) => $w->where('nama_event', 'like', '%' . $q . '%'), fn ($w) => $w
                ->where('tanggal_mulai', '<=', $to->copy()->endOfDay())
                ->where(fn ($x) => $x->where('tanggal_selesai', '>=', $from)->orWhereNull('tanggal_selesai')))
            ->orderByDesc('tanggal_mulai')->limit($q !== '' ? 50 : 300)->get(['id', 'nama_event', 'tanggal_mulai', 'tanggal_selesai', 'klinik_id', 'lokasi'])
            ->map(fn ($r) => [
                'id' => $r->id, 'nama' => $r->nama_event, 'periode' => $this->range($r->tanggal_mulai, $r->tanggal_selesai),
                'info' => trim(implode(' · ', array_filter([optional($r->klinik)->nama, $r->lokasi]))),
                'overlap' => $overlaps($r->tanggal_mulai, $r->tanggal_selesai),
            ]);

        return response()->json(['promos' => $promos->values(), 'events' => $events->values()]);
    }

    private function validated(Request $request): array
    {
        $brands = array_column(ContentPlanController::brandOptions(), 'value');

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'tujuan' => ['required', Rule::in(array_keys(Program::TUJUAN))],
            'brand' => ['required', Rule::in($brands)],
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'pic_id' => 'nullable|integer|exists:users,id',
            'kebutuhan' => 'nullable|array|max:60',
            'kebutuhan.*.kategori' => ['required', Rule::in(array_keys(ProgramKebutuhan::KATEGORI))],
            'kebutuhan.*.nama' => 'required|string|max:150',
            'kebutuhan.*.qty' => 'required|numeric|gt:0|max:99999999',
            'kebutuhan.*.satuan' => 'nullable|string|max:20',
            'kebutuhan.*.harga' => 'required|numeric|min:0|max:999999999999',
            'kebutuhan.*.catatan' => 'nullable|string|max:255',
            'targets' => 'required|array|min:1|max:15',
            'targets.*.metrik' => ['required', Rule::in(array_keys(ProgramTarget::METRIK))],
            'targets.*.label' => 'nullable|string|max:100|required_if:targets.*.metrik,lainnya,pasien_baru_sumber',
            'targets.*.target' => 'required|numeric|gt:0|max:999999999999',
            'targets.*.satuan' => 'nullable|string|max:20',
            'promo_ids' => 'nullable|array',
            'promo_ids.*' => 'integer|exists:marketing_promos,id',
            'event_ids' => 'nullable|array',
            'event_ids.*' => 'integer|exists:marketing_event,id',
        ], [
            'brand.required' => 'Pilih unit bisnis.',
            'targets.required' => 'Isi minimal satu target.',
            'targets.min' => 'Isi minimal satu target.',
            'targets.*.target.gt' => 'Angka target harus lebih dari 0.',
            'targets.*.label.required_if' => 'Beri nama untuk target "Lainnya" / pilih sumber pasien.',
            'kebutuhan.*.nama.required' => 'Isi nama setiap kebutuhan.',
            'kebutuhan.*.qty.gt' => 'Jumlah kebutuhan harus lebih dari 0.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        // "pasien baru dari sumber" keeps a referral type of the patient record in its label
        foreach ($data['targets'] as $i => $t) {
            if ($t['metrik'] === 'pasien_baru_sumber' && !in_array($t['label'] ?? '', \App\Models\ERM\Pasien::referralTypes(), true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['targets.' . $i . '.label' => 'Pilih sumber pasien untuk target "Pasien baru dari sumber tertentu".']);
            }
        }

        return $data;
    }

    private function saveTargets(Program $p, array $rows): void
    {
        // keep realisasi_manual of a target whose metrik/label stays the same
        $old = $p->targets()->get()->keyBy(fn ($t) => $t->metrik . '|' . mb_strtolower((string) $t->label));
        $p->targets()->delete();
        foreach (array_values($rows) as $i => $r) {
            $key = $r['metrik'] . '|' . mb_strtolower((string) ($r['label'] ?? ''));
            $p->targets()->create([
                'metrik' => $r['metrik'],
                'label' => in_array($r['metrik'], ProgramTarget::WITH_LABEL, true) ? ($r['label'] ?? null) : null,
                'target' => $r['target'],
                'satuan' => ($r['satuan'] ?? null) ?: (ProgramTarget::METRIK[$r['metrik']][1] ?? null),
                'realisasi_manual' => optional($old->get($key))->realisasi_manual,
                'urutan' => $i,
            ]);
        }
    }

    private function saveLinks(Program $p, array $data): void
    {
        foreach (['promo' => 'promo_ids', 'event' => 'event_ids'] as $type => $field) {
            $ids = array_values(array_unique(array_map('intval', $data[$field] ?? [])));
            $p->links()->where('linkable_type', $type)->whereNotIn('linkable_id', $ids ?: [0])->delete();
            foreach ($ids as $id) {
                ProgramLink::firstOrCreate(['program_id' => $p->id, 'linkable_type' => $type, 'linkable_id' => $id]);
            }
        }
    }

    public function store(Request $request)
    {
        $this->authorizeManage();
        $data = $this->validated($request);

        $p = DB::transaction(function () use ($data) {
            $p = Program::create([
                'nama' => $data['nama'],
                'tujuan' => $data['tujuan'],
                'brand' => $data['brand'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'pic_id' => $data['pic_id'] ?? null,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
            $this->saveTargets($p, $data['targets']);
            $this->saveKebutuhan($p, $data['kebutuhan'] ?? []);
            $this->saveLinks($p, $data);
            $p->logStatus('buat', null, 'draft');

            return $p;
        });

        return response()->json(['success' => true, 'id' => $p->id]);
    }

    /** Fields + targets that an approval covers, to know whether an edit needs a new one. */
    private function approvalSnapshot(Program $p): array
    {
        $fields = [];
        foreach (Program::KEY_FIELDS as $f) {
            $v = $p->{$f};
            $fields[$f] = $v instanceof Carbon ? $v->toDateString() : (is_float($v) || is_int($v) ? (float) $v : $v);
        }
        $fields['kebutuhan'] = $p->kebutuhan()->get()->map(fn ($k) => $k->kategori . '|' . mb_strtolower($k->nama) . '|' . (float) $k->qty . '|' . (float) $k->harga)->sort()->values()->all();
        $fields['targets'] = $p->targets()->get()->map(fn ($t) => $t->metrik . '|' . mb_strtolower((string) $t->label) . '|' . (float) $t->target)->sort()->values()->all();

        return $fields;
    }

    public function update(Request $request, $id)
    {
        $this->authorizeManage();
        $data = $this->validated($request);

        $result = DB::transaction(function () use ($id, $data) {
            $p = Program::lockForUpdate()->findOrFail($id);
            abort_if(in_array($p->status, ['selesai', 'batal'], true), 422, 'Program yang sudah selesai / batal tidak bisa diubah.');

            $before = $this->approvalSnapshot($p);
            $p->fill([
                'nama' => $data['nama'],
                'tujuan' => $data['tujuan'],
                'brand' => $data['brand'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'pic_id' => $data['pic_id'] ?? null,
                'updated_by' => Auth::id(),
            ])->save();
            $this->saveTargets($p, $data['targets']);
            $this->saveKebutuhan($p, $data['kebutuhan'] ?? []);
            $this->saveLinks($p, $data);
            $after = $this->approvalSnapshot($p->fresh());

            $reapprove = $before != $after && in_array($p->status, ['disetujui', 'berjalan'], true);
            if ($reapprove) {
                $from = $p->status;
                $p->update(['status' => 'diajukan', 'approved_by' => null, 'approved_at' => null]);
                $p->logStatus('ubah_perlu_acc', $from, 'diajukan', 'Nama / unit / periode / kebutuhan / target berubah setelah disetujui.');
            } else {
                $p->logStatus('ubah');
            }

            return $reapprove;
        });

        return response()->json(['success' => true, 'reapprove' => $result]);
    }

    /** Needs list, replaced as a whole; a need kept with the same kategori + nama keeps what was spent on it. */
    private function saveKebutuhan(Program $p, array $rows): void
    {
        $old = $p->kebutuhan()->get()->keyBy(fn ($k) => $k->kategori . '|' . mb_strtolower(trim($k->nama)));
        $p->kebutuhan()->delete();
        foreach (array_values($rows) as $i => $r) {
            $qty = (float) $r['qty'];
            $harga = (float) $r['harga'];
            $p->kebutuhan()->create([
                'kategori' => $r['kategori'],
                'nama' => trim($r['nama']),
                'qty' => $qty,
                'satuan' => $r['satuan'] ?? null,
                'harga' => $harga,
                'subtotal' => round($qty * $harga, 2),
                'realisasi' => optional($old->get($r['kategori'] . '|' . mb_strtolower(trim($r['nama']))))->realisasi,
                'catatan' => $r['catatan'] ?? null,
                'urutan' => $i,
            ]);
        }
    }

    /** Realisasi (targets typed in, money spent per need) and evaluasi: no new approval needed. */
    public function hasil(Request $request, $id)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'evaluasi' => 'nullable|string|max:10000',
            'realisasi' => 'nullable|array',
            'realisasi.*' => 'nullable|numeric|min:0|max:999999999999',
            'terpakai' => 'nullable|array',
            'terpakai.*' => 'nullable|numeric|min:0|max:999999999999',
        ]);
        $p = Program::with(['targets', 'kebutuhan'])->findOrFail($id);
        abort_if($p->status === 'batal', 422, 'Program sudah dibatalkan.');

        DB::transaction(function () use ($p, $data) {
            $p->update([
                'evaluasi' => $data['evaluasi'] ?? null,
                'updated_by' => Auth::id(),
            ]);
            foreach ($p->kebutuhan as $k) {
                if (array_key_exists((string) $k->id, $data['terpakai'] ?? [])) {
                    $v = $data['terpakai'][(string) $k->id];
                    $k->update(['realisasi' => $v === null || $v === '' ? null : $v]);
                }
            }
            foreach ($p->targets as $t) {
                if (!$t->isOtomatis() && array_key_exists((string) $t->id, $data['realisasi'] ?? [])) {
                    $v = $data['realisasi'][(string) $t->id];
                    $t->update(['realisasi_manual' => $v === null || $v === '' ? null : $v]);
                }
            }
            $p->logStatus('hasil');
        });

        return response()->json(['success' => true]);
    }

    public function transition(Request $request, $id, string $action)
    {
        abort_unless(isset(self::TRANSITIONS[$action]), 404);
        [$from, $to, $who, $note] = self::TRANSITIONS[$action];
        abort_unless($who === 'manage' ? $this->canManage() : $this->canApprove(), 403,
            $who === 'approve' ? 'Hanya Manager / Head Manager / CEO yang dapat menyetujui program.' : 'Hanya tim Marketing yang dapat melakukan ini.');

        $notes = trim((string) $request->input('notes', ''));
        if ($note === 'required' && $notes === '') {
            return response()->json(['message' => 'Catatan / alasan wajib diisi.', 'errors' => ['notes' => ['Catatan / alasan wajib diisi.']]], 422);
        }

        DB::transaction(function () use ($id, $action, $from, $to, $notes) {
            $p = Program::lockForUpdate()->findOrFail($id);
            abort_unless(in_array($p->status, $from, true), 422, 'Status program sudah berubah (sekarang: ' . $p->status_label . '). Muat ulang halaman.');
            if ($action === 'ajukan') {
                abort_if($p->targets()->count() === 0, 422, 'Isi minimal satu target sebelum mengajukan.');
                abort_if($p->kebutuhan()->count() === 0, 422, 'Isi minimal satu kebutuhan (anggaran) sebelum mengajukan.');
            }
            $old = $p->status;
            $update = ['status' => $to, 'updated_by' => Auth::id()];
            if ($action === 'setujui') {
                $update += ['approved_by' => Auth::id(), 'approved_at' => now()];
            }
            if ($action === 'selesai' && $notes !== '' && !$p->evaluasi) {
                $update['evaluasi'] = $notes;
            }
            $p->update($update);
            $p->logStatus($action, $old, $to, $notes ?: null);
        });

        return response()->json(['success' => true]);
    }

    /** Proposal file: PDF / Word / Excel / PowerPoint, kept private (local disk) and only downloadable here. */
    public function uploadProposal(Request $request, $id)
    {
        $this->authorizeManage();
        $request->validate([
            'proposal' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx|max:20480',
        ], [
            'proposal.mimes' => 'Proposal harus PDF, Word, Excel atau PowerPoint.',
            'proposal.max' => 'Ukuran proposal maksimal 20 MB.',
        ]);

        $reapprove = DB::transaction(function () use ($request, $id) {
            $p = Program::lockForUpdate()->findOrFail($id);
            abort_if(in_array($p->status, ['selesai', 'batal'], true), 422, 'Program yang sudah selesai / batal tidak bisa diubah.');
            $file = $request->file('proposal');
            $old = $p->proposal_path;
            $p->update([
                'proposal_path' => $file->store('marketing/program/proposal', 'local'),
                'proposal_nama' => mb_substr($file->getClientOriginalName(), 0, 255),
                'updated_by' => Auth::id(),
            ]);
            if ($old) {
                Storage::disk('local')->delete($old);
            }

            return $this->afterKeyChange($p, $old ? 'Proposal diganti setelah disetujui.' : 'Proposal ditambahkan setelah disetujui.', 'Proposal diunggah: ' . $p->proposal_nama);
        });

        return response()->json(['success' => true, 'reapprove' => $reapprove]);
    }

    public function deleteProposal($id)
    {
        $this->authorizeManage();
        $reapprove = DB::transaction(function () use ($id) {
            $p = Program::lockForUpdate()->findOrFail($id);
            abort_if(in_array($p->status, ['selesai', 'batal'], true), 422, 'Program yang sudah selesai / batal tidak bisa diubah.');
            if (!$p->proposal_path) {
                return false;
            }
            Storage::disk('local')->delete($p->proposal_path);
            $p->update(['proposal_path' => null, 'proposal_nama' => null, 'updated_by' => Auth::id()]);

            return $this->afterKeyChange($p, 'Proposal dihapus setelah disetujui.', 'Proposal dihapus');
        });

        return response()->json(['success' => true, 'reapprove' => $reapprove]);
    }

    public function downloadProposal($id)
    {
        $this->authorizeView();
        $p = Program::findOrFail($id);
        abort_unless($p->proposal_path && Storage::disk('local')->exists($p->proposal_path), 404, 'Proposal tidak ditemukan.');

        return Storage::disk('local')->download($p->proposal_path, $p->proposal_nama ?: basename($p->proposal_path));
    }

    /** An approved / running program whose proposal changed goes back to the approvers. */
    private function afterKeyChange(Program $p, string $reapproveNote, string $plainNote): bool
    {
        if (in_array($p->status, ['disetujui', 'berjalan'], true)) {
            $from = $p->status;
            $p->update(['status' => 'diajukan', 'approved_by' => null, 'approved_at' => null]);
            $p->logStatus('ubah_perlu_acc', $from, 'diajukan', $reapproveNote);

            return true;
        }
        $p->logStatus('ubah', null, null, $plainNote);

        return false;
    }

    public function destroy($id)
    {
        $this->authorizeManage();
        $p = Program::findOrFail($id);
        abort_unless(in_array($p->status, ['draft', 'ditolak', 'batal'], true), 422, 'Hanya program Draft / Ditolak / Batal yang bisa dihapus. Batalkan dulu program yang sedang berjalan.');
        ContentPlan::where('program_id', $p->id)->update(['program_id' => null]);
        $p->delete();

        return response()->json(['success' => true]);
    }
}
