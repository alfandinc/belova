<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Models\ERM\Visitation;
use App\Models\ERM\Pasien;
use App\Models\ERM\Dokter;
use App\Models\ERM\Spesialisasi;
use App\Models\ERM\MetodeBayar;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VisitationController extends Controller
{

    /** 422 response when the klinik does not provide this jenis kunjungan (Admin > Klinik Setting > tab Layanan). */
    private function layananError($klinikId, int $jenis)
    {
        $message = \App\Models\ERM\KlinikLayanan::errorFor($klinikId, $jenis);

        return $message ? response()->json(['success' => false, 'message' => $message], 422) : null;
    }

    /** 422 when the patient still lacks data a medical visit needs (e.g. a quick patient from a product purchase). */
    private function dataPasienError($pasienId, int $jenis)
    {
        $pasien = Pasien::find($pasienId);
        $kurang = $pasien ? $pasien->dataKurangPelayanan() : [];

        if (!$kurang) {
            return null;
        }

        $editUrl = $this->pasienEditUrl($pasien);

        return response()->json([
            'success' => false,
            'data_kurang' => $kurang,
            'edit_url' => $editUrl,
            'message' => 'Data pasien belum lengkap (' . implode(', ', $kurang) . '). '
                . ($editUrl ? 'Lengkapi data pasien dulu' : 'Minta bagian Pendaftaran melengkapi data pasien')
                . ' sebelum kunjungan ' . Visitation::typeLabel($jenis) . '.',
        ], 422);
    }

    /**
     * Patient list with the edit modal opened (?edit=RM), or null when the user's roles cannot open
     * that page (e.g. Marketing registering from CRM). Roles are read from the route itself.
     */
    private function pasienEditUrl(Pasien $pasien): ?string
    {
        $route = app('router')->getRoutes()->getByName('erm.pasiens.index');
        $roleMiddleware = collect($route ? $route->gatherMiddleware() : [])
            ->first(fn ($m) => is_string($m) && str_starts_with($m, 'role:'));
        $allowed = $roleMiddleware === null
            || (Auth::check() && Auth::user()->hasAnyRole(explode('|', substr($roleMiddleware, 5))));

        return $allowed ? route('erm.pasiens.index', ['edit' => $pasien->id]) : null;
    }

    public function create()
    {
        $pasiens = Pasien::all();
        return view('erm.visitations.create', compact('pasiens'));
    }

    public function store(Request $request)
    {
        // \Log::info($request->all()); // Tambahkan log ini untuk cek data terkirim
        $request->validate([
            'pasien_id' => 'required|exists:erm_pasiens,id',
            'dokter_id' => 'nullable|exists:erm_dokters,id',
            'spesialisasi_id' => 'nullable|exists:erm_spesialisasis,id', // checked against the dokter + klinik on save
            'tanggal_visitation' => 'required|date',
            // 'waktu_kunjungan' => 'date_format:H:i', // Validasi waktu kunjungan
            'metode_bayar_id' => 'required',
            'klinik_id' => 'required', // Add validation for klinik_id
            'jenis_kunjungan' => 'nullable|integer', // allow caller to specify visit type
        ] + Pasien::referralInputRules(false));

        // Duplicate rule:
        // - clinical visits (Konsultasi, Slimming, Vaksin, MCU) => only ONE visitation of that type per pasien per tanggal per dokter
        // - jenis_kunjungan = 2/3 (Produk/Lab) => allow multiple
        $jenis = (int) ($request->jenis_kunjungan ?? 1);
        if ($layananError = $this->layananError($request->klinik_id, $jenis)) {
            return $layananError;
        }
        if (Visitation::isClinicalType($jenis) && ($dataError = $this->dataPasienError($request->pasien_id, $jenis))) {
            return $dataError;
        }
        if (Visitation::isClinicalType($jenis)) {
            $dokterId = $request->filled('dokter_id') ? $request->dokter_id : null;
            $exists = Visitation::where('pasien_id', $request->pasien_id)
                ->whereDate('tanggal_visitation', $request->tanggal_visitation)
                ->when($dokterId, function ($query, $dokterId) {
                    $query->where('dokter_id', $dokterId);
                }, function ($query) {
                    $query->whereNull('dokter_id');
                })
                ->where('status_kunjungan', '!=', 7)
                ->where(function ($q) use ($jenis) {
                    $q->where('jenis_kunjungan', $jenis);
                    if ($jenis === Visitation::TYPE_KONSULTASI) {
                        $q->orWhereNull('jenis_kunjungan');
                    }
                })
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pasien sudah didaftarkan untuk kunjungan ' . Visitation::typeLabel($jenis) . ' pada tanggal ini dengan dokter yang sama.'
                ], 422);
            }
        }

        // Buat ID custom
        $customId = now()->format('YmdHis') . str_pad(mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT);
        $dokterId = $request->filled('dokter_id') ? $request->dokter_id : null;
        $noAntrian = ((int) $jenis === 1 && $dokterId) ? $request->no_antrian : null;

        $visitation = Visitation::create([
            'id' => $customId, // <-- pastikan kolom 'id' di DB bisa diisi manual (non auto-increment)
            'pasien_id' => $request->pasien_id,
            'dokter_id' => $dokterId,
            'spesialisasi_id' => $dokterId ? $request->spesialisasi_id : null,
            'tanggal_visitation' => $request->tanggal_visitation,
            'waktu_kunjungan' => $request->waktu_kunjungan, // Menyimpan waktu kunjungan
            'no_antrian' => $noAntrian,
            'metode_bayar_id' => $request->metode_bayar_id,
            'jenis_kunjungan' => $jenis,
            'klinik_id' => $request->klinik_id, // Add this line to store klinik_id
            'status_kunjungan' => 0,
            'user_id' => Auth::id(), // Menyimpan ID user yang login
        ] + $this->requestedReferral($request));

        // Generate no_resep and create resep detail
        $noResep = 'RSP' . $customId;
        \App\Models\ERM\ResepDetail::create([
            'visitation_id' => $customId,
            'no_resep' => $noResep,
            'catatan_dokter' => null,
        ]);


        return response()->json([
            'success' => true,
            'message' => 'Kunjungan berhasil disimpan.',
        ]);
    }
    public function storeProduk(Request $request)
    {
        // \Log::info($request->all()); // Tambahkan log ini untuk cek data terkirim
        // Pasien baru (Beli Produk only): the buyer is often known by name only, so a quick patient is made
        // from nama + jenis kelamin; the rest is filled in later (required before a medical visit).
        $pasienBaru = $request->boolean('pasien_baru') && (int) $request->jenis_kunjungan !== Visitation::TYPE_RESELLER;

        $request->validate([
            'pasien_id' => [$pasienBaru ? 'nullable' : 'required', 'exists:erm_pasiens,id'],
            'dokter_id' => 'nullable|exists:erm_dokters,id',
            'tanggal_visitation' => 'required|date',
            'metode_bayar_id' => 'required',
            'klinik_id' => 'required', // Add validation for klinik_id
            // Reseller follows the Beli Produk flow
            'jenis_kunjungan' => ['nullable', Rule::in([Visitation::TYPE_PRODUK, Visitation::TYPE_RESELLER])],
            'nama' => [Rule::requiredIf($pasienBaru), 'nullable', 'string', 'max:255'],
            'gender' => [Rule::requiredIf($pasienBaru), 'nullable', 'in:Laki-laki,Perempuan'],
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:191',
            'force_create_duplicate' => 'nullable|boolean',
        ] + Pasien::referralInputRules(false), [
            'nama.required' => 'Nama pasien baru wajib diisi.',
            'gender.required' => 'Jenis kelamin pasien baru wajib dipilih.',
        ]);

        $jenis = (int) ($request->jenis_kunjungan ?: Visitation::TYPE_PRODUK);
        if ($layananError = $this->layananError($request->klinik_id, $jenis)) {
            return $layananError;
        }

        $noHp = $pasienBaru ? $this->normalizeQuickPhone($request->no_hp) : null;
        if ($pasienBaru && $noHp !== '' && strlen($noHp) < 9) {
            return response()->json(['success' => false, 'message' => 'No HP terlalu pendek. Kosongkan bila belum tahu.'], 422);
        }

        // Same name already registered: the staff picks that patient or confirms a new one
        if ($pasienBaru && !$request->boolean('force_create_duplicate')) {
            $mirip = $this->findPasienNamaMirip((string) $request->nama);
            if ($mirip->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'duplicate' => true,
                    'candidates' => $mirip,
                    'message' => 'Sudah ada pasien dengan nama mirip.',
                ], 409);
            }
        }

        // Source referral of the new patient (the first visit copies it); a follow up needs an existing patient
        $sumber = ['referral_type' => Pasien::REFERRAL_TYPE_WALK_IN, 'referral_detail' => null, 'referralable_type' => null, 'referralable_id' => null];
        if ($pasienBaru && $request->filled('referral_type') && $request->referral_type !== Pasien::REFERRAL_TYPE_FOLLOW_UP) {
            $sumber = Pasien::resolveReferralInput($request->all());
        }

        DB::beginTransaction();

        try {
            $pasienId = $request->pasien_id;
            if ($pasienBaru) {
                $pasienId = $this->createQuickPasien([
                    'nama' => trim((string) $request->nama),
                    'gender' => $request->gender,
                    'no_hp' => $noHp,
                    'alamat' => trim((string) $request->alamat) ?: null,
                ] + $sumber)->id;
            }

            // Buat ID custom
            $customId = now()->format('YmdHis') . str_pad(mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT);
            $dokterId = $request->filled('dokter_id') ? $request->dokter_id : null;

            Visitation::create([
                'id' => $customId, // <-- pastikan kolom 'id' di DB bisa diisi manual (non auto-increment)
                'pasien_id' => $pasienId,
                'dokter_id' => $dokterId,
                'tanggal_visitation' => $request->tanggal_visitation,
                'metode_bayar_id' => $request->metode_bayar_id,
                'klinik_id' => $request->klinik_id, // Add this line to store klinik_id
                'status_kunjungan' => 2,
                'jenis_kunjungan' => $jenis,
                'user_id' => Auth::id(), // Menyimpan ID user yang login
            ] + ($pasienBaru ? [] : $this->requestedReferral($request)));

            // Generate no_resep and create resep detail
            \App\Models\ERM\ResepDetail::create([
                'visitation_id' => $customId,
                'no_resep' => 'RSP' . $customId,
                'catatan_dokter' => null,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error creating produk visitation', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Gagal menyimpan kunjungan.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $pasienBaru
                ? 'Pasien baru (RM ' . $pasienId . ') dan kunjungan berhasil disimpan. Data pasien belum lengkap: lengkapi saat pasien datang lagi.'
                : 'Kunjungan berhasil disimpan.',
            'pasien' => ['id' => $pasienId],
        ]);
    }

    /** Digits only, 08… / 8… become 62…; '' when nothing was given. */
    private function normalizeQuickPhone($value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        if ($digits === '' || str_starts_with($digits, '62')) {
            return substr($digits, 0, 15);
        }

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return substr('62' . $digits, 0, 15);
    }

    /**
     * Patients whose name starts a word with the given name ("Ani" finds "Ani", "Ani Lestari", "Siti Ani",
     * not "Daniel"), exact matches first, for the duplicate warning.
     */
    private function findPasienNamaMirip(string $nama)
    {
        $nama = mb_strtolower(preg_replace('/\s+/', ' ', trim($nama)));
        if (mb_strlen($nama) < 3) {
            return collect();
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $nama);

        return Pasien::query()
            ->select(['id', 'nama', 'tanggal_lahir', 'no_hp', 'alamat'])
            ->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(TRIM(nama)) LIKE ?', [$escaped . '%'])
                    ->orWhereRaw('LOWER(nama) LIKE ?', ['% ' . $escaped . '%']);
            })
            ->orderByRaw('LOWER(TRIM(nama)) = ? DESC', [$nama])
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Pasien $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'tanggal_lahir' => $p->tanggal_lahir ? \Carbon\Carbon::parse($p->tanggal_lahir)->format('d/m/Y') : null,
                'no_hp' => $p->no_hp,
                'alamat' => $p->alamat,
            ]);
    }

    /** New patient from the minimum data (nama + jenis kelamin); no_hp is stored empty when unknown (NOT NULL column). */
    private function createQuickPasien(array $data): Pasien
    {
        $lastPasienId = DB::table('erm_pasiens')
            ->select(DB::raw('MAX(CAST(id AS UNSIGNED)) as max_id'))
            ->lockForUpdate()
            ->value('max_id');

        return Pasien::create([
            'id' => $lastPasienId ? str_pad((int) $lastPasienId + 1, 6, '0', STR_PAD_LEFT) : '000001',
            'identity_document' => Pasien::IDENTITY_DOCUMENT_KTP,
            'identity_number' => null,
            'referral_type' => $data['referral_type'],
            'referral_detail' => $data['referral_detail'],
            'referralable_type' => $data['referralable_type'],
            'referralable_id' => $data['referralable_id'],
            'nama' => $data['nama'],
            'tanggal_lahir' => null,
            'gender' => $data['gender'],
            'alamat' => $data['alamat'],
            'no_hp' => (string) $data['no_hp'],
            'status_pasien' => 'Regular',
            'status_akses' => 'normal',
            'user_id' => Auth::id(),
        ]);
    }
    public function storeLab(Request $request)
    {
        // \Log::info($request->all()); // Tambahkan log ini untuk cek data terkirim
        $request->validate([
            'pasien_id' => 'required|exists:erm_pasiens,id',
            'dokter_id' => 'nullable|exists:erm_dokters,id',
            'tanggal_visitation' => 'required|date',
            'metode_bayar_id' => 'required',
            'klinik_id' => 'required', // Add validation for klinik_id
        ] + Pasien::referralInputRules(false));

        if ($layananError = $this->layananError($request->klinik_id, Visitation::TYPE_LAB)) {
            return $layananError;
        }
        if ($dataError = $this->dataPasienError($request->pasien_id, Visitation::TYPE_LAB)) {
            return $dataError;
        }

        // Buat ID custom
        $customId = now()->format('YmdHis') . str_pad(mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT);
        $dokterId = $request->filled('dokter_id') ? $request->dokter_id : null;

        $visitation = Visitation::create([
            'id' => $customId, // <-- pastikan kolom 'id' di DB bisa diisi manual (non auto-increment)
            'pasien_id' => $request->pasien_id,
            'dokter_id' => $dokterId,
            'tanggal_visitation' => $request->tanggal_visitation,
            // 'no_antrian' => $request->no_antrian,
            'metode_bayar_id' => $request->metode_bayar_id,
            'klinik_id' => $request->klinik_id, // Add this line to store klinik_id
            'status_kunjungan' => 2,
            'jenis_kunjungan' => 3,
            'user_id' => Auth::id(), // Menyimpan ID user yang login
        ] + $this->requestedReferral($request));

        // Generate no_resep and create resep detail
        $noResep = 'RSP' . $customId;
        \App\Models\ERM\ResepDetail::create([
            'visitation_id' => $customId,
            'no_resep' => $noResep,
            'catatan_dokter' => null,
        ]);


        return response()->json([
            'success' => true,
            'message' => 'Kunjungan berhasil disimpan.',
        ]);
    }

    public function storeMarketplace(Request $request)
    {
        $validated = $request->validate([
            'pasien_id' => 'nullable|exists:erm_pasiens,id',
            'dokter_id' => 'nullable|exists:erm_dokters,id',
            'tanggal_visitation' => 'required|date',
            'metode_bayar_id' => 'required',
            'klinik_id' => 'required',
            'force_create_duplicate' => 'nullable|boolean',
            'nama' => [Rule::requiredIf(fn () => !$request->filled('pasien_id')), 'nullable', 'string', 'max:255'],
            'gender' => [Rule::requiredIf(fn () => !$request->filled('pasien_id')), 'nullable', 'in:Laki-laki,Perempuan'],
            'alamat' => [Rule::requiredIf(fn () => !$request->filled('pasien_id')), 'nullable', 'string'],
            'no_hp' => [Rule::requiredIf(fn () => !$request->filled('pasien_id')), 'nullable', 'string', 'max:20'],
            'referral_detail' => [
                Rule::requiredIf(fn () => !$request->filled('pasien_id')),
                'nullable',
                'string',
                Rule::in(Pasien::marketplaceReferralOptions()),
            ],
        ]);

        if ($layananError = $this->layananError($validated['klinik_id'], Visitation::TYPE_MARKETPLACE)) {
            return $layananError;
        }

        $forceCreateDuplicate = (bool) ($validated['force_create_duplicate'] ?? false);

        DB::beginTransaction();

        try {
            if (!empty($validated['pasien_id'])) {
                // Existing patient keeps its source referral; the marketplace goes on the visit.
                $pasien = Pasien::findOrFail($validated['pasien_id']);
            } else {
                $duplicatePasien = $this->findMarketplaceDuplicatePasien(
                    (string) $validated['nama'],
                    (string) $validated['referral_detail']
                );

                if ($duplicatePasien && !$forceCreateDuplicate) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'duplicate' => true,
                        'message' => 'Sudah ada pasien marketplace dengan nama dan referral yang sama.',
                        'pasien' => $this->formatMarketplaceDuplicatePasien($duplicatePasien),
                    ], 409);
                }

                $pasien = $this->createMarketplacePasien($validated);
            }

            $visitation = $this->createMarketplaceVisitation($validated, $pasien->id);

            DB::commit();


            return response()->json([
                'success' => true,
                'message' => 'Kunjungan marketplace berhasil disimpan.',
                'pasien' => [
                    'id' => $pasien->id,
                    'nama' => $pasien->nama,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error creating marketplace visitation', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan kunjungan marketplace.',
            ], 500);
        }
    }

    public function cekAntrian(Request $request)
    {
        $tanggal = $request->tanggal;
        $dokter_id = $request->dokter_id;

        // Get the current max antrian number for the date and doctor
        $max = Visitation::whereDate('tanggal_visitation', $tanggal)
            ->where('dokter_id', $dokter_id)
            ->max('no_antrian');

        // Numbers to skip
        $skip = [3, 5];
        $next = ($max ?? 0) + 1;
        while (in_array($next, $skip)) {
            $next++;
        }

        return response()->json([
            'no_antrian' => $next
        ]);
    }

    public function getDoktersByKlinik($klinikId)
    {
        // // Add logging to see what's happening
        // \Log::info("Finding doctors for klinik_id: " . $klinikId);

        // // First check if any doctors exist with this klinik_id
        // $count = Dokter::where('klinik_id', $klinikId)->count();
        // \Log::info("Number of doctors found: " . $count);

        // Dokter aktif only; ?include= keeps the dokter already chosen on a kunjungan being edited
        $includeId = (int) request('include');
        // The klinik mapping (erm_dokter_kliniks) decides; the old single klinik_id only counts for a dokter
        // without any mapping, so an outdated klinik_id no longer shows the dokter in another klinik.
        $dokters = Dokter::where(function ($q) use ($klinikId) {
                $q->whereHas('kliniks', function ($query) use ($klinikId) {
                        $query->where('erm_klinik.id', $klinikId);
                    })
                    ->orWhere(fn ($legacy) => $legacy->where('klinik_id', $klinikId)->whereDoesntHave('kliniks'));
            })
            ->where(fn ($q) => $q->where('is_active', true)->when($includeId, fn ($q) => $q->orWhere('erm_dokters.id', $includeId)))
            ->with(['spesialisasi', 'user'])
            ->when(Dokter::tracksKlinikSpesialisasi(), fn ($q) => $q->with([
                'klinikSpesialisasis' => fn ($query) => $query->wherePivot('klinik_id', $klinikId),
            ]))
            ->get();

        // Spesialisasi the dokter practises as in this klinik (one or more), not their default one.
        // `spesialisasi` = the first one, `spesialisasis` = all of them (pendaftaran picks one when several).
        $spesialisasis = Spesialisasi::whereIn('id', $dokters->flatMap(fn (Dokter $d) => $d->spesialisasiIdsForKlinik($klinikId))->unique())
            ->get(['id', 'nama'])
            ->keyBy('id');

        $dokters->each(function (Dokter $dokter) use ($klinikId, $spesialisasis) {
            $options = collect($dokter->spesialisasiIdsForKlinik($klinikId))
                ->map(fn ($id) => $spesialisasis->get($id))
                ->filter()
                ->values();
            if ($options->isNotEmpty()) {
                $dokter->setRelation('spesialisasi', $options->first());
            }
            $dokter->setAttribute('spesialisasis', $options);
            $dokter->unsetRelation('klinikSpesialisasis');
        });

        return response()->json($dokters);
    }

    /**
     * Tell Perawat, Pendaftaran, Farmasi and the dokter tujuan about a new rujukan. A failed notification never fails the rujukan.
     */
    private function notifyRujukan(\App\Models\ERM\Rujuk $rujuk)
    {
        try {
            $rujuk->load([
                'pasien:id,nama',
                'dokterPengirim.user:id,name', 'dokterPengirim.spesialisasi:id,nama',
                'dokterTujuan.user:id,name', 'dokterTujuan.spesialisasi:id,nama',
                'visitation:id,tanggal_visitation,klinik_id',
            ]);

            $notif = \App\Support\ErmStaffNotifications::class;
            $pengirim = optional(optional($rujuk->dokterPengirim)->user)->name ?: optional(Auth::user())->name;

            // The tujuan's spesialisasi follows the klinik of the new visit
            $message = implode("\n", [
                'Pasien: ' . $notif::pasienLabel($rujuk->pasien),
                'Dari: ' . $notif::dokterLabel($rujuk->dokterPengirim, optional($rujuk->dokterPengirim)->klinik_id, $pengirim),
                'Ke: ' . $notif::dokterLabel($rujuk->dokterTujuan, optional($rujuk->visitation)->klinik_id),
                'Tanggal kunjungan: ' . $notif::tanggal(optional($rujuk->visitation)->tanggal_visitation),
            ]);
            $title = ($rujuk->jenis_permintaan === 'Konsultasi' ? 'Konsultasi' : 'Rujukan') . ' Baru';

            $rujukan = new \App\Notifications\RujukanNotification($title, $message, $pengirim, $rujuk->id, $rujuk->visitation_id);
            $notif::send($rujukan);
            // The dokter tujuan too (send() already covers one who is also Perawat / Pendaftaran / Farmasi)
            $tujuan = optional($rujuk->dokterTujuan)->user_id ? \App\Models\User::find($rujuk->dokterTujuan->user_id) : null;
            if ($tujuan && $tujuan->id !== Auth::id() && !$tujuan->hasAnyRole($notif::ROLES)) {
                $tujuan->notify($rujukan);
            }
        } catch (\Throwable $e) {
            Log::error('Rujukan notification failed: ' . $e->getMessage(), ['rujuk_id' => $rujuk->id]);
        }
    }

    /**
     * Store visitation and rujuk record for referral (rujuk).
     */
    public function storeRujuk(Request $request)
    {
        $request->validate([
            'pasien_id' => 'required|exists:erm_pasiens,id',
            'dokter_id' => 'required|exists:erm_dokters,id', // dokter tujuan
            // allow dokter_pengirim_id to be nullable: but if present ensure it exists
            'dokter_pengirim_id' => 'nullable|exists:erm_dokters,id',
            'tanggal_visitation' => 'required|date',
            'metode_bayar_id' => 'nullable|exists:erm_metode_bayar,id',
            // asked when the dokter tujuan practises in several klinik, else derived from the dokter
            'klinik_id' => 'nullable|exists:erm_klinik,id',
            'jenis_permintaan' => 'nullable',
            'no_antrian' => 'nullable|integer',
        ]);

        // Duplicate rule for Konsultasi (jenis 1): only ONE visitation per pasien per tanggal
        $exists = Visitation::where('pasien_id', $request->pasien_id)
            ->whereDate('tanggal_visitation', $request->tanggal_visitation)
            ->where('dokter_id', $request->dokter_id)
            ->where('status_kunjungan', '!=', 7)
            ->where(function ($q) {
                $q->where('jenis_kunjungan', 1)
                  ->orWhereNull('jenis_kunjungan');
            })
            ->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pasien sudah didaftarkan untuk kunjungan hari ini dengan dokter yang sama.'
            ], 422);
        }

        // Create visitation similar to store()
        $customId = now()->format('YmdHis') . str_pad(mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT);

        // Determine no_antrian: use provided or compute next available
        $noAntrian = $request->no_antrian;
        if (empty($noAntrian)) {
            $max = Visitation::whereDate('tanggal_visitation', $request->tanggal_visitation)
                ->where('dokter_id', $request->dokter_id)
                ->max('no_antrian');
            $skip = [3,5];
            $next = ($max ?? 0) + 1;
            while (in_array($next, $skip)) {
                $next++;
            }
            $noAntrian = $next;
        }

        // Determine klinik: if request provides klinik_id use it, otherwise derive from dokter
        // (fix typo: use 'klinik_id')
        $klinikId = $request->klinik_id ?? null;
        if (empty($klinikId)) {
            $dokter = Dokter::find($request->dokter_id);
            if ($dokter) {
                $kliniks = $dokter->kliniks()->pluck('erm_klinik.id');
                if ($kliniks->count() > 1) {
                    return response()->json(['success' => false, 'message' => 'Dokter tujuan praktik di beberapa klinik. Pilih kliniknya dulu.'], 422);
                }
                // The mapping decides; the old single klinik_id only counts for a dokter without one
                $klinikId = $kliniks->first() ?? $dokter->klinik_id;
            }
        }

        // Ensure dokter_pengirim_id: if not provided, try to default to the current authenticated user's Dokter record
        $dokterPengirimId = $request->dokter_pengirim_id;
        if (empty($dokterPengirimId)) {
            try {
                $dokterModel = Dokter::where('user_id', Auth::id())->first();
                if ($dokterModel) {
                    $dokterPengirimId = $dokterModel->id;
                }
            } catch (\Exception $e) {
                // ignore and let it be null; Rujuk creation will use whatever value we have
                Log::warning('Unable to auto-resolve dokter_pengirim_id: ' . $e->getMessage());
            }
        }

        // Rujuk / konsultasi: the visit is referred by the dokter pengirim.
        $rujukReferral = $dokterPengirimId
            ? Pasien::resolveReferralInput([
                'referral_type' => Pasien::REFERRAL_TYPE_DOKTER,
                'referral_dokter_id' => $dokterPengirimId,
            ])
            : [];

        // Wrap creation in a transaction to ensure DB integrity and return clear errors
        try {
            DB::beginTransaction();

            $visitation = Visitation::create([
                'id' => $customId,
                'pasien_id' => $request->pasien_id,
                'dokter_id' => $request->dokter_id,
                'tanggal_visitation' => $request->tanggal_visitation,
                'waktu_kunjungan' => $request->waktu_kunjungan ?? null,
                'no_antrian' => $noAntrian,
                'metode_bayar_id' => $request->metode_bayar_id,
                'klinik_id' => $klinikId,
                'status_kunjungan' => 0,
                'jenis_kunjungan' => 1,
                'user_id' => Auth::id(),
            ] + $rujukReferral);

            // create resep detail
            $noResep = 'RSP' . $customId;
            \App\Models\ERM\ResepDetail::create([
                'visitation_id' => $customId,
                'no_resep' => $noResep,
                'catatan_dokter' => null,
            ]);

            // Create rujuk record
            $rujuk = \App\Models\ERM\Rujuk::create([
                'pasien_id' => $request->pasien_id,
                'dokter_pengirim_id' => $dokterPengirimId,
                'dokter_tujuan_id' => $request->dokter_id,
                'jenis_permintaan' => $request->jenis_permintaan,
                'keterangan' => $request->keterangan ?? null,
                'penunjang' => $request->penunjang ?? null,
                'visitation_id' => $customId,
            ]);

            DB::commit();

            $this->notifyRujukan($rujuk);

            return response()->json([
                'success' => true,
                'message' => 'Rujuk and visitation created successfully.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            DB::rollBack();
            Log::warning('Validation failed when creating rujuk', ['error' => $ve->getMessage(), 'request' => $request->all()]);
            throw $ve; // let framework handle returning 422 with errors
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating rujuk/visitation: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Server error while creating rujuk: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Temporary method to generate missing resep detail for existing visitations.
     * Remove after running once.
     */
    public function generateMissingResepDetails()
    {
        $visitations = \App\Models\ERM\Visitation::all();
        $created = 0;
        foreach ($visitations as $visitation) {
            $exists = \App\Models\ERM\ResepDetail::where('visitation_id', $visitation->id)->exists();
            if (!$exists) {
                $noResep = 'RSP' . $visitation->id;
                \App\Models\ERM\ResepDetail::create([
                    'visitation_id' => $visitation->id,
                    'no_resep' => $noResep,
                    'catatan_dokter' => null,
                ]);
                $created++;
            }
        }
        return response()->json([
            'message' => "Created $created missing resep detail records."
        ]);
    }

    /**
     * GET: referral context for the daftar kunjungan modal.
     * First visit => referral is locked to the patient's source referral.
     */
    public function referralContext(Request $request)
    {
        $request->validate(['pasien_id' => 'required|exists:erm_pasiens,id']);

        $pasien = Pasien::with('referralable')->findOrFail($request->pasien_id);
        $referralable = $pasien->referralable;

        $referralableLabel = match (true) {
            $referralable instanceof Pasien => $referralable->nama . ' (RM: ' . $referralable->id . ')',
            $referralable instanceof Dokter => optional($referralable->user)->name ?: 'Dokter ID ' . $referralable->id,
            $referralable instanceof \App\Models\HRD\Employee => $referralable->nama,
            $referralable instanceof \App\Models\Marketing\MarketingEvent => $referralable->nama_event,
            $referralable instanceof \App\Models\Marketing\FollowUp => $pasien->referral_detail ?: 'Follow up #' . $referralable->id,
            default => null,
        };

        $registrarDokter = $this->registrarDokter();

        // CRM follow ups of the last 14 days that have not booked a visit yet (newest first);
        // the modal pre-selects the first one as this visit's referral.
        $followUps = \App\Models\Marketing\FollowUp::with('sales:id,nama')
            ->where('pasien_id', $pasien->id)
            ->where('created_at', '>=', now()->subDays(14)->startOfDay())
            ->where(fn ($q) => $q->whereNull('status_booking')->orWhere('status_booking', '!=', 'Batal'))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('erm_visitations')
                    ->where('erm_visitations.referral_type', Pasien::REFERRAL_TYPE_FOLLOW_UP)
                    ->whereColumn('erm_visitations.referralable_id', DB::raw('CAST(marketing_follow_ups.id AS CHAR)'));
            })
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($followUp) => [
                'id' => $followUp->id,
                'label' => $followUp->created_at->format('d/m/Y')
                    . ($followUp->sales ? ' · ' . $followUp->sales->nama : '')
                    . ($followUp->status_respon ? ' · ' . $followUp->status_respon : ''),
            ]);

        return response()->json([
            'is_first_visit' => !$pasien->visitations()->exists(),
            'source' => [
                'referral_type' => $pasien->referral_type ?: Pasien::REFERRAL_TYPE_WALK_IN,
                'referral_detail' => $pasien->referral_detail,
                'referralable_id' => $pasien->referralable_id,
                'referralable_label' => $referralableLabel,
            ],
            // Logged-in user is a dokter: repeat visits are referred by that dokter (locked in the modal).
            'registrar_dokter' => $registrarDokter ? [
                'id' => $registrarDokter->id,
                'label' => optional($registrarDokter->user)->name ?: 'Dokter ID ' . $registrarDokter->id,
            ] : null,
            'follow_ups' => $followUps,
            // Missing data a medical visit needs (the modal warns, and blocks konsultasi/lab/… until filled)
            'data_kurang' => $pasien->dataKurangPelayanan(),
            'edit_url' => $this->pasienEditUrl($pasien),
        ]);
    }

    /**
     * Visit referral for a new visit. Empty on the patient's first visit (the Visitation creating
     * hook then copies the source referral) and when nothing was picked (hook copies the last visit).
     * A dokter registering a repeat visit always becomes the visit's referral.
     */
    private function requestedReferral(Request $request): array
    {
        if (!$request->filled('pasien_id')) {
            return [];
        }

        if (!Visitation::where('pasien_id', $request->pasien_id)->exists()) {
            return [];
        }

        if ($registrarDokter = $this->registrarDokter()) {
            return Pasien::resolveReferralInput([
                'referral_type' => Pasien::REFERRAL_TYPE_DOKTER,
                'referral_dokter_id' => $registrarDokter->id,
            ]);
        }

        if (!$request->filled('referral_type')) {
            return [];
        }

        return Pasien::resolveReferralInput($request->all());
    }

    /**
     * The dokter record of the logged-in user, if the registrar is a dokter.
     */
    private function registrarDokter(): ?Dokter
    {
        if (!Auth::check()) {
            return null;
        }

        return Dokter::with('user:id,name')->where('user_id', Auth::id())->first();
    }

    private function findMarketplaceDuplicatePasien(string $nama, string $referralDetail): ?Pasien
    {
        return Pasien::query()
            ->where('referral_type', Pasien::REFERRAL_TYPE_MARKETPLACE)
            ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower(trim($nama))])
            ->whereRaw('LOWER(TRIM(referral_detail)) = ?', [strtolower(trim($referralDetail))])
            ->first();
    }

    private function formatMarketplaceDuplicatePasien(Pasien $pasien): array
    {
        return [
            'id' => $pasien->id,
            'nama' => $pasien->nama,
            'no_hp' => $pasien->no_hp,
            'alamat' => $pasien->alamat,
            'referral_detail' => $pasien->referral_detail,
        ];
    }

    private function createMarketplacePasien(array $validated): Pasien
    {
        $lastPasienId = DB::table('erm_pasiens')
            ->select(DB::raw('MAX(CAST(id AS UNSIGNED)) as max_id'))
            ->lockForUpdate()
            ->value('max_id');

        $newPasienId = $lastPasienId ? str_pad((int) $lastPasienId + 1, 6, '0', STR_PAD_LEFT) : '000001';

        return Pasien::create([
            'id' => $newPasienId,
            'identity_document' => Pasien::IDENTITY_DOCUMENT_KTP,
            'identity_number' => null,
            'referral_type' => Pasien::REFERRAL_TYPE_MARKETPLACE,
            'referral_detail' => strtolower(trim((string) $validated['referral_detail'])),
            'referralable_type' => null,
            'referralable_id' => null,
            'nama' => trim((string) $validated['nama']),
            'tanggal_lahir' => null,
            'gender' => $validated['gender'],
            'alamat' => trim((string) $validated['alamat']),
            'no_hp' => trim((string) $validated['no_hp']),
            'status_pasien' => 'Regular',
            'status_akses' => 'normal',
            'user_id' => Auth::id(),
        ]);
    }

    private function createMarketplaceVisitation(array $validated, string $pasienId): Visitation
    {
        $customId = now()->format('YmdHis') . str_pad(mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT);
        $dokterId = !empty($validated['dokter_id']) ? $validated['dokter_id'] : null;
        $referralDetail = !empty($validated['referral_detail']) ? strtolower(trim((string) $validated['referral_detail'])) : null;

        // Without a chosen marketplace, the Visitation creating hook applies the default referral.
        $referral = $referralDetail ? [
            'referral_type' => Pasien::REFERRAL_TYPE_MARKETPLACE,
            'referral_detail' => $referralDetail,
            'referralable_type' => null,
            'referralable_id' => null,
        ] : [];

        $visitation = Visitation::create([
            'id' => $customId,
            'pasien_id' => $pasienId,
            'dokter_id' => $dokterId,
            'tanggal_visitation' => $validated['tanggal_visitation'],
            'waktu_kunjungan' => now()->format('H:i:s'),
            'no_antrian' => null,
            'metode_bayar_id' => $validated['metode_bayar_id'],
            'jenis_kunjungan' => Visitation::TYPE_MARKETPLACE,
            'klinik_id' => $validated['klinik_id'],
            'status_kunjungan' => 2,
            'user_id' => Auth::id(),
        ] + $referral);

        \App\Models\ERM\ResepDetail::create([
            'visitation_id' => $customId,
            'no_resep' => 'RSP' . $customId,
            'catatan_dokter' => null,
        ]);

        return $visitation;
    }
}
