<?php

namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Area\Village;
use App\Models\HRD\Employee;
use App\Models\ERM\KelasPasien;
use App\Models\Marketing\FollowUp;
use App\Models\Marketing\MarketingEvent;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Pasien extends Model
{
    use HasFactory;

    public const IDENTITY_DOCUMENT_KTP = 'ktp';
    public const IDENTITY_DOCUMENT_SIM = 'sim';
    public const IDENTITY_DOCUMENT_PASPOR = 'paspor';
    public const IDENTITY_DOCUMENT_KIA = 'kia';
    public const REFERRAL_TYPE_WALK_IN = 'walk_in';
    public const REFERRAL_TYPE_PASIEN = 'pasien';
    public const REFERRAL_TYPE_SOCIAL_MEDIA = 'social_media';
    public const REFERRAL_TYPE_WEBSITE = 'website';
    public const REFERRAL_TYPE_EMPLOYEE = 'employee';
    public const REFERRAL_TYPE_DOKTER = 'dokter';
    public const REFERRAL_TYPE_EVENT = 'event';
    public const REFERRAL_TYPE_MARKETPLACE = 'marketplace';
    public const REFERRAL_TYPE_PARTNERSHIP = 'partnership';
    public const REFERRAL_TYPE_GOOGLE_MAPS = 'google_maps';
    // Visit booked from a CRM follow up (referralable = Marketing\FollowUp, detail = its sales name)
    public const REFERRAL_TYPE_FOLLOW_UP = 'follow_up';
    public const MARKETPLACE_REFERRAL_DETAILS = ['shopee', 'tiktokshop', 'tokopedia', 'lazada'];
    public const SOCIAL_MEDIA_REFERRAL_DETAILS = ['instagram', 'tiktok', 'facebook', 'threads', 'twitter', 'whatsapp'];

    protected $keyType = 'string';
    public $incrementing = false;
    protected $appends = [
        'nik',
        'identity_label',
        'identity_display',
    ];

    protected $table = 'erm_pasiens';
    protected $fillable = [
        'id',
        'identity_document',
        'identity_number',
        'referral_type',
        'referral_detail',
        'referralable_type',
        'referralable_id',
        'nama',
        'tanggal_lahir',
        'gender',
        'agama',
        'marital_status',
        'pendidikan',
        'pekerjaan',
        'gol_darah',
        'notes',
        'alamat',
        'village_id',
        'no_hp',
        'no_hp2',
        'email',
        'instagram',
        'status_pasien',
        'status_akses',
        'status_review',
        'user_id',
        'employee_id',
    ];

    public function getNikAttribute()
    {
        return $this->attributes['identity_number'] ?? null;
    }

    public function setNikAttribute($value)
    {
        $this->attributes['identity_number'] = $value;
    }

    public function getIdentityDocumentAttribute($value)
    {
        return $value ?: self::IDENTITY_DOCUMENT_KTP;
    }

    public function getIdentityLabelAttribute()
    {
        return match ($this->identity_document) {
            self::IDENTITY_DOCUMENT_KTP => 'NIK',
            self::IDENTITY_DOCUMENT_SIM => 'Nomor SIM',
            self::IDENTITY_DOCUMENT_PASPOR => 'Nomor Paspor',
            self::IDENTITY_DOCUMENT_KIA => 'Nomor KIA',
            default => 'Identitas',
        };
    }

    public function getIdentityDisplayAttribute()
    {
        $identityNumber = $this->attributes['identity_number'] ?? null;

        if (empty($identityNumber)) {
            return '-';
        }

        return $this->identity_label . ': ' . $identityNumber;
    }

    /**
     * Data a medical visit (konsultasi, lab, slimming, vaksin, MCU) needs, as labels of what is missing.
     * A quick patient registered for a product purchase may lack these; they are filled in before such a visit.
     * NIK and wilayah are not checked: many older patients never had them.
     */
    public function dataKurangPelayanan(): array
    {
        $blank = fn ($value) => $value === null || in_array(trim((string) $value), ['', '-', 'NULL'], true);
        $tanggalLahir = $this->attributes['tanggal_lahir'] ?? null;
        $noHp = $this->attributes['no_hp'] ?? null;

        $missing = [];
        if ($blank($tanggalLahir) || substr((string) $tanggalLahir, 0, 10) < '1901-01-01') {
            $missing[] = 'Tgl Lahir';
        }
        if ($blank($this->attributes['alamat'] ?? null)) {
            $missing[] = 'Alamat';
        }
        if ($blank($noHp) || strlen(trim((string) $noHp)) < 9) {
            $missing[] = 'No. HP';
        }

        return $missing;
    }

    /**
     * Alamat + desa, kecamatan, kabupaten, provinsi (skips parts already written in alamat).
     */
    public function getFullAlamatAttribute(): string
    {
        $alamat = trim((string) ($this->attributes['alamat'] ?? ''), " ,");
        $alamat = $alamat !== '' ? preg_replace('/\s*,\s*/', ', ', $alamat) : '';

        $village = $this->village;
        $district = $village?->district;
        $regency = $district?->regency;
        $province = $regency?->province;

        $parts = $alamat !== '' ? [$alamat] : [];
        foreach ([$village?->name, $district?->name, $regency?->name, $province?->name] as $part) {
            if ($part && ($alamat === '' || stripos($alamat, $part) === false)) {
                $parts[] = $part;
            }
        }

        return $parts ? implode(', ', $parts) : '-';
    }

    public static function marketplaceReferralOptions(): array
    {
        return self::MARKETPLACE_REFERRAL_DETAILS;
    }

    public static function socialMediaReferralOptions(): array
    {
        return self::SOCIAL_MEDIA_REFERRAL_DETAILS;
    }

    public static function referralTypes(): array
    {
        return [
            self::REFERRAL_TYPE_WALK_IN,
            self::REFERRAL_TYPE_PASIEN,
            self::REFERRAL_TYPE_SOCIAL_MEDIA,
            self::REFERRAL_TYPE_WEBSITE,
            self::REFERRAL_TYPE_EMPLOYEE,
            self::REFERRAL_TYPE_DOKTER,
            self::REFERRAL_TYPE_EVENT,
            self::REFERRAL_TYPE_MARKETPLACE,
            self::REFERRAL_TYPE_PARTNERSHIP,
            self::REFERRAL_TYPE_GOOGLE_MAPS,
            self::REFERRAL_TYPE_FOLLOW_UP,
        ];
    }

    /** Display label of a referral type (unknown / empty = Walk-in). */
    public static function referralTypeLabel(?string $type): string
    {
        return match ($type) {
            self::REFERRAL_TYPE_PASIEN => 'Pasien',
            self::REFERRAL_TYPE_DOKTER => 'Dokter',
            self::REFERRAL_TYPE_EMPLOYEE => 'Karyawan',
            self::REFERRAL_TYPE_SOCIAL_MEDIA => 'Social Media',
            self::REFERRAL_TYPE_MARKETPLACE => 'Marketplace',
            self::REFERRAL_TYPE_EVENT => 'Event',
            self::REFERRAL_TYPE_WEBSITE => 'Website',
            self::REFERRAL_TYPE_PARTNERSHIP => 'B2B Partnership',
            self::REFERRAL_TYPE_GOOGLE_MAPS => 'Google Maps',
            self::REFERRAL_TYPE_FOLLOW_UP => 'Follow Up',
            default => 'Walk-in',
        };
    }

    /**
     * Validation rules for the referral form fields (referral modal / daftar kunjungan modal).
     */
    public static function referralInputRules(bool $required = true): array
    {
        return [
            'referral_type' => [$required ? 'required' : 'nullable', 'string', 'in:' . implode(',', self::referralTypes())],
            'referral_detail' => 'nullable|string|max:255',
            'referral_target_pasien_id' => 'nullable|exists:erm_pasiens,id',
            'referral_employee_id' => 'nullable|exists:hrd_employee,id',
            'referral_dokter_id' => 'nullable|exists:erm_dokters,id',
            'referral_event_id' => 'nullable|exists:marketing_event,id',
            'referral_follow_up_id' => 'nullable|exists:marketing_follow_ups,id',
        ];
    }

    /**
     * Turn referral form fields into referral_type / referral_detail / referralable_* values.
     *
     * @throws \Illuminate\Validation\ValidationException when a required detail is missing.
     */
    public static function resolveReferralInput(array $input): array
    {
        $value = fn (string $key) => isset($input[$key]) && trim((string) $input[$key]) !== '' ? trim((string) $input[$key]) : null;

        $referralType = (string) $value('referral_type');
        $referralDetail = $value('referral_detail');
        $referralPasienId = $value('referral_target_pasien_id');
        $referralEmployeeId = $value('referral_employee_id');
        $referralDokterId = $value('referral_dokter_id');
        $referralEventId = $value('referral_event_id');
        $referralFollowUpId = $value('referral_follow_up_id');

        $error = match (true) {
            $referralType === self::REFERRAL_TYPE_FOLLOW_UP && !$referralFollowUpId => 'Follow up referral wajib dipilih.',
            $referralType === self::REFERRAL_TYPE_PASIEN && !$referralPasienId => 'Pasien referral wajib dipilih.',
            $referralType === self::REFERRAL_TYPE_EMPLOYEE && !$referralEmployeeId => 'Karyawan referral wajib dipilih.',
            $referralType === self::REFERRAL_TYPE_DOKTER && !$referralDokterId => 'Dokter referral wajib dipilih.',
            $referralType === self::REFERRAL_TYPE_EVENT && !$referralEventId => 'Event referral wajib dipilih.',
            $referralType === self::REFERRAL_TYPE_MARKETPLACE && !in_array(strtolower((string) $referralDetail), self::marketplaceReferralOptions(), true) => 'Silakan pilih sumber marketplace yang valid.',
            $referralType === self::REFERRAL_TYPE_SOCIAL_MEDIA && !in_array(strtolower((string) $referralDetail), self::socialMediaReferralOptions(), true) => 'Silakan pilih sumber social media yang valid.',
            in_array($referralType, [self::REFERRAL_TYPE_PARTNERSHIP, self::REFERRAL_TYPE_GOOGLE_MAPS], true) && !$referralDetail => 'Detail referral wajib diisi.',
            default => null,
        };

        if ($error) {
            throw \Illuminate\Validation\ValidationException::withMessages(['referral_type' => $error]);
        }

        if ($referralType === self::REFERRAL_TYPE_WALK_IN) {
            $referralDetail = null;
        }

        if (in_array($referralType, [self::REFERRAL_TYPE_MARKETPLACE, self::REFERRAL_TYPE_SOCIAL_MEDIA, self::REFERRAL_TYPE_PARTNERSHIP, self::REFERRAL_TYPE_GOOGLE_MAPS], true) && $referralDetail !== null) {
            $referralDetail = strtolower($referralDetail);
        }

        $referralableId = match ($referralType) {
            self::REFERRAL_TYPE_EMPLOYEE => $referralEmployeeId,
            self::REFERRAL_TYPE_DOKTER => $referralDokterId,
            self::REFERRAL_TYPE_EVENT => $referralEventId,
            self::REFERRAL_TYPE_FOLLOW_UP => $referralFollowUpId,
            default => null,
        };

        $attributes = self::buildReferralAttributes($referralType, $referralPasienId, $referralDetail, null, $referralableId);

        return [
            'referral_type' => $referralType,
            'referral_detail' => $attributes['referral_detail'] ?? null,
            'referralable_type' => $attributes['referralable_type'] ?? null,
            'referralable_id' => $attributes['referralable_id'] ?? null,
        ];
    }

    public static function buildReferralAttributes(
        ?string $referralType,
        ?string $referralPasienId = null,
        ?string $referralDetail = null,
        ?string $referralableType = null,
        $referralableId = null
    ): array {
        $referralType = $referralType !== null && trim($referralType) !== '' ? trim($referralType) : null;
        $referralPasienId = $referralPasienId !== null && trim($referralPasienId) !== '' ? trim($referralPasienId) : null;
        $referralDetail = $referralDetail !== null && trim($referralDetail) !== '' ? trim($referralDetail) : null;
        $referralableType = $referralableType !== null && trim($referralableType) !== '' ? trim($referralableType) : null;
        $referralableId = $referralableId !== null && trim((string) $referralableId) !== '' ? trim((string) $referralableId) : null;

        if ($referralType === self::REFERRAL_TYPE_PASIEN) {
            return [
                'referral_detail' => $referralPasienId ?? $referralDetail,
                'referralable_type' => $referralPasienId ? (new self())->getMorphClass() : null,
                'referralable_id' => $referralPasienId,
            ];
        }

        if ($referralType === self::REFERRAL_TYPE_EMPLOYEE) {
            return [
                'referral_detail' => $referralableId ?? $referralDetail,
                'referralable_type' => $referralableId ? (new Employee())->getMorphClass() : null,
                'referralable_id' => $referralableId,
            ];
        }

        if ($referralType === self::REFERRAL_TYPE_DOKTER) {
            return [
                'referral_detail' => $referralableId ?? $referralDetail,
                'referralable_type' => $referralableId ? (new Dokter())->getMorphClass() : null,
                'referralable_id' => $referralableId,
            ];
        }

        if ($referralType === self::REFERRAL_TYPE_EVENT) {
            return [
                'referral_detail' => $referralDetail,
                'referralable_type' => $referralableId ? (new MarketingEvent())->getMorphClass() : null,
                'referralable_id' => $referralableId,
            ];
        }

        if ($referralType === self::REFERRAL_TYPE_FOLLOW_UP) {
            $followUp = $referralableId ? FollowUp::with('sales:id,nama')->find($referralableId) : null;

            return [
                // Sales name as detail, so every referral label shows "Follow Up: <sales>"
                'referral_detail' => $followUp ? ($followUp->sales->nama ?? null) : $referralDetail,
                'referralable_type' => $followUp ? $followUp->getMorphClass() : null,
                'referralable_id' => $followUp ? (string) $followUp->id : null,
            ];
        }

        return [
            'referral_detail' => $referralDetail,
            'referralable_type' => $referralableType,
            'referralable_id' => $referralableId,
        ];
    }

    /**
     * The patient's first visit always carries the source referral.
     */
    public function syncSourceReferralToFirstVisit(): void
    {
        $firstVisit = $this->visitations()
            ->orderBy('tanggal_visitation')
            ->orderBy('waktu_kunjungan')
            ->orderBy('created_at')
            ->first();

        if (!$firstVisit) {
            return;
        }

        $firstVisit->forceFill([
            'referral_type' => $this->referral_type ?: self::REFERRAL_TYPE_WALK_IN,
            'referral_detail' => $this->referral_detail,
            'referralable_type' => $this->referralable_type,
            'referralable_id' => $this->referralable_id,
        ])->save();
    }

    public function village()
    {
        return $this->belongsTo(Village::class, 'village_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withInactive();
    }

    public function referralable(): MorphTo
    {
        return $this->morphTo();
    }

    public function suratIstirahats()
    {
        return $this->hasMany(SuratIstirahat::class);
    }

    public function suratMondoks()
    {
        return $this->hasMany(SuratMondok::class);
    }
    
    public function visitations()
    {
        return $this->hasMany(Visitation::class, 'pasien_id');
    }

    public function slimmingRecords()
    {
        return $this->hasMany(Slimming::class, 'pasien_id');
    }

    /**
     * Pasien merchandise receipts (pivot records)
     */
    public function pasienMerchandises()
    {
        return $this->hasMany(PasienMerchandise::class, 'pasien_id');
    }

    /**
     * Convenience relation to get merchandises through pivot
     */
    public function merchandises()
    {
        return $this->belongsToMany(Merchandise::class, 'erm_pasien_merchandises', 'pasien_id', 'merchandise_id')
                    ->withPivot(['id', 'quantity', 'notes', 'given_by_user_id', 'given_at'])
                    ->withTimestamps();
    }
}
