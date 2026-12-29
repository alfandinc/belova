<?php

namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Visitation extends Model
{

    public const TYPE_KONSULTASI = 1;
    public const TYPE_PRODUK = 2;
    public const TYPE_LAB = 3;
    public const TYPE_EVENT = 4;
    public const TYPE_MARKETPLACE = 5;
    // Same flow as Beli Produk (buy, straight to farmasi), for resellers
    public const TYPE_RESELLER = 6;
    // Service visits with their own ERM page (shortcut on Rawat Jalan)
    public const TYPE_SLIMMING = 7;
    public const TYPE_VAKSIN = 8;
    public const TYPE_MCU = 9;

    // Visits examined by perawat + dokter (asesmen, CPPT). Other types are transactions (produk, lab, ...)
    public const CLINICAL_TYPES = [self::TYPE_KONSULTASI, self::TYPE_SLIMMING, self::TYPE_VAKSIN, self::TYPE_MCU];

    public const STATUS_DIBATALKAN = 7;

    // Badge colour per type (Rawat Jalan list + filter chips)
    public const TYPE_COLORS = [
        self::TYPE_KONSULTASI => '#1d63ed',
        self::TYPE_PRODUK => '#d39e00',
        self::TYPE_LAB => '#0aa2c0',
        self::TYPE_EVENT => '#e83e8c',
        self::TYPE_MARKETPLACE => '#343a40',
        self::TYPE_RESELLER => '#fd7e14',
        self::TYPE_SLIMMING => '#20a374',
        self::TYPE_VAKSIN => '#6f42c1',
        self::TYPE_MCU => '#c0392b',
    ];

    /**
     * Rawat Jalan jenis filter chips: key => [label, types]. '' = every type.
     *
     * @return array<string, array{label: string, types: int[]}>
     */
    public static function rawatJalanFilters(): array
    {
        return [
            '' => ['label' => 'Semua', 'types' => []],
            'klinis' => ['label' => 'Klinis', 'types' => self::CLINICAL_TYPES],
            '1' => ['label' => 'Konsultasi', 'types' => [self::TYPE_KONSULTASI]],
            '7' => ['label' => 'Slimming', 'types' => [self::TYPE_SLIMMING]],
            '8' => ['label' => 'Vaksin', 'types' => [self::TYPE_VAKSIN]],
            '9' => ['label' => 'MCU', 'types' => [self::TYPE_MCU]],
            'produk' => ['label' => 'Produk & Reseller', 'types' => [self::TYPE_PRODUK, self::TYPE_RESELLER]],
            '5' => ['label' => 'Marketplace', 'types' => [self::TYPE_MARKETPLACE]],
            '3' => ['label' => 'Lab', 'types' => [self::TYPE_LAB]],
            '4' => ['label' => 'Event', 'types' => [self::TYPE_EVENT]],
        ];
    }

    public static function isClinicalType($type): bool
    {
        return in_array((int) $type, self::CLINICAL_TYPES, true);
    }

    /**
     * Progress (0 belum datang, 1 menunggu dokter, 2 selesai) only moves forward; a cancelled visit stays cancelled.
     */
    public static function advanceStatus($current, int $target): int
    {
        $current = (int) $current;

        return $current === self::STATUS_DIBATALKAN ? $current : max($current, $target);
    }

    /**
     * Stops saving a rekam medis dokumen (asesmen / CPPT) by a role that does not write it, or on a cancelled visit:
     * saving there would also finish the visit and add the konsultasi to its bill.
     *
     * @param string[] $roles
     */
    public function pastikanBolehDiisi(array $roles, string $dokumen): void
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        abort_unless($user && $user->hasAnyRole($roles), 403, "Anda tidak punya akses untuk menyimpan {$dokumen}.");

        if ((int) $this->status_kunjungan === self::STATUS_DIBATALKAN) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'visitation_id' => "Kunjungan ini sudah dibatalkan, jadi {$dokumen} tidak bisa disimpan. Pulihkan dulu kunjungannya di Rawat Jalan, lalu simpan lagi.",
            ]);
        }
    }

    /** Same refusal for services written on a visit (resep, tindakan, lab, radiologi): they would land on a cancelled bill. */
    public static function pastikanTidakDibatalkan($visitationId, string $layanan): void
    {
        if ((int) self::whereKey($visitationId)->value('status_kunjungan') === self::STATUS_DIBATALKAN) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'visitation_id' => "Kunjungan ini sudah dibatalkan, jadi {$layanan} tidak bisa diubah. Pulihkan dulu kunjungannya di Rawat Jalan.",
            ]);
        }
    }

    /** The dokter examines on the visit day: asesmen dokter / CPPT dokter of a later visit is refused (it would finish it). */
    public function pastikanSudahHarinya(string $dokumen): void
    {
        $tanggal = \Carbon\Carbon::parse($this->tanggal_visitation);
        if ($tanggal->toDateString() > now()->toDateString()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'visitation_id' => 'Kunjungan ini baru tanggal ' . $tanggal->format('d/m/Y') . ", jadi {$dokumen} belum bisa disimpan.",
            ]);
        }
    }

    /**
     * SQL condition: the dokter's rekam medis of the visit exists, i.e. an asesmen dokter (the form of the spesialisasi)
     * or a CPPT written by a Dokter. An asesmen penunjang alone does not count: adding a tindakan makes one, with only
     * its diagnosa (TindakanController@syncKategoriIcd10ToAsesmenPenunjang); from the form it has a rencana tindak lanjut.
     */
    public static function rekamMedisDokterSql(string $alias = 'erm_visitations'): string
    {
        $form = '';
        foreach (['dalam', 'umum', 'estetika', 'anak', 'saraf', 'gigi', 'tht'] as $i => $jenis) {
            $form .= "EXISTS (SELECT 1 FROM erm_asesmen_{$jenis} rm_f{$i} WHERE rm_f{$i}.visitation_id = {$alias}.id) OR ";
        }

        return "({$form}EXISTS (SELECT 1 FROM erm_asesmen_penunjang rm_ap WHERE rm_ap.visitation_id = {$alias}.id AND rm_ap.rtl IS NOT NULL)"
            . " OR EXISTS (SELECT 1 FROM erm_cppt rm_c JOIN model_has_roles rm_mr ON rm_mr.model_id = rm_c.user_id"
            . " AND rm_mr.model_type = " . \Illuminate\Support\Facades\DB::getPdo()->quote(\App\Models\User::class)
            . " JOIN roles rm_r ON rm_r.id = rm_mr.role_id AND rm_r.name = 'Dokter' WHERE rm_c.visitation_id = {$alias}.id))";
    }

    /** SQL condition: a biaya konsultasi (also a Rp 0 one) is on the visit's bill. */
    public static function konsultasiDitagihSql(string $alias = 'erm_visitations'): string
    {
        return "EXISTS (SELECT 1 FROM finance_billing kd_b WHERE kd_b.visitation_id = {$alias}.id"
            . " AND kd_b.billable_type = " . \Illuminate\Support\Facades\DB::getPdo()->quote(Konsultasi::class)
            . " AND kd_b.deleted_at IS NULL)";
    }

    private function memenuhi(string $sql): bool
    {
        return \Illuminate\Support\Facades\DB::table('erm_visitations as v')->where('v.id', $this->id)->whereRaw($sql)->exists();
    }

    public function rekamMedisDokterAda(): bool
    {
        return $this->memenuhi(self::rekamMedisDokterSql('v'));
    }

    /** The perawat finished this visit without the dokter ("Lewati Asesmen Dokter"). */
    public function dokterDilewati(): bool
    {
        return $this->memenuhi(self::dokterDilewatiSql('v'));
    }

    /**
     * Who may pick the biaya konsultasi in the CPPT: Dokter / Admin always; a Perawat until the dokter decided
     * (rekam medis written and a biaya on the bill); the other roles write their CPPT without it.
     */
    public function bolehPilihKonsultasi($user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->hasAnyRole(['Dokter', 'Admin'])) {
            return true;
        }

        return $user->hasRole('Perawat')
            && !$this->memenuhi('(' . self::rekamMedisDokterSql('v') . ' AND ' . self::konsultasiDitagihSql('v') . ')');
    }

    /**
     * SQL text of what the dokter still has to fill on a visit that is already done ("rekam medis dan biaya konsultasi"),
     * '' when nothing: the warning icon in Rawat Jalan, Billing and E-Resep. The biaya konsultasi counts only while the
     * kasir has not processed the payment, and in the lists only for the last 30 days (visits from before the billing
     * module have no bill at all). Visits without a dokter ("Lewati Asesmen Dokter") and non-clinical visits never miss
     * anything.
     */
    public static function kurangDariDokterSql(string $alias = 'erm_visitations', bool $semuaTanggal = false): string
    {
        $lama = $semuaTanggal ? '' : " OR {$alias}.tanggal_visitation < '" . now()->subDays(30)->toDateString() . "'";

        return "(CASE WHEN {$alias}.status_kunjungan = 2 AND {$alias}.jenis_kunjungan IN (" . implode(',', self::CLINICAL_TYPES) . ")"
            . " AND NOT " . self::dokterDilewatiSql($alias)
            . " THEN CONCAT_WS(' dan ', IF(" . self::rekamMedisDokterSql($alias) . ", NULL, 'rekam medis'),"
            . " IF(" . self::konsultasiDitagihSql($alias) . " OR " . \App\Services\ERM\AlurPelayanan::transactedSql($alias) . $lama . ", NULL, 'biaya konsultasi'))"
            . " ELSE '' END)";
    }

    /** kurangDariDokterSql() of several visits: [visitation id => text], only the ones that miss something. */
    public static function kurangDariDokter(array $visitationIds, bool $semuaTanggal = false): array
    {
        return !$visitationIds ? [] : \Illuminate\Support\Facades\DB::table('erm_visitations as v')
            ->whereIn('v.id', $visitationIds)
            ->select('v.id')->selectRaw(self::kurangDariDokterSql('v', $semuaTanggal) . ' as kurang')
            ->pluck('kurang', 'id')->filter()->all();
    }

    /**
     * A Dokter saved a resep or tindakan: the visit is done, also when the asesmen / CPPT is not saved yet, so farmasi
     * and kasir see it (kurangDariDokter() marks what is still missing). Not for a visit of a later date.
     * masuk_ruangan_at is filled when the perawat did not press Masuk: it tells this visit from a "Lewati" one.
     */
    public static function selesaiKarenaLayananDokter($visitationId): void
    {
        if (!\Illuminate\Support\Facades\Auth::user()?->hasRole('Dokter')) {
            return;
        }
        $visitation = self::find($visitationId);
        if (!$visitation || !self::isClinicalType($visitation->jenis_kunjungan)
            || (int) $visitation->status_kunjungan === self::STATUS_DIBATALKAN
            || \Carbon\Carbon::parse($visitation->tanggal_visitation)->toDateString() > now()->toDateString()) {
            return;
        }

        $visitation->status_kunjungan = self::advanceStatus($visitation->status_kunjungan, 2);
        if (self::tracksMasukRuangan() && !$visitation->masuk_ruangan_at) {
            $visitation->masuk_ruangan_at = now();
        }
        if ($visitation->isDirty()) {
            $visitation->save();
        }
    }

    /**
     * Another active visit of the pasien with the same dokter, tanggal and jenis (the rule of the registration).
     * Only clinical visits: produk, lab, ... may come more than once a day.
     */
    public function adaKunjunganSama(): bool
    {
        $jenis = (int) ($this->jenis_kunjungan ?: self::TYPE_KONSULTASI);
        if (!self::isClinicalType($jenis) || !$this->dokter_id) {
            return false;
        }

        return self::where('pasien_id', $this->pasien_id)
            ->where('id', '!=', $this->id)
            ->whereDate('tanggal_visitation', \Carbon\Carbon::parse($this->tanggal_visitation)->toDateString())
            ->where('dokter_id', $this->dokter_id)
            ->where('status_kunjungan', '!=', self::STATUS_DIBATALKAN)
            ->where(fn ($q) => $q->where('jenis_kunjungan', $jenis)
                ->when($jenis === self::TYPE_KONSULTASI, fn ($k) => $k->orWhereNull('jenis_kunjungan')))
            ->exists();
    }

    /** Next nomor antrian of a dokter on a date (3 and 5 are not used). */
    public static function antrianBerikutnya($dokterId, $tanggal): int
    {
        $next = (int) self::whereDate('tanggal_visitation', $tanggal)->where('dokter_id', $dokterId)->max('no_antrian') + 1;
        while (in_array($next, [3, 5], true)) {
            $next++;
        }

        return $next;
    }

    /**
     * Status a cancelled visit goes back to. The status before the cancel is not stored, so it is read from what the
     * visit already has: produk / lab / marketplace / event / reseller are done from the start; a clinical visit is done
     * once the dokter wrote something (asesmen, CPPT, resep) or a tindakan was given, waiting for the dokter once the
     * perawat did, else not come yet. A biaya konsultasi alone says nothing: the perawat's CPPT may have added it.
     */
    public function statusSetelahDipulihkan(): int
    {
        if (!self::isClinicalType($this->jenis_kunjungan ?: self::TYPE_KONSULTASI)) {
            return 2;
        }

        $selesai = $this->rekamMedisDokterAda() || $this->riwayatTindakan()->exists() || $this->resepDokter()->exists();

        return $selesai ? 2 : (empty($this->status_dokumen) ? 0 : 1);
    }

    
    protected $table = 'erm_visitations';
    public $incrementing = false; // non auto-increment
    protected $keyType = 'string'; // jika ID-nya string (bukan integer)

    protected $fillable = [
        'id',
        'pasien_id',
        'metode_bayar_id',
        'dokter_id',
        'spesialisasi_id', // chosen at pendaftaran; null on old visits
        'user_id',
        'klinik_id',
        'status_kunjungan',
        'status_dokumen',
        'jenis_kunjungan',
        'tanggal_visitation',
        'waktu_kunjungan', // add this line
        'no_antrian',
        'masuk_ruangan_at', // perawat sent the patient into the dokter's room
        // Transaction referral: why the patient came for THIS visit.
        // The patient's source referral lives on erm_pasiens.
        'referral_type',
        'referral_detail',
        'referralable_type',
        'referralable_id',
    ];

    protected $casts = [
        'masuk_ruangan_at' => 'datetime',
        'mulai_dilayani_at' => 'datetime',
        'hasil_lab_ditunggu' => 'boolean', // null = not chosen
    ];

    protected static function booted(): void
    {
        static::creating(function (Visitation $visitation) {
            if (!empty($visitation->referral_type) || empty($visitation->pasien_id)) {
                return;
            }

            $visitation->forceFill(self::defaultReferralFor((string) $visitation->pasien_id));
        });

        // Spesialisasi must be one the dokter holds in this klinik; default to the first one
        static::saving(function (Visitation $visitation) {
            if (!self::tracksSpesialisasi()) {
                unset($visitation->spesialisasi_id);
                return;
            }

            if (empty($visitation->dokter_id)) {
                $visitation->spesialisasi_id = null;
                return;
            }

            if (!$visitation->isDirty(['dokter_id', 'klinik_id', 'spesialisasi_id']) && $visitation->exists) {
                return;
            }

            $options = Dokter::find($visitation->dokter_id)?->spesialisasiIdsForKlinik($visitation->klinik_id) ?? [];
            if (!in_array((int) $visitation->spesialisasi_id, $options, true)) {
                $visitation->spesialisasi_id = $options[0] ?? null;
            }
        });

        // A new visit is the booking of a CRM follow up (the one it was registered from, or the pasien's open one)
        static::saved(function (Visitation $visitation) {
            $newFollowUpReferral = $visitation->referral_type === Pasien::REFERRAL_TYPE_FOLLOW_UP && $visitation->wasChanged('referralable_id');
            if ($visitation->wasRecentlyCreated || $newFollowUpReferral) {
                // CRM bookkeeping must never block registering the visit
                try {
                    \App\Models\Marketing\FollowUp::markBookedBy($visitation);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }

    /**
     * Default referral for a new visit: copy the patient's last visit referral,
     * or the patient's source referral when this is their first visit.
     * A follow up referral belongs to the one visit it booked, so it is never copied.
     */
    public static function defaultReferralFor(string $pasienId): array
    {
        $previous = self::query()
            ->where('pasien_id', $pasienId)
            ->whereNotNull('referral_type')
            ->where('referral_type', '!=', Pasien::REFERRAL_TYPE_FOLLOW_UP)
            ->orderByDesc('tanggal_visitation')
            ->orderByDesc('waktu_kunjungan')
            ->orderByDesc('created_at')
            ->first(['referral_type', 'referral_detail', 'referralable_type', 'referralable_id']);

        $source = $previous ?? Pasien::find($pasienId, ['referral_type', 'referral_detail', 'referralable_type', 'referralable_id']);
        if (($source->referral_type ?? null) === Pasien::REFERRAL_TYPE_FOLLOW_UP) {
            $source = null;
        }

        return [
            'referral_type' => $source->referral_type ?? Pasien::REFERRAL_TYPE_WALK_IN,
            'referral_detail' => $source->referral_detail ?? null,
            'referralable_type' => $source->referralable_type ?? null,
            'referralable_id' => $source->referralable_id ?? null,
        ];
    }

    /**
     * Whether this is the patient's earliest visit (whose referral must match the patient source).
     */
    public function isFirstVisitOfPasien(): bool
    {
        $firstId = self::query()
            ->where('pasien_id', $this->pasien_id)
            ->orderBy('tanggal_visitation')
            ->orderBy('waktu_kunjungan')
            ->orderBy('created_at')
            ->value('id');

        return (string) $firstId === (string) $this->id;
    }

    public function referralable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function typeLabel($type): string
    {
        return match ((int) $type) {
            self::TYPE_KONSULTASI => 'Konsultasi Dokter',
            self::TYPE_PRODUK => 'Beli Produk',
            self::TYPE_LAB => 'Laboratorium',
            self::TYPE_EVENT => 'Event',
            self::TYPE_MARKETPLACE => 'Marketplace',
            self::TYPE_RESELLER => 'Reseller',
            self::TYPE_SLIMMING => 'Slimming',
            self::TYPE_VAKSIN => 'Vaksin',
            self::TYPE_MCU => 'MCU',
            default => (string) $type,
        };
    }

    /**
     * Steps still missing before a service page (Slimming / Vaksin / MCU) may be opened, for every role:
     * the perawat's asesmen first, and for Vaksin also the screening vaksin. Empty = ready.
     *
     * @return string[]
     */
    public static function serviceBlockers($type, ?string $statusDokumen, bool $hasScreeningVaksin): array
    {
        if (!in_array((int) $type, [self::TYPE_SLIMMING, self::TYPE_VAKSIN, self::TYPE_MCU], true)) {
            return [];
        }

        return self::perawatStepsMissing($type, $statusDokumen, $hasScreeningVaksin);
    }

    /**
     * Perawat steps a clinical visit still needs before the patient goes to the dokter
     * (also gates the "Masuk" button): asesmen perawat, and for Vaksin the screening vaksin.
     *
     * @return string[]
     */
    public static function perawatStepsMissing($type, ?string $statusDokumen, bool $hasScreeningVaksin): array
    {
        return array_values(array_filter([
            empty($statusDokumen) ? 'asesmen perawat' : null,
            (int) $type === self::TYPE_VAKSIN && !$hasScreeningVaksin ? 'screening vaksin' : null,
        ]));
    }

    /** Visits the perawat may finish without the dokter ("Lewati Asesmen Dokter"). An MCU always needs the dokter. */
    public const TANPA_DOKTER_TYPES = [self::TYPE_KONSULTASI, self::TYPE_SLIMMING, self::TYPE_VAKSIN];

    public static function bolehTanpaDokter($type): bool
    {
        return in_array((int) $type, self::TANPA_DOKTER_TYPES, true);
    }

    /**
     * SQL condition for a visit the perawat finished without the dokter ("Lewati Asesmen Dokter"): done (status 2)
     * from the asesmen perawat, no rekam medis of the dokter, and the patient never went into the dokter's room
     * (a visit done by the dokter's resep / tindakan always has masuk_ruangan_at, see selesaiKarenaLayananDokter()).
     */
    public static function dokterDilewatiSql(string $alias = 'erm_visitations'): string
    {
        return "({$alias}.jenis_kunjungan IN (" . implode(',', self::TANPA_DOKTER_TYPES) . ")"
            . " AND {$alias}.status_kunjungan = 2 AND COALESCE({$alias}.status_dokumen, '') = 'asesmen'"
            . (self::tracksMasukRuangan() ? " AND {$alias}.masuk_ruangan_at IS NULL" : '')
            . " AND NOT " . self::rekamMedisDokterSql($alias) . ")";
    }

    /** SQL count of this visit's tindakan added without their inform consent filled yet. */
    public static function tindakanTanpaInformConsentSql(string $alias = 'erm_visitations'): string
    {
        return "(SELECT COUNT(*) FROM erm_riwayat_tindakan rt WHERE rt.visitation_id = {$alias}.id"
            . " AND NOT EXISTS (SELECT 1 FROM erm_inform_consent ic WHERE ic.riwayat_tindakan_id = rt.id))";
    }

    /** masuk_ruangan_at exists once its migration ran (prod schema may lag behind the code). */
    public static function tracksMasukRuangan(): bool
    {
        static $exists = null;

        return $exists ??= \Illuminate\Support\Facades\Schema::hasColumn('erm_visitations', 'masuk_ruangan_at');
    }

    /** mulai_dilayani_at exists once its migration ran (prod schema may lag behind the code). */
    public static function tracksMulaiDilayani(): bool
    {
        static $exists = null;

        return $exists ??= \Illuminate\Support\Facades\Schema::hasColumn('erm_visitations', 'mulai_dilayani_at');
    }

    /** hasil_lab_ditunggu exists once its migration ran (prod schema may lag behind the code). */
    public static function tracksHasilLabDitunggu(): bool
    {
        static $exists = null;

        return $exists ??= \Illuminate\Support\Facades\Schema::hasColumn('erm_visitations', 'hasil_lab_ditunggu');
    }

    /**
     * "Mulai dilayani": a Perawat opens the asesmen perawat / CPPT form for the first time on the visit day,
     * before the asesmen is saved. Recorded once, no extra button. Opening a future (janji) visit does not count.
     * Plain query so updated_at is not touched.
     */
    public function catatMulaiDilayani(): void
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!self::tracksMulaiDilayani() || !empty($this->mulai_dilayani_at) || !empty($this->status_dokumen)
            || !$user || !$user->hasRole('Perawat')
            || \Carbon\Carbon::parse($this->tanggal_visitation)->toDateString() !== now()->toDateString()) {
            return;
        }

        \Illuminate\Support\Facades\DB::table('erm_visitations')
            ->where('id', $this->id)
            ->whereNull('mulai_dilayani_at')
            ->update(['mulai_dilayani_at' => now()]);
    }

    /** spesialisasi_id exists once its migration ran (prod schema may lag behind the code). */
    public static function tracksSpesialisasi(): bool
    {
        static $exists = null;

        return $exists ??= \Illuminate\Support\Facades\Schema::hasColumn('erm_visitations', 'spesialisasi_id');
    }

    /**
     * SQL for a visit's spesialisasi id in list queries joining erm_dokters as $dokterAlias:
     * the one chosen at pendaftaran, else the dokter's default.
     */
    public static function spesialisasiIdSql(string $dokterAlias): \Illuminate\Database\Query\Expression
    {
        return \Illuminate\Support\Facades\DB::raw(self::tracksSpesialisasi()
            ? "COALESCE(erm_visitations.spesialisasi_id, {$dokterAlias}.spesialisasi_id)"
            : "{$dokterAlias}.spesialisasi_id");
    }

    /** serviceBlockers() for this visit, reading the screening from the database. */
    public function pendingServiceSteps(): array
    {
        $hasScreeningVaksin = (int) $this->jenis_kunjungan === self::TYPE_VAKSIN
            && ScreeningVaksin::where('visitation_id', $this->id)->exists();

        return self::serviceBlockers($this->jenis_kunjungan, $this->status_dokumen, $hasScreeningVaksin);
    }

    /**
     * ERM page of a service visit type (Slimming / Vaksin / MCU), or null when the type has none.
     *
     * @return array{label: string, icon: string, url: string}|null
     */
    public static function servicePage($type, string $visitationId): ?array
    {
        return match ((int) $type) {
            self::TYPE_SLIMMING => ['label' => 'Slimming', 'icon' => 'fas fa-weight', 'url' => route('erm.slimming.create', $visitationId)],
            self::TYPE_VAKSIN => ['label' => 'Vaksin', 'icon' => 'fas fa-syringe', 'url' => route('erm.vaksin.create', $visitationId)],
            self::TYPE_MCU => ['label' => 'MCU', 'icon' => 'fas fa-heartbeat', 'url' => route('erm.mcu.create', $visitationId)],
            default => null,
        };
    }

        public function riwayatTindakanObats()
    {
        return $this->belongsToMany(
            Obat::class,
            'erm_riwayat_tindakan_obat',
            'riwayat_tindakan_id',
            'obat_id'
        )->withPivot('kode_tindakan_id', 'qty', 'dosis', 'satuan_dosis')->withTimestamps();
    }

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }

    public function metodeBayar()
    {
        return $this->belongsTo(MetodeBayar::class, 'metode_bayar_id');
    }
    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function spesialisasi()
    {
        return $this->belongsTo(Spesialisasi::class, 'spesialisasi_id');
    }

    /**
     * Spesialisasi of this visit: the one chosen at pendaftaran, or for old visits
     * the dokter's spesialisasi in this visit's klinik.
     */
    public function resolvedSpesialisasi(): ?Spesialisasi
    {
        if ($this->spesialisasi_id) {
            return $this->spesialisasi;
        }

        return $this->dokter?->spesialisasiForKlinik($this->klinik_id);
    }

    /**
     * Spesialisasi name for list tables (no extra queries with `spesialisasi` and `dokter.spesialisasi` loaded):
     * the one chosen at pendaftaran, else the dokter's default. Same as spesialisasiIdSql().
     */
    public function listSpesialisasiNama(): ?string
    {
        return ($this->spesialisasi_id ? $this->spesialisasi?->nama : null)
            ?? $this->dokter?->spesialisasi?->nama;
    }

    public function resolvedSpesialisasiId(): ?int
    {
        if ($this->spesialisasi_id) {
            return (int) $this->spesialisasi_id;
        }

        return $this->dokter?->spesialisasiIdForKlinik($this->klinik_id);
    }
    public function asesmenPerawat()
    {
        return $this->hasOne(AsesmenPerawat::class);
    }

    public function asesmenDalam()
    {
        return $this->hasOne(AsesmenDalam::class);
    }
    public function asesmenTht()
    {
        return $this->hasOne('App\\Models\\ERM\\AsesmenTht');
    }
    public function asesmenEstetika()
    {
        return $this->hasOne(AsesmenEstetika::class);
    }
    public function asesmenSaraf()
    {
        return $this->hasOne(AsesmenSaraf::class);
    }
    public function asesmenAnak()
    {
        return $this->hasOne(AsesmenAnak::class);
    }
    public function asesmenGigi()
    {
        return $this->hasOne(AsesmenGigi::class);
    }

    public function asesmenPenunjang()
    {
        return $this->hasOne(AsesmenPenunjang::class);
    }

    public function asesmenUmum()
    {
        return $this->hasOne(AsesmenUmum::class);
    }
    public function resepDokter()
    {
        return $this->hasMany(ResepDokter::class);
    }
    public function resepFarmasi()
    {
        return $this->hasMany(ResepFarmasi::class);
    }

    public function klinik()
    {
        return $this->belongsTo(Klinik::class, 'klinik_id');
    }
    public function cppt()
    {
        return $this->hasOne(Cppt::class, 'visitation_id');
    }

    /** Every CPPT of the visit, oldest first */
    public function cppts()
    {
        return $this->hasMany(Cppt::class, 'visitation_id')->orderBy('id');
    }

    /** The CPPT written by a dokter (a perawat's assessment is a nursing one, not a diagnosis) */
    public function cpptDokter(): \Illuminate\Support\Collection
    {
        $akunDokter = once(fn () => Dokter::whereNotNull('user_id')->pluck('user_id')->flip());

        return $this->cppts->filter(fn ($c) => $c->user_id && ($akunDokter->has($c->user_id)
            || ($c->user?->hasRole('Dokter') && !$c->user->hasRole('Perawat'))))->values();
    }

    /**
     * Diagnosa of the visit, as printed on the resume and the letters: diagnosa kerja 1-5 (ICD-10) and 6 (not ICD-10) of the
     * asesmen, plus the ICD-10 of the dokter's CPPT. A visit with only a CPPT: its ICD-10, else each line of its assessment.
     */
    public function diagnosaList(): array
    {
        $rapi = fn ($isi) => collect($isi)->map(fn ($d) => trim((string) $d))
            ->reject(fn ($d) => in_array(strtolower($d), ['', '-', '0', '1'], true))->unique(fn ($d) => mb_strtolower($d))->values();

        $cppt = $this->cpptDokter();
        $diagnosa = $rapi(collect(range(1, 6))->map(fn ($i) => $this->asesmenPenunjang?->{'diagnosakerja_' . $i})->concat($cppt->pluck('icd_10')));

        return ($diagnosa->isNotEmpty() ? $diagnosa : $rapi($cppt->flatMap(fn ($c) => preg_split('/\R/', (string) $c->a))))->all();
    }

    public function labPermintaan()
    {
        return $this->hasMany(LabPermintaan::class, 'visitation_id');
    }

    public function riwayatTindakan()
    {
        return $this->hasMany(RiwayatTindakan::class, 'visitation_id');
    }

    public function invoice()
    {
        // Newest first: a few older visits hold two invoices, and the same one must be used everywhere
        return $this->hasOne(\App\Models\Finance\Invoice::class, 'visitation_id')->orderByDesc('finance_invoices.id');
    }

    public function billings()
    {
        return $this->hasMany(\App\Models\Finance\Billing::class, 'visitation_id');
    }
    
    public function suratDiagnosa()
    {
        return $this->hasOne(SuratDiagnosa::class, 'visitation_id');
    }

    public function screeningBatuk()
    {
        return $this->hasOne(ScreeningBatuk::class, 'visitation_id');
    }

    public function screeningVaksin()
    {
        return $this->hasOne(ScreeningVaksin::class, 'visitation_id');
    }

    public function suratIstirahats()
    {
        return $this->hasMany(SuratIstirahat::class, 'pasien_id', 'pasien_id');
    }

    public function suratMondoks()
    {
        return $this->hasMany(SuratMondok::class, 'pasien_id', 'pasien_id');
    }

    public function slimmingRecords()
    {
        return $this->hasMany(Slimming::class, 'visitation_id');
    }
}
