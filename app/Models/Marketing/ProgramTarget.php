<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/** One target of a program; realisasi is computed (otomatis) or typed in (manual). */
class ProgramTarget extends Model
{
    protected $table = 'marketing_program_targets';

    /**
     * metrik => [label, satuan, otomatis]. Automatic ones are counted by ProgramRealisasi;
     * pasien_baru_sumber keeps the referral type (Pasien::referralTypes()) in `label`; omset_klinik may keep an
     * item category (Revenue::KATEGORI_ITEM key) in `label` — empty = every item; older rows keep a jenis
     * kunjungan (Visitation::TYPE_*, digits) there.
     */
    public const METRIK = [
        'pasien_baru' => ['Pasien baru', 'pasien', true],
        'pasien_baru_sumber' => ['Pasien baru dari sumber tertentu', 'pasien', true],
        'kunjungan' => ['Kunjungan', 'kunjungan', true],
        'pasien_event' => ['Pasien dari event', 'pasien', true],
        'konten_terbit' => ['Konten terbit', 'konten', true],
        'followers_ig' => ['Followers baru Instagram', 'followers', true],
        'reach_ig' => ['Reach Instagram', 'orang', true],
        'omset_klinik' => ['Omset', 'Rp', true],
        'omset_promo' => ['Omset dari promo', 'Rp', true],
        'item_promo' => ['Item promo terjual', 'item', true],
        'retensi' => ['Retensi pasien lama', '%', true],
        'omset_produk' => ['Omset produk / obat', 'Rp', true],
        'item_produk' => ['Produk / obat terjual', 'item', true],
        'reach_konten' => ['Reach konten', 'orang', true],
        'views_konten' => ['Views konten', 'views', true],
        'likes_konten' => ['Likes konten', 'likes', true],
        'omset' => ['Omset (isi manual)', 'Rp', false],
        'leads' => ['Leads / chat masuk', 'leads', false],
        'reach' => ['Reach / jangkauan (isi manual)', 'orang', false],
        'followers' => ['Followers baru (isi manual)', 'followers', false],
        'lainnya' => ['Lainnya', null, false],
    ];

    /**
     * KPI the program form offers per tujuan (objective → its KPI), each with how it is measured. Other METRIK keys
     * belong to campaign items or are old manual duplicates: kept for existing rows, not offered for new ones.
     */
    public const KPI_TUJUAN = [
        // omset belongs to Penjualan only: it counts every patient's invoices, not just new or returning ones
        'akuisisi' => ['pasien_baru', 'pasien_baru_sumber', 'leads', 'lainnya'],
        'retensi' => ['retensi', 'kunjungan', 'lainnya'],
        'awareness' => ['followers_ig', 'reach_ig', 'konten_terbit', 'lainnya'],
        // the form lists omset once per item category of the invoice (Omset Vaksin, Omset Obat & produk …)
        'penjualan' => ['omset_klinik', 'lainnya'],
        'lainnya' => ['omset_klinik', 'lainnya'],
    ];

    public const KPI_INFO = [
        'pasien_baru' => 'Otomatis · pasien yang pertama kali berkunjung ke klinik ini selama periode',
        'pasien_baru_sumber' => 'Otomatis · pasien baru dari satu sumber (data pendaftaran)',
        'leads' => 'Manual · chat / DM / telepon calon pasien, dicatat tim',
        'retensi' => 'Otomatis · % pasien 12 bulan sebelumnya yang kembali berkunjung',
        'kunjungan' => 'Otomatis · semua kunjungan pasien (kecuali batal)',
        'followers_ig' => 'Otomatis · dari insight akun Instagram unit ini',
        'reach_ig' => 'Otomatis · jumlah reach harian akun Instagram',
        'konten_terbit' => 'Otomatis · konten Content Plan di campaign yang sudah terbit',
        'omset_klinik' => 'Otomatis · omset item invoice dikurangi retur',
        'omset_produk' => 'Otomatis · penjualan produk / obat',
        'item_produk' => 'Otomatis · jumlah produk / obat terjual',
        'lainnya' => 'Manual · beri nama, capaian dicatat tim',
    ];

    /** Metrik whose `label` is required (free name / referral type). */
    public const WITH_LABEL = ['lainnya', 'pasien_baru_sumber', 'omset_klinik'];

    /** Percentage metrik: never summed when targets are rolled up. */
    public const PERSEN = ['retensi'];

    /**
     * Activity measures offered for an item of a campaign: how the activity itself went, never a business result
     * (those are targets of the program). Older rows may still hold pasien_baru / omset_promo.
     */
    public const LEVEL_METRIK = [
        'event' => ['pasien_event'],
        'promo' => ['item_promo'],
        'konten' => ['konten_terbit', 'reach_konten', 'views_konten', 'likes_konten'],
    ];

    /** @param string $level program | campaign | event | promo | konten */
    public static function metrikFor(string $level): array
    {
        return self::LEVEL_METRIK[$level] ?? array_keys(self::METRIK);
    }

    protected $fillable = ['program_id', 'campaign_id', 'linkable_type', 'linkable_id', 'metrik', 'label', 'tujuan', 'target', 'satuan', 'realisasi_manual', 'urutan'];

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
        if ($this->metrik === 'omset_klinik' && $this->label) {
            return ctype_digit((string) $this->label)
                ? 'Omset layanan ' . \App\Models\ERM\Visitation::typeLabel($this->label)
                : 'Omset ' . (\App\Support\Dashboard\Revenue::KATEGORI_ITEM[$this->label] ?? $this->label);
        }

        return self::METRIK[$this->metrik][0] ?? $this->metrik;
    }
}
