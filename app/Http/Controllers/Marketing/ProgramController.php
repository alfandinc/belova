<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Campaign;
use App\Models\Marketing\Program;
use App\Models\Marketing\ProgramKebutuhan;
use App\Models\Marketing\ProgramTarget;
use App\Support\Marketing\Closing;
use App\Support\Marketing\MarketingAccess;
use App\Support\Marketing\ProgramRealisasi;
use App\Support\Marketing\TargetRollup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Program Marketing: Marketing / Admin make and run programs, Manager / Head Manager / Ceo approve them.
 *
 *   draft ──ajukan──▶ diajukan ──setujui──▶ disetujui ──mulai──▶ berjalan ──selesai──▶ selesai
 *     ▲                  │ tolak (alasan wajib)
 *     └──── ditolak ◀────┘                     (batal from any open status; alasan wajib)
 *
 * Changing nama / unit / periode / kebutuhan / targets of an approved or running program sends it back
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
        'buat' => 'Membuat',
        'ubah' => 'Mengubah',
        'ubah_perlu_acc' => 'Mengubah (perlu approval ulang)',
        'ajukan' => 'Mengajukan ke Manager',
        'setujui' => 'Menyetujui',
        'tolak' => 'Menolak',
        'mulai' => 'Memulai',
        'selesai' => 'Menyelesaikan',
        'batal' => 'Membatalkan',
        'hasil' => 'Mencatat capaian / biaya terpakai / evaluasi',
        'tambah_item' => 'Menambah item',
        'ubah_item' => 'Mengubah item',
        'lepas_item' => 'Melepas item',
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
        abort_unless(Program::isViewer($this->user()), 403, 'Anda tidak punya akses ke Program Kerja.');
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403, 'Hanya tim Marketing yang dapat mengubah program.');
    }

    public function index()
    {
        $this->authorizeView();

        return app(RencanaTahunanController::class)->page('program');
    }

    /** Program form page (stepper): new program. */
    public function create()
    {
        $this->authorizeManage();

        return view('marketing.program.form', $this->viewData() + ['programId' => null]);
    }

    /** Program form page (stepper): edit; the page loads the program as JSON from show(). */
    public function edit($id)
    {
        $this->authorizeManage();
        Program::findOrFail($id);

        return view('marketing.program.form', $this->viewData() + ['programId' => (int) $id]);
    }

    /** Shared data of the list page, the program / campaign pages and their forms (labels, options). */
    public function viewData(): array
    {
        return [
            'canManage' => $this->canManage(),
            'canApprove' => $this->canApprove(),
            'brands' => RencanaTahunanController::brandsWithColors(),
            'status' => Program::STATUS,
            'tujuan' => Program::TUJUAN,
            'metrik' => array_map(fn ($m) => ['label' => $m[0], 'satuan' => $m[1], 'otomatis' => $m[2]], ProgramTarget::METRIK),
            'users' => MarketingAccess::users(),
            'actionLabels' => self::ACTION_LABELS,
            'kategoriKebutuhan' => ProgramKebutuhan::KATEGORI,
            'levelMetrik' => ProgramTarget::LEVEL_METRIK,
            'kpiTujuan' => ProgramTarget::KPI_TUJUAN,
            'kpiInfo' => ProgramTarget::KPI_INFO,
            'persenMetrik' => ProgramTarget::PERSEN,
            'sumberPasien' => collect(\App\Models\ERM\Pasien::referralTypes())->mapWithKeys(fn ($t) => [$t => \App\Models\ERM\Pasien::referralTypeLabel($t)])->all(),
            // item categories per unit bisnis, for the omset KPI: konsultasi / vaksin / slimming only where the klinik provides that layanan
            'kategoriUnit' => collect(RencanaTahunanController::brandsWithColors())->mapWithKeys(function ($b) {
                $off = ($k = ProgramRealisasi::klinikId($b['value'])) ? (\App\Models\ERM\KlinikLayanan::nonaktifMap()[$k] ?? []) : [];
                $needs = ['konsultasi' => \App\Models\ERM\Visitation::TYPE_KONSULTASI, 'vaksin' => \App\Models\ERM\Visitation::TYPE_VAKSIN, 'slimming' => \App\Models\ERM\Visitation::TYPE_SLIMMING];

                return [$b['value'] => collect(\App\Support\Dashboard\Revenue::KATEGORI_ITEM)
                    ->reject(fn ($label, $key) => isset($needs[$key]) && in_array($needs[$key], $off, true))->all()];
            })->all(),
            // older omset rows that kept a layanan (jenis kunjungan) instead of an item category
            'layananLama' => collect(\App\Models\ERM\KlinikLayanan::JENIS)->mapWithKeys(fn ($j) => [$j => \App\Models\ERM\Visitation::typeLabel($j)])->all(),
        ];
    }

    /** List of one year (programs overlapping it), with achievement; ?perlu=1: every program waiting for this user, any year. */
    public function data(Request $request)
    {
        $this->authorizeView();
        $year = max(2020, min(2100, (int) $request->input('year', Carbon::today()->year)));

        $with = ['targets', 'links', 'allKebutuhan', 'campaigns.targets', 'campaigns.kebutuhan', 'pic:id,name'];
        $programs = ($request->boolean('perlu') ? Program::perluTindakan($this->user()) : Program::query()
            ->where('tanggal_mulai', '<=', $year . '-12-31')
            ->where('tanggal_selesai', '>=', $year . '-01-01'))
            ->with($with)
            ->orderBy('tanggal_mulai')->orderBy('id')
            ->get();

        return response()->json([
            'perlu_total' => Program::perluTindakan($this->user())->count(),
            // campaigns still in play, by name: running first, finished last
            'data' => $programs->map(fn (Program $p) => $this->summary($p) + [
                'perlu' => $p->perluAlasan($this->user()),
                'campaign_list' => $p->campaigns->filter(fn (Campaign $c) => $c->isAktif())
                    ->sortBy(fn (Campaign $c) => array_search($c->status, ['berjalan', 'diajukan', 'disetujui', 'draft', 'selesai'], true) . $c->tanggal_mulai->toDateString())
                    ->map(fn (Campaign $c) => ['id' => $c->id, 'nama' => $c->nama, 'status' => $c->status])->values(),
            ])->values(),
        ]);
    }

    /** Short shape for lists and the Rencana Tahunan row. */
    public function summary(Program $p): array
    {
        $targets = ProgramRealisasi::targets($p);
        $p->loadMissing('campaigns.targets', 'campaigns.kebutuhan', 'allKebutuhan');
        $aktif = $p->campaigns->filter(fn (Campaign $c) => $c->isAktif())->pluck('id')->all();
        // budget = program's own lines + lines of campaigns still in play
        $lines = $p->allKebutuhan->filter(fn ($k) => $k->campaign_id === null || in_array($k->campaign_id, $aktif));
        $spent = $lines->whereNotNull('realisasi');
        $coverage = TargetRollup::program(
            $p->targets->map(fn ($t) => ['metrik' => $t->metrik, 'label' => $t->label, 'target' => (float) $t->target])->all(),
            $p->campaigns->map(fn (Campaign $c) => ['status' => $c->status, 'totals' => CampaignController::totals($c)])->all()
        );
        foreach ($coverage as &$row) {
            $row['nama'] = (new ProgramTarget(['metrik' => $row['metrik'], 'label' => $row['label']]))->nama;
            $row['satuan'] = ProgramTarget::METRIK[$row['metrik']][1] ?? null;
            $real = collect($targets)->first(fn ($t) => TargetRollup::key($t['metrik'], $t['label']) === $row['key']);
            $row['satuan'] = $real['satuan'] ?? $row['satuan'];
            $row['realisasi'] = $real['realisasi'] ?? null;
            $row['persen'] = $real['persen'] ?? null;
            $row['catatan'] = $real['catatan'] ?? null;
            $row['id'] = $real['id'] ?? null;
            $row['otomatis'] = $real['otomatis'] ?? true;
        }
        unset($row);

        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'tujuan' => $p->tujuanList(),
            'tujuan_label' => $p->tujuanLabel(),
            'coverage' => $coverage,
            'campaign_count' => count($aktif),
            'brand' => $p->brand,
            'start' => $p->tanggal_mulai->toDateString(),
            'end' => $p->tanggal_selesai->toDateString(),
            'tahun' => $p->tanggal_mulai->year,
            'bulan_mulai' => $p->tanggal_mulai->format('Y-m'),
            'bulan_selesai' => $p->tanggal_selesai->format('Y-m'),
            'periode_label' => self::periodeLabel($p->tanggal_mulai, $p->tanggal_selesai),
            'plafon' => $p->plafon_anggaran === null ? null : (float) $p->plafon_anggaran,
            'status' => $p->status,
            'status_label' => $p->status_label,
            'pic' => optional($p->pic)->name,
            // anggaran = sum of the needs; terpakai = sum of what was entered as spent (null while nothing is)
            'anggaran' => (float) $lines->sum('subtotal'),
            'anggaran_umum' => (float) $lines->whereNull('campaign_id')->sum('subtotal'),
            'kebutuhan_count' => $lines->count(),
            'realisasi_biaya' => $spent->isEmpty() ? null : (float) $spent->sum('realisasi'),
            'targets' => $targets,
            'capaian' => ProgramRealisasi::capaian($targets),
            'promo_count' => $p->links->where('linkable_type', 'promo')->count(),
            'event_count' => $p->links->where('linkable_type', 'event')->count(),
            'konten_count' => $p->links->where('linkable_type', 'konten')->count(),
        ];
    }

    public function show(Request $request, $id)
    {
        $this->authorizeView();
        // a normal visit opens the program page; the page itself fetches the same URL as JSON
        if (!$request->ajax() && !$request->wantsJson()) {
            Program::findOrFail($id);

            return view('marketing.program.show', $this->viewData() + ['programId' => (int) $id]);
        }
        $p = Program::with(['targets', 'links', 'kebutuhan', 'allKebutuhan', 'campaigns.targets', 'campaigns.kebutuhan', 'campaigns.links', 'campaigns.pic:id,name', 'pic:id,name', 'approver:id,name', 'creator:id,name'])->findOrFail($id);
        $cc = app(CampaignController::class);
        // each campaign also carries its cost lines, grouped per event / promo / konten, for the Anggaran ledger
        $info = CampaignController::itemInfo($p->campaigns->flatMap->links);
        $campaigns = $p->campaigns->map(fn (Campaign $c) => $cc->summary($c->setRelation('program', $p)) + ['pos' => $cc->budgetGroups($c, $info), 'hasil' => ($h = CampaignController::hasilKeuangan($c)) ? collect($h)->except('items')->all() : null])->values();

        $mine = (int) $p->created_by === (int) Auth::id();
        $sum = $this->summary($p);

        return response()->json($sum + [
            'ringkasan_closing' => Closing::ringkasan($sum['targets'], $sum['anggaran'], $sum['realisasi_biaya']),
            // campaigns that are still open when the program is closed, with the status they get along with it
            'campaign_closing' => $p->campaigns->filter(fn (Campaign $c) => $c->statusSaatProgramSelesai() !== null)
                ->map(fn (Campaign $c) => ['id' => $c->id, 'nama' => $c->nama, 'status' => $c->status, 'jadi' => $c->statusSaatProgramSelesai()])->values(),
            'evaluasi_bagian' => Closing::pisah($p->evaluasi),
            'kebutuhan' => $p->kebutuhan->map(fn ($k) => [
                'id' => $k->id, 'kategori' => $k->kategori, 'kategori_label' => ProgramKebutuhan::KATEGORI[$k->kategori] ?? $k->kategori,
                'nama' => $k->nama, 'qty' => $k->qty, 'satuan' => $k->satuan, 'harga' => $k->harga, 'subtotal' => $k->subtotal,
                'realisasi' => $k->realisasi, 'catatan' => $k->catatan,
            ])->values(),
            'evaluasi' => $p->evaluasi,
            'pic_id' => $p->pic_id,
            'approved_by' => optional($p->approver)->name,
            'approved_at' => optional($p->approved_at)->toIso8601String(),
            'created_by' => optional($p->creator)->name,
            'mine' => $mine,
            'target_rows' => $p->targets->map(fn ($t) => [
                'id' => $t->id, 'metrik' => $t->metrik, 'label' => $t->label, 'tujuan' => $t->tujuan, 'target' => $t->target, 'satuan' => $t->satuan,
            ])->values(),
            'campaigns' => $campaigns,
            'can_add_campaign' => $this->canManage() && !in_array($p->status, ['selesai', 'batal'], true),
            'riwayat' => $p->timeline(Program::STATUS),
            'actions' => $this->allowedActions($p),
            'editable' => $this->canManage() && !in_array($p->status, ['selesai', 'batal'], true),
        ]);
    }

    /** "Jan – Des 2026", "Mar – Agu 2027", "Nov 2026 – Feb 2027"; one month: "Mar 2027". */
    public static function periodeLabel($start, $end): string
    {
        $s = Carbon::parse($start);
        $e = Carbon::parse($end);
        if ($s->format('Y-m') === $e->format('Y-m')) {
            return $s->translatedFormat('M Y');
        }

        return $s->year === $e->year
            ? $s->translatedFormat('M') . ' – ' . $e->translatedFormat('M Y')
            : $s->translatedFormat('M Y') . ' – ' . $e->translatedFormat('M Y');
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

    private function validated(Request $request): array
    {
        $brands = array_column(ContentPlanController::brandOptions(), 'value');

        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'tujuan' => 'required|array|min:1',
            'tujuan.*' => ['required', 'distinct', Rule::in(array_keys(Program::TUJUAN))],
            'brand' => ['required', Rule::in($brands)],
            'bulan_mulai' => 'required|date_format:Y-m',
            'bulan_selesai' => 'required|date_format:Y-m',
            'plafon_anggaran' => 'nullable|numeric|min:0|max:999999999999',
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
            'targets.*.tujuan' => ['nullable', Rule::in((array) $request->input('tujuan', []))],
        ], [
            'brand.required' => 'Pilih unit bisnis.',
            'tujuan.required' => 'Pilih minimal satu tujuan.',
            'tujuan.min' => 'Pilih minimal satu tujuan.',
            'targets.*.tujuan.in' => 'Tujuan target harus salah satu tujuan program.',
            'targets.required' => 'Isi minimal satu target.',
            'targets.min' => 'Isi minimal satu target.',
            'targets.*.target.gt' => 'Angka target harus lebih dari 0.',
            'targets.*.label.required_if' => 'Beri nama untuk target "Lainnya" / pilih sumber pasien.',
            'kebutuhan.*.nama.required' => 'Isi nama setiap kebutuhan.',
            'kebutuhan.*.qty.gt' => 'Jumlah kebutuhan harus lebih dari 0.',
            'bulan_mulai.required' => 'Pilih bulan mulai program.',
            'bulan_selesai.required' => 'Pilih bulan selesai program.',
        ]);

        // a program runs whole months: first day of the start month to the last day of the end month (at most 24 months)
        $from = Carbon::createFromFormat('!Y-m', $data['bulan_mulai'])->startOfMonth();
        $to = Carbon::createFromFormat('!Y-m', $data['bulan_selesai'])->endOfMonth();
        if ($to->lt($from)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['bulan_selesai' => 'Bulan selesai tidak boleh sebelum bulan mulai.']);
        }
        if ($from->diffInMonths($to) >= 24) {
            throw \Illuminate\Validation\ValidationException::withMessages(['bulan_selesai' => 'Periode program maksimal 24 bulan.']);
        }
        $data['tanggal_mulai'] = $from->toDateString();
        $data['tanggal_selesai'] = $to->toDateString();
        $data['plafon_anggaran'] = isset($data['plafon_anggaran']) && $data['plafon_anggaran'] !== '' ? (float) $data['plafon_anggaran'] : null;

        // "pasien baru dari sumber" keeps a referral type of the patient record in its label
        foreach ($data['targets'] as $i => $t) {
            if ($t['metrik'] === 'pasien_baru_sumber' && !in_array($t['label'] ?? '', \App\Models\ERM\Pasien::referralTypes(), true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['targets.' . $i . '.label' => 'Pilih sumber pasien untuk target "Pasien baru dari sumber tertentu".']);
            }
            $omsetLabel = (string) ($t['label'] ?? '');
            if ($t['metrik'] === 'omset_klinik' && $omsetLabel !== '' && !isset(\App\Support\Dashboard\Revenue::KATEGORI_ITEM[$omsetLabel])
                && !(ctype_digit($omsetLabel) && in_array((int) $omsetLabel, \App\Models\ERM\KlinikLayanan::JENIS, true))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['targets.' . $i . '.label' => 'Kategori item untuk target omset tidak dikenal.']);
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
                'tujuan' => $r['tujuan'] ?? null,
                'target' => $r['target'],
                'satuan' => ($r['satuan'] ?? null) ?: (ProgramTarget::METRIK[$r['metrik']][1] ?? null),
                'realisasi_manual' => optional($old->get($key))->realisasi_manual,
                'urutan' => $i,
            ]);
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
                'plafon_anggaran' => $data['plafon_anggaran'],
                'pic_id' => $data['pic_id'] ?? null,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
            $this->saveTargets($p, $data['targets']);
            $this->saveKebutuhan($p, $data['kebutuhan'] ?? []);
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
            // campaigns still in play must stay inside the (new) program period
            $start = Carbon::parse($data['tanggal_mulai'])->startOfDay();
            $end = Carbon::parse($data['tanggal_selesai'])->startOfDay();
            foreach ($p->campaigns()->whereNotIn('status', Campaign::NON_AKTIF)->get() as $c) {
                if ($c->tanggal_mulai->lt($start) || $c->tanggal_selesai->gt($end)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['bulan_mulai' => 'Campaign "' . $c->nama . '" (' . $this->range($c->tanggal_mulai, $c->tanggal_selesai) . ') di luar periode program yang baru. Ubah atau batalkan campaign itu dulu.']);
                }
            }

            $before = $this->approvalSnapshot($p);
            $p->fill([
                'nama' => $data['nama'],
                'tujuan' => $data['tujuan'],
                'brand' => $data['brand'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'plafon_anggaran' => $data['plafon_anggaran'],
                'pic_id' => $data['pic_id'] ?? null,
                'updated_by' => Auth::id(),
            ])->save();
            $this->saveTargets($p, $data['targets']);
            $this->saveKebutuhan($p, $data['kebutuhan'] ?? []);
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
        $p = Program::with(['targets', 'allKebutuhan', 'campaigns'])->findOrFail($id);
        abort_if($p->status === 'batal', 422, 'Program sudah dibatalkan.');
        abort_if($p->status === 'selesai' && $request->has('evaluasi') && !trim((string) ($data['evaluasi'] ?? '')), 422, 'Catatan evaluasi tidak boleh kosong.');

        // each window sends only its own part (capaian, biaya terpakai or evaluasi): leave the rest alone
        $withEval = $request->has('evaluasi');
        DB::transaction(function () use ($p, $data, $withEval) {
            $p->update(($withEval ? ['evaluasi' => Closing::gantiCatatan($p->evaluasi, (string) ($data['evaluasi'] ?? '')) ?: null] : []) + ['updated_by' => Auth::id()]);
            // spending of the whole program in one window: its general lines and those of its campaigns (not cancelled / rejected ones)
            $campaigns = $p->campaigns->filter(fn (Campaign $c) => $c->isAktif())->keyBy('id');
            $touched = [];
            foreach ($p->allKebutuhan as $k) {
                if (!array_key_exists((string) $k->id, $data['terpakai'] ?? []) || ($k->campaign_id !== null && !$campaigns->has($k->campaign_id))) {
                    continue;
                }
                $v = $data['terpakai'][(string) $k->id];
                $k->realisasi = $v === null || $v === '' ? null : $v;
                if ($k->isDirty('realisasi')) {
                    $k->save();
                    if ($k->campaign_id !== null) {
                        $touched[$k->campaign_id] = true;
                    }
                }
            }
            foreach (array_keys($touched) as $cid) {
                $campaigns[$cid]->logStatus('hasil');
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

        $ikut = $request->boolean('campaign_ikut');
        DB::transaction(function () use ($id, $action, $from, $to, $notes, $ikut) {
            $p = Program::lockForUpdate()->findOrFail($id);
            abort_unless(in_array($p->status, $from, true), 422, 'Status program sudah berubah (sekarang: ' . $p->status_label . '). Muat ulang halaman.');
            if ($action === 'ajukan') {
                abort_if($p->targets()->count() === 0, 422, 'Isi minimal satu target sebelum mengajukan.');
                abort_if($p->allKebutuhan()->count() === 0, 422, 'Isi minimal satu anggaran (di program atau campaign) sebelum mengajukan.');
            }
            $old = $p->status;
            $update = ['status' => $to, 'updated_by' => Auth::id()];
            if ($action === 'setujui') {
                $update += ['approved_by' => Auth::id(), 'approved_at' => now()];
            }
            if ($action === 'selesai') {
                $catatan = $notes !== '' ? $notes : Closing::pisah($p->evaluasi)['catatan'];
                abort_if($catatan === '', 422, 'Tulis catatan evaluasi sebelum menyelesaikan program.');
                $this->closeCampaigns($p, $ikut);
                $sum = $this->summary($p->fresh());
                $update['evaluasi'] = Closing::gabung(Closing::ringkasan($sum['targets'], $sum['anggaran'], $sum['realisasi_biaya']), $catatan, today()->translatedFormat('j M Y'));
            }
            $p->update($update);
            $p->logStatus($action, $old, $to, $notes ?: null);

            // campaigns follow the program: approved with it, started with it (when their own date has come), cancelled with it
            $follow = [
                'mulai' => [['disetujui'], 'berjalan', 'Dimulai bersama program'],
                'setujui' => [['draft', 'diajukan'], 'disetujui', 'Disetujui bersama program'],
                'batal' => [['draft', 'diajukan', 'disetujui', 'ditolak', 'berjalan'], 'batal', 'Program dibatalkan'],
            ][$action] ?? null;
            if ($follow) {
                foreach ($p->campaigns()->whereIn('status', $follow[0])->when($action === 'mulai', fn ($q) => $q->where('tanggal_mulai', '<=', today()->toDateString()))->lockForUpdate()->get() as $c) {
                    $cOld = $c->status;
                    $c->update(['status' => $follow[1], 'updated_by' => Auth::id()]
                        + ($action === 'setujui' ? ['approved_by' => Auth::id(), 'approved_at' => now()] : []));
                    $c->logStatus($action, $cOld, $follow[1], $follow[2]);
                }
            }
        });

        return response()->json(['success' => true]);
    }

    /** Closes the campaigns that are still open along with the program; only when the user agreed to it. */
    private function closeCampaigns(Program $p, bool $ikut): void
    {
        $open = $p->campaigns()->with(['kebutuhan', 'targets', 'links'])->lockForUpdate()->get()
            ->filter(fn (Campaign $c) => $c->statusSaatProgramSelesai() !== null);
        if ($open->isEmpty()) {
            return;
        }
        abort_unless($ikut, 422, 'Masih ada campaign yang belum selesai: ' . $open->pluck('nama')->implode(', ') . '. Selesaikan dulu, atau setujui untuk menutupnya bersama program.');
        $cc = app(CampaignController::class);
        foreach ($open as $c) {
            $from = $c->status;
            $to = $c->statusSaatProgramSelesai();
            $update = ['status' => $to, 'updated_by' => Auth::id()];
            if ($to === 'selesai') {
                $sum = $cc->summary($c->setRelation('program', $p));
                $update['evaluasi'] = Closing::gabung(Closing::ringkasan($sum['item_targets'], $sum['anggaran'], $sum['realisasi_biaya'], CampaignController::JUDUL_RINGKASAN),
                    Closing::pisah($c->evaluasi)['catatan'] ?: 'Diselesaikan bersama program, lihat evaluasi program.', today()->translatedFormat('j M Y'));
            }
            $c->update($update);
            $c->logStatus($to, $from, $to, $to === 'selesai' ? 'Diselesaikan bersama program' : 'Belum berjalan saat program diselesaikan');
        }
    }

    public function destroy($id)
    {
        $this->authorizeManage();
        $p = Program::findOrFail($id);
        abort_unless(in_array($p->status, ['draft', 'ditolak', 'batal'], true), 422, 'Hanya program Draft / Ditolak / Batal yang bisa dihapus. Batalkan dulu program yang sedang berjalan.');
        DB::transaction(function () use ($p) {
            // free the items (one item → one campaign) before the soft delete, which skips FK cascades
            foreach ($p->campaigns as $c) {
                CampaignController::release($c);
                $c->delete();
            }
            $p->links()->delete();
            $p->delete();
        });

        return response()->json(['success' => true]);
    }
}
