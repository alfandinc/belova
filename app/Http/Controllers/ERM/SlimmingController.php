<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Models\ERM\Klinik;
use App\Models\ERM\MultiVisitUsage;
use App\Models\ERM\ResepFarmasi;
use App\Models\ERM\RiwayatTindakan;
use App\Models\ERM\Slimming;
use App\Models\ERM\Tindakan;
use App\Models\ERM\Visitation;
use App\Support\PdfLetterhead;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SlimmingController extends Controller
{
    /** Roles that open Laporan Slimming (also the ERM menu item). */
    public const LAPORAN_ROLES = ['Dokter', 'Perawat', 'Admin', 'Manager', 'Marketing'];

    /** No visit after this many days: the patient shows as "Perlu follow up" in the laporan. */
    public const FOLLOW_UP_DAYS = 30;

    public function create($visitationId)
    {
        $visitation = Visitation::with([
            'pasien.village.district.regency.province',
            'dokter.user',
        ])->findOrFail($visitationId);

        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        // Slimming visit: opens once the perawat's asesmen is done
        if ($blockers = $visitation->pendingServiceSteps()) {
            return view('erm.partials.service-blocked', array_merge(
                ['visitation' => $visitation, 'serviceLabel' => 'Slimming', 'blockers' => $blockers],
                $pasienData,
                $createKunjunganData
            ));
        }

        // Slimming tindakan of every visit of this patient (a 4x package runs over several visits)
        $riwayatTindakanOptions = $this->slimmingRiwayat($visitation->pasien_id);
        $paketQuota = $this->packageQuotas($riwayatTindakanOptions);

        $spesialisasiId = $visitation->resolvedSpesialisasiId();
        if (!$spesialisasiId) {
            $spesialisasiId = \App\Models\ERM\Spesialisasi::where('nama', 'Umum')->value('id');
        }

        $umumId = \App\Models\ERM\Spesialisasi::where('nama', 'Umum')->value('id');
        $availableSlimmingTindakanQuery = Tindakan::query()
            ->where('is_active', true)
            ->where('is_slimming', true);

        if ($umumId) {
            $availableSlimmingTindakanQuery->where(function ($query) use ($spesialisasiId, $umumId) {
                $query->where('spesialis_id', $spesialisasiId)
                    ->orWhere('spesialis_id', $umumId);
            })->orderByRaw(
                "CASE WHEN spesialis_id = ? THEN 0 WHEN spesialis_id = ? THEN 1 ELSE 2 END",
                [$spesialisasiId, $umumId]
            );
        } elseif ($spesialisasiId) {
            $availableSlimmingTindakanQuery->where('spesialis_id', $spesialisasiId)
                ->orderByRaw("CASE WHEN spesialis_id = ? THEN 0 ELSE 1 END", [$spesialisasiId]);
        }

        $availableSlimmingTindakan = $availableSlimmingTindakanQuery
            ->orderBy('nama')
            ->get();

        return view('erm.slimming.create', array_merge([
            'visitation' => $visitation,
            'riwayatTindakanOptions' => $riwayatTindakanOptions,
            'paketQuota' => $paketQuota,
            'availableSlimmingTindakan' => $availableSlimmingTindakan,
            'suplemen' => $this->suplemen($visitation->pasien_id),
            'edukasiSlides' => $this->edukasiSlides(),
        ], $pasienData, $createKunjunganData));
    }

    /** The "Riwayat Tindakan Slimming" list alone, to refresh it after a tindakan is added or cancelled. */
    public function riwayatTindakan($visitationId)
    {
        $visitation = Visitation::findOrFail($visitationId);
        $riwayatTindakanOptions = $this->slimmingRiwayat($visitation->pasien_id);

        return view('erm.slimming.partials.riwayat-list', [
            'visitation' => $visitation,
            'riwayatTindakanOptions' => $riwayatTindakanOptions,
            'paketQuota' => $this->packageQuotas($riwayatTindakanOptions),
        ]);
    }

    /** One measurement per visit: saving again on the same visit updates it. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'visitation_id' => ['required', 'string', 'exists:erm_visitations,id'],
            'usia' => ['nullable', 'integer', 'min:0', 'max:120'],
            'tb' => ['nullable', 'numeric', 'min:50', 'max:250'],
            'bb' => ['nullable', 'numeric', 'min:10', 'max:400'],
            'base_weight' => ['nullable', 'numeric', 'min:10', 'max:400'],
            'base_fat' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'base_visceral_fat' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'base_kcal' => ['nullable', 'numeric', 'min:300', 'max:6000'],
            'base_bmi' => ['nullable', 'numeric', 'min:5', 'max:100'],
            'base_body_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'lingkar_perut' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'lingkar_lengan_kanan' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'lingkar_lengan_kiri' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'lingkar_paha_kanan' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'lingkar_paha_kiri' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'subcutaneous_whole_body' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'subcutaneous_trunk' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'subcutaneous_arms' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'subcutaneous_legs' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skeletal_whole_body' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skeletal_trunk' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skeletal_arms' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'skeletal_legs' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_bb' => ['nullable', 'numeric', 'min:10', 'max:400'],
            'target_tanggal' => ['nullable', 'date'],
        ], [
            'tb.min' => 'Tinggi badan minimal :min cm (isi dalam cm).',
            'tb.max' => 'Tinggi badan maksimal :max cm (isi dalam cm).',
            '*.min' => ':attribute minimal :min.',
            '*.max' => ':attribute maksimal :max.',
        ]);

        $visitation = Visitation::findOrFail($data['visitation_id']);
        if ((int) $visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return redirect()
                ->route('erm.slimming.create', $visitation->id)
                ->withErrors(['visitation_id' => 'Kunjungan ini sudah dibatalkan, data slimming tidak bisa disimpan.']);
        }
        if ($blockers = $visitation->pendingServiceSteps()) {
            return redirect()
                ->route('erm.slimming.create', $visitation->id)
                ->withErrors(['visitation_id' => 'Lengkapi dulu: ' . implode(' dan ', $blockers) . '.']);
        }

        $pasien = $visitation->pasien;
        $usia = $data['usia'] ?? $this->calculateAge($pasien?->tanggal_lahir);
        $baseWeight = $data['base_weight'] ?? $data['bb'] ?? null;
        $baseBmi = $data['base_bmi'] ?? $this->calculateBmi($data['tb'] ?? null, $baseWeight);
        $baseBodyAge = $data['base_body_age'] ?? $usia;

        $values = array_merge($data, [
            'pasien_id' => $visitation->pasien_id,
            'dokter_id' => $visitation->dokter_id,
            'usia' => $usia,
            'base_weight' => $baseWeight,
            'base_bmi' => $baseBmi,
            'base_body_age' => $baseBodyAge,
        ]);

        // Older data may hold several rows for one visit: the newest one is the one that is edited
        $existing = Slimming::where('visitation_id', $visitation->id)->latest('id')->first();
        if ($existing) {
            $existing->update($values);
            $message = 'Data slimming kunjungan ini berhasil diperbarui.';
        } else {
            Slimming::create($values);
            $message = 'Data slimming berhasil disimpan.';
        }

        return redirect()
            ->route('erm.slimming.create', $visitation->id)
            ->with('success', $message);
    }

    public function destroy(Slimming $slimming)
    {
        $visitation = $slimming->visitation;
        if ($visitation && (int) $visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return response()->json(['success' => false, 'message' => 'Kunjungan ini sudah dibatalkan.'], 422);
        }

        $slimming->delete();

        return response()->json(['success' => true, 'message' => 'Data slimming berhasil dihapus.']);
    }

    public function data($visitationId)
    {
        $visitation = Visitation::findOrFail($visitationId);

        $records = Slimming::with(['visitation', 'dokter.user'])
            ->where('pasien_id', $visitation->pasien_id)
            ->get()
            // Newest visit first (created_at breaks ties), so records[i + 1] is the previous measurement
            ->sortByDesc(fn (Slimming $record) => [(string) optional($record->visitation)->tanggal_visitation, (string) $record->created_at, $record->id])
            ->values()
            ->map(fn (Slimming $slimming) => $this->recordPayload($slimming));

        return response()->json(['records' => $records]);
    }

    /**
     * Pemakaian RF / inject of one slimming session. The quota is per paket: every session of a multi-visit
     * package (same multi_visit_usage_id) shares the Total RF / Total Inject of the master tindakan.
     */
    public function updatePemakaian(Request $request, RiwayatTindakan $riwayat)
    {
        $data = $request->validate([
            'rf_used' => ['required', 'integer', 'min:0', 'max:999'],
            'inject_used' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $riwayat->load(['tindakan', 'visitation']);
        if (!$riwayat->tindakan || !$riwayat->tindakan->is_slimming) {
            return response()->json(['success' => false, 'message' => 'Bukan tindakan slimming.'], 422);
        }
        if ($riwayat->visitation && (int) $riwayat->visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return response()->json(['success' => false, 'message' => 'Kunjungan tindakan ini sudah dibatalkan.'], 422);
        }

        return DB::transaction(function () use ($riwayat, $data) {
            $rows = $this->packageRows($riwayat, true);
            $quota = $this->quotaOf($rows);

            foreach (['rf' => 'RF', 'inject' => 'Inject'] as $key => $label) {
                $wanted = (int) $data[$key . '_used'];
                $total = $quota[$key . '_total'];
                $others = $rows->where('id', '!=', $riwayat->id)->sum(fn ($row) => (int) $row->{$key . '_used'});

                if ($wanted > 0 && $total === null) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Total ' . $label . ' paket ini belum diatur di master Tindakan, jadi pemakaian ' . $label . ' belum bisa dicatat.',
                    ], 422);
                }
                if ($total !== null && $others + $wanted > $total) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Melebihi kuota ' . $label . ' paket: sisa ' . max($total - $others, 0) . ' dari ' . $total . '.',
                    ], 422);
                }
            }

            $riwayat->update(['rf_used' => $data['rf_used'], 'inject_used' => $data['inject_used']]);
            $rows = $this->packageRows($riwayat);

            return response()->json([
                'success' => true,
                'message' => 'Pemakaian RF / inject tersimpan.',
                'quota' => $this->quotaOf($rows),
                'package_riwayat_ids' => $rows->pluck('id')->values(),
            ]);
        });
    }

    /** Cetak BIA + meal plan of one slimming record (browser print; formulas in partials/calc-js). */
    public function print(Slimming $slimming)
    {
        $slimming->load(['visitation.pasien', 'visitation.klinik', 'dokter.user']);
        $visitation = $slimming->visitation;
        abort_unless($visitation, 404);

        $patientRecords = Slimming::with('visitation')
            ->where('pasien_id', $slimming->pasien_id)
            ->get()
            ->sortBy(fn (Slimming $record) => [(string) optional($record->visitation)->tanggal_visitation, (string) $record->created_at, $record->id])
            ->values();

        $firstRecord = $patientRecords->first();
        $thisDate = (string) $visitation->tanggal_visitation;
        // The target in force on this measurement: its own, else the latest one set before it
        $targetRecord = $patientRecords
            ->filter(fn (Slimming $record) => ($record->target_bb !== null || $record->target_tanggal !== null)
                && (string) optional($record->visitation)->tanggal_visitation <= $thisDate)
            ->last();

        $pasien = $visitation->pasien;

        return view('erm.slimming.print', [
            'slimming' => $slimming,
            'record' => $this->recordPayload($slimming),
            'firstVisitDate' => $firstRecord && $firstRecord->visitation ? $firstRecord->visitation->tanggal_visitation : null,
            'target' => $targetRecord
                ? ['bb' => $targetRecord->target_bb, 'tanggal' => optional($targetRecord->target_tanggal)->format('Y-m-d')]
                : null,
            'pasien' => $pasien,
            'pasienGender' => strtolower(trim((string) optional($pasien)->gender)),
            'klinikNama' => optional($visitation->klinik)->nama,
        ]);
    }

    /**
     * Rapor program slimming of a patient: progress over all measurements, riwayat tindakan, suplemen, meal plan.
     * A browser-print page (Simpan sebagai PDF) so every number comes from the same calc-js formulas as the screen.
     */
    public function rapor($visitationId)
    {
        $visitation = Visitation::with(['pasien', 'klinik', 'dokter.user'])->findOrFail($visitationId);
        $pasien = $visitation->pasien;
        abort_unless($pasien, 404);

        $records = Slimming::with(['visitation', 'dokter.user'])
            ->where('pasien_id', $pasien->id)
            ->get()
            ->filter(fn (Slimming $record) => $record->visitation
                && (int) $record->visitation->status_kunjungan !== Visitation::STATUS_DIBATALKAN)
            ->sortBy(fn (Slimming $record) => [(string) $record->visitation->tanggal_visitation, (string) $record->created_at, $record->id])
            ->values();

        // Same rule as the screen (activeTarget): a target weight or a target date set by the dokter
        $targetRecord = $records->filter(fn (Slimming $record) => $record->target_bb !== null || $record->target_tanggal !== null)->last();

        // Tindakan oldest first, with the session number inside its package
        $riwayat = $this->slimmingRiwayat($pasien->id);
        $quotas = $this->packageQuotas($riwayat);
        $tindakan = $riwayat->sortBy(fn ($row) => [optional($row->tanggal_tindakan)->format('Y-m-d'), $row->id])->values()
            ->map(function (RiwayatTindakan $row) use ($quotas) {
                $quota = $quotas[$row->id] ?? null;

                return [
                    'tanggal' => optional($row->tanggal_tindakan)->format('Y-m-d'),
                    'nama' => optional($row->tindakan)->nama ?? 'Tindakan Slimming',
                    'sesi' => $quota && $quota['session_total'] ? $quota['session'] . '/' . $quota['session_total'] : null,
                    'rf' => (int) $row->rf_used,
                    'inject' => (int) $row->inject_used,
                    'package_key' => $quota['package_key'] ?? null,
                ];
            });

        // One line per package: sessions done and RF / inject used of the total
        // (single tindakan outside a package are grouped per tindakan: "Slimming 4x, 2x satuan")
        $paket = $riwayat->groupBy(fn ($row) => $row->multi_visit_usage_id ? 'p' . $row->multi_visit_usage_id : 's' . $row->tindakan_id)
            ->map(function (Collection $rows) use ($quotas) {
                $first = $rows->sortBy('id')->first();
                $quota = $quotas[$first->id] ?? [];

                return [
                    'nama' => optional($first->tindakan)->nama ?? 'Tindakan Slimming',
                    'paket' => (bool) $first->multi_visit_usage_id,
                    'sesi' => $rows->count(),
                    'sesi_total' => $quota['session_total'] ?? null,
                    'rf_used' => $quota['rf_used'] ?? null,
                    'rf_total' => $quota['rf_total'] ?? null,
                    'inject_used' => $quota['inject_used'] ?? null,
                    'inject_total' => $quota['inject_total'] ?? null,
                ];
            })->values();

        $kop = PdfLetterhead::forVisitation($visitation);

        return view('erm.slimming.rapor', [
            'visitation' => $visitation,
            'pasien' => $pasien,
            'pasienGender' => strtolower(trim((string) $pasien->gender)),
            'records' => $records->map(fn (Slimming $record) => $this->recordPayload($record))->values(),
            'target' => $targetRecord
                ? ['bb' => $targetRecord->target_bb, 'tanggal' => optional($targetRecord->target_tanggal)->format('Y-m-d')]
                : null,
            'tindakan' => $tindakan,
            'paket' => $paket,
            'suplemen' => $this->suplemen($pasien->id)->take(25)->values(),
            'kop' => [
                'nama' => $kop['nama'],
                'lines' => $kop['lines'],
                'header' => $this->imageDataUri($kop['header']['path'] ?? null),
                'logo' => $this->imageDataUri($kop['logo'] ?? null),
            ],
            'dokterNama' => optional(optional($visitation->dokter)->user)->name,
            'dicetakOleh' => optional(auth()->user())->name,
        ]);
    }

    /** Letterhead JPEGs live outside public/: embedded in the page instead of linked. */
    private function imageDataUri(?string $path): ?string
    {
        if (!$path || !is_file($path) || filesize($path) > 2 * 1024 * 1024) {
            return null;
        }
        $mime = @mime_content_type($path) ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    /** Patients in a slimming program: first and last measurement, weight change, package sessions left. */
    public function laporan(Request $request)
    {
        $klinikId = $request->input('klinik_id');
        $status = $request->input('status');
        $search = trim((string) $request->input('q'));

        $records = Slimming::query()
            ->join('erm_visitations as v', 'v.id', '=', 'erm_slimming.visitation_id')
            ->where('v.status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
            ->when($klinikId, fn ($query) => $query->where('v.klinik_id', $klinikId))
            ->orderBy('v.tanggal_visitation')
            ->orderBy('erm_slimming.created_at')
            ->get([
                'erm_slimming.id', 'erm_slimming.pasien_id', 'erm_slimming.visitation_id', 'erm_slimming.base_weight',
                'erm_slimming.bb', 'erm_slimming.target_bb', 'erm_slimming.tb', 'erm_slimming.base_fat',
                'v.tanggal_visitation', 'v.klinik_id',
            ]);

        $pasiens = \App\Models\ERM\Pasien::whereIn('id', $records->pluck('pasien_id')->filter()->unique())
            ->get(['id', 'nama', 'no_hp'])
            ->keyBy('id');

        // Sessions left on open slimming packages
        $sisaPaket = MultiVisitUsage::whereIn('pasien_id', $pasiens->keys())
            ->whereIn('tindakan_id', Tindakan::where('is_slimming', true)->pluck('id'))
            ->whereColumn('used', '<', 'total')
            ->get()
            ->reject(fn (MultiVisitUsage $usage) => $usage->isVoid())
            ->groupBy('pasien_id')
            ->map(fn (Collection $usages) => $usages->sum(fn ($usage) => $usage->total - $usage->used));

        $today = Carbon::today();
        $rows = $records->groupBy('pasien_id')->map(function (Collection $items, $pasienId) use ($pasiens, $sisaPaket, $today) {
            $weight = fn ($item) => $item->base_weight ?? $item->bb;
            $first = $items->first(fn ($item) => $weight($item) !== null) ?? $items->first();
            $last = $items->last(fn ($item) => $weight($item) !== null) ?? $items->last();
            $lastVisit = Carbon::parse($items->last()->tanggal_visitation);
            $target = $items->last(fn ($item) => $item->target_bb !== null)?->target_bb;
            if ($target === null && $last && $last->tb) {
                $target = round(22 * pow($last->tb / 100, 2), 1);
            }
            $startWeight = $first ? $weight($first) : null;
            $lastWeight = $last ? $weight($last) : null;
            $progress = null;
            if ($startWeight !== null && $lastWeight !== null && $target !== null && $startWeight > $target) {
                $progress = max(0, min(100, round(($startWeight - $lastWeight) / ($startWeight - $target) * 100)));
            }
            $daysSince = $lastVisit->diffInDays($today);

            return [
                'pasien_id' => $pasienId,
                'nama' => optional($pasiens->get($pasienId))->nama ?? '-',
                'no_hp' => optional($pasiens->get($pasienId))->no_hp,
                'first_date' => $items->first()->tanggal_visitation,
                'last_date' => $items->last()->tanggal_visitation,
                'last_visitation_id' => $items->last()->visitation_id,
                'kunjungan' => $items->pluck('visitation_id')->unique()->count(),
                'start_weight' => $startWeight,
                'last_weight' => $lastWeight,
                'change' => $startWeight !== null && $lastWeight !== null ? $lastWeight - $startWeight : null,
                'target' => $target,
                'progress' => $progress,
                'days_since' => $daysSince,
                'perlu_follow_up' => $daysSince > self::FOLLOW_UP_DAYS,
                'sisa_sesi' => (int) ($sisaPaket[$pasienId] ?? 0),
            ];
        })->values();

        if ($search !== '') {
            $rows = $rows->filter(fn ($row) => stripos($row['nama'], $search) !== false || stripos((string) $row['pasien_id'], $search) !== false)->values();
        }
        if ($status === 'aktif') {
            $rows = $rows->where('perlu_follow_up', false)->values();
        } elseif ($status === 'follow_up') {
            $rows = $rows->where('perlu_follow_up', true)->values();
        }

        $rows = $rows->sortByDesc('last_date')->values();

        $summary = [
            'pasien' => $rows->count(),
            'aktif' => $rows->where('perlu_follow_up', false)->count(),
            'follow_up' => $rows->where('perlu_follow_up', true)->count(),
            'total_turun' => round($rows->filter(fn ($row) => $row['change'] !== null && $row['change'] < 0)->sum(fn ($row) => -$row['change']), 1),
            'rata_turun' => round((float) $rows->filter(fn ($row) => $row['change'] !== null)->avg(fn ($row) => -$row['change']), 1),
            'sisa_sesi' => $rows->sum('sisa_sesi'),
        ];

        return view('erm.slimming.laporan', [
            'rows' => $rows,
            'summary' => $summary,
            'kliniks' => Klinik::orderBy('nama')->get(['id', 'nama']),
            'filters' => ['klinik_id' => $klinikId, 'status' => $status, 'q' => $search],
            'followUpDays' => self::FOLLOW_UP_DAYS,
        ]);
    }

    /** Slimming tindakan of every non-cancelled visit of the patient, newest first. */
    private function slimmingRiwayat($pasienId): Collection
    {
        if (!$pasienId) {
            return collect();
        }

        return RiwayatTindakan::with(['tindakan', 'visitation:id,tanggal_visitation,status_kunjungan'])
            ->whereHas('tindakan', fn ($query) => $query->where('is_slimming', true))
            ->whereHas('visitation', fn ($query) => $query->where('pasien_id', $pasienId)
                ->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN))
            ->orderByDesc('tanggal_tindakan')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Quota per riwayat id: the package it belongs to (multi_visit_usage_id, or the riwayat alone), its RF / inject
     * total and use, and which session of the package it is.
     */
    private function packageQuotas(Collection $riwayats): array
    {
        $result = [];
        $riwayats->groupBy(fn ($row) => $row->multi_visit_usage_id ? 'p' . $row->multi_visit_usage_id : 'r' . $row->id)
            ->each(function (Collection $rows) use (&$result) {
                $ordered = $rows->sortBy('id')->values();
                $quota = $this->quotaOf($ordered);
                $sessionTotal = optional($ordered->first()->tindakan)->multi_visit_total;
                foreach ($ordered as $index => $row) {
                    $result[$row->id] = $quota + [
                        'session' => $index + 1,
                        'session_total' => $row->multi_visit_usage_id ? max((int) ($sessionTotal ?: 3), 2) : null,
                        'package_key' => $row->multi_visit_usage_id ? 'p' . $row->multi_visit_usage_id : 'r' . $row->id,
                    ];
                }
            });

        return $result;
    }

    private function packageRows(RiwayatTindakan $riwayat, bool $lock = false): Collection
    {
        $query = RiwayatTindakan::with('tindakan')
            ->when($riwayat->multi_visit_usage_id,
                fn ($q) => $q->where('multi_visit_usage_id', $riwayat->multi_visit_usage_id),
                fn ($q) => $q->whereKey($riwayat->id))
            ->whereHas('visitation', fn ($q) => $q->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN))
            ->orderBy('id');

        return ($lock ? $query->lockForUpdate() : $query)->get();
    }

    /** The package total is the snapshot on its first session, else the master tindakan's current value. */
    private function quotaOf(Collection $rows): array
    {
        $first = $rows->sortBy('id')->first();
        $total = function (string $key) use ($rows, $first) {
            $snapshot = $rows->sortBy('id')->first(fn ($row) => $row->{$key} !== null)?->{$key};
            $value = $snapshot ?? optional(optional($first)->tindakan)->{$key};

            return $value === null ? null : (int) $value;
        };

        return [
            'rf_total' => $total('total_rf'),
            'rf_used' => (int) $rows->sum(fn ($row) => (int) $row->rf_used),
            'inject_total' => $total('total_inject'),
            'inject_used' => (int) $rows->sum(fn ($row) => (int) $row->inject_used),
        ];
    }

    /** Obat/suplemen given by farmasi on the patient's slimming visits (slimming visit type or with a measurement). */
    private function suplemen($pasienId): Collection
    {
        if (!$pasienId) {
            return collect();
        }

        $visitIds = Visitation::where('pasien_id', $pasienId)
            ->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
            ->where(function ($query) use ($pasienId) {
                $query->where('jenis_kunjungan', Visitation::TYPE_SLIMMING)
                    ->orWhereIn('id', Slimming::where('pasien_id', $pasienId)->select('visitation_id'));
            })
            ->pluck('tanggal_visitation', 'id');

        if ($visitIds->isEmpty()) {
            return collect();
        }

        return ResepFarmasi::with('obatAny:id,nama')
            ->whereIn('visitation_id', $visitIds->keys())
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'visitation_id', 'obat_id', 'jumlah', 'aturan_pakai', 'racikan_ke', 'paket_racikan_nama', 'created_at'])
            ->map(fn (ResepFarmasi $resep) => [
                'tanggal' => $visitIds[$resep->visitation_id] ?? null,
                'nama' => optional($resep->obatAny)->nama ?? '-',
                'racikan' => $resep->racikan_ke ? ($resep->paket_racikan_nama ?: 'Racikan ' . $resep->racikan_ke) : null,
                'jumlah' => $resep->jumlah,
                'aturan_pakai' => $resep->aturan_pakai,
            ]);
    }

    /**
     * Slides of the diet education deck (public/img/edukasi/slimming/slide-NN.jpg, rendered from the doctor's PDF).
     * Replacing or adding slides is only a matter of files in that folder.
     */
    private function edukasiSlides(): array
    {
        $files = array_filter(
            glob(public_path('img/edukasi/slimming/*')) ?: [],
            fn ($file) => in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
        );
        natsort($files);

        return array_values(array_map(
            fn ($file) => asset('img/edukasi/slimming/' . basename($file)) . '?v=' . filemtime($file),
            $files
        ));
    }

    private function recordPayload(Slimming $slimming): array
    {
        return [
            'id' => $slimming->id,
            'visitation_id' => $slimming->visitation_id,
            'visitation_date' => $slimming->visitation->tanggal_visitation ?? '-',
            'dokter_name' => $slimming->dokter && $slimming->dokter->user
                ? ($slimming->dokter->user->name ?? $slimming->dokter_id)
                : ($slimming->dokter_id ?? '-'),
            'usia' => $slimming->usia,
            'tb' => $slimming->tb,
            'bb' => $slimming->bb,
            'base_weight' => $slimming->base_weight,
            'base_kcal' => $slimming->base_kcal,
            'base_bmi' => $slimming->base_bmi,
            'base_fat' => $slimming->base_fat,
            'base_visceral_fat' => $slimming->base_visceral_fat,
            'base_body_age' => $slimming->base_body_age,
            'lingkar_perut' => $slimming->lingkar_perut,
            'lingkar_lengan_kanan' => $slimming->lingkar_lengan_kanan,
            'lingkar_lengan_kiri' => $slimming->lingkar_lengan_kiri,
            'lingkar_paha_kanan' => $slimming->lingkar_paha_kanan,
            'lingkar_paha_kiri' => $slimming->lingkar_paha_kiri,
            'subcutaneous_whole_body' => $slimming->subcutaneous_whole_body,
            'subcutaneous_trunk' => $slimming->subcutaneous_trunk,
            'subcutaneous_arms' => $slimming->subcutaneous_arms,
            'subcutaneous_legs' => $slimming->subcutaneous_legs,
            'skeletal_whole_body' => $slimming->skeletal_whole_body,
            'skeletal_trunk' => $slimming->skeletal_trunk,
            'skeletal_arms' => $slimming->skeletal_arms,
            'skeletal_legs' => $slimming->skeletal_legs,
            'target_bb' => $slimming->target_bb,
            'target_tanggal' => optional($slimming->target_tanggal)->format('Y-m-d'),
            'created_at' => optional($slimming->created_at)->format('d/m/Y H:i'),
        ];
    }

    private function calculateBmi($heightCm, $weightKg): ?float
    {
        if (!is_numeric($heightCm) || !is_numeric($weightKg) || $heightCm <= 0 || $weightKg <= 0) {
            return null;
        }

        $heightMeters = $heightCm / 100;

        if ($heightMeters <= 0) {
            return null;
        }

        return round($weightKg / ($heightMeters * $heightMeters), 2);
    }

    private function calculateAge($birthDate): ?int
    {
        if (empty($birthDate)) {
            return null;
        }

        try {
            return Carbon::parse($birthDate)->age;
        } catch (\Throwable $exception) {
            return null;
        }
    }
}
