<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/** One target of a program; realisasi is computed (otomatis) or typed in (manual). */
class ProgramTarget extends Model
{
    protected $table = 'marketing_program_targets';

    /**
     * metrik => [label, satuan, otomatis]. Automatic ones are counted by ProgramRealisasi;
     * pasien_baru_sumber keeps the referral type (Pasien::referralTypes()) in `label`.
     */
    public const METRIK = [
        'pasien_baru' => ['Pasien baru', 'pasien', true],
        'pasien_baru_sumber' => ['Pasien baru dari sumber tertentu', 'pasien', true],
        'kunjungan' => ['Kunjungan', 'kunjungan', true],
        'pasien_event' => ['Pasien dari event', 'pasien', true],
        'konten_terbit' => ['Konten terbit', 'konten', true],
        'followers_ig' => ['Followers baru Instagram', 'followers', true],
        'reach_ig' => ['Reach Instagram', 'orang', true],
        'omset_klinik' => ['Omset klinik (periode)', 'Rp', true],
        'omset_promo' => ['Omset item promo (perkiraan)', 'Rp', true],
        'item_promo' => ['Item promo terjual (perkiraan)', 'item', true],
        'omset' => ['Omset (isi manual)', 'Rp', false],
        'leads' => ['Leads / chat masuk', 'leads', false],
        'reach' => ['Reach / jangkauan (isi manual)', 'orang', false],
        'followers' => ['Followers baru (isi manual)', 'followers', false],
        'lainnya' => ['Lainnya', null, false],
    ];

    /** Metrik whose `label` is required (free name / referral type). */
    public const WITH_LABEL = ['lainnya', 'pasien_baru_sumber'];

    protected $fillable = ['program_id', 'metrik', 'label', 'target', 'satuan', 'realisasi_manual', 'urutan'];

    protected $casts = [
        'target' => 'float',
        'realisasi_manual' => 'float',
        'urutan' => 'integer',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function isOtomatis(): bool
    {
        return (bool) (self::METRIK[$this->metrik][2] ?? false);
    }

    public function getNamaAttribute(): string
    {
        if ($this->metrik === 'lainnya' && $this->label) {
            return $this->label;
        }
        if ($this->metrik === 'pasien_baru_sumber') {
            return 'Pasien baru dari ' . \App\Models\ERM\Pasien::referralTypeLabel($this->label);
        }

        return self::METRIK[$this->metrik][0] ?? $this->metrik;
    }
}
