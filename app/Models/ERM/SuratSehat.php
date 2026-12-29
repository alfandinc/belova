<?php

namespace App\Models\ERM;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Surat keterangan sehat: result of the examination of one visit, for one keperluan. */
class SuratSehat extends Model
{
    /** buta_warna value => text on the surat; null = not examined (left out of the surat) */
    public const BUTA_WARNA = [
        'normal' => 'Tidak buta warna',
        'parsial' => 'Buta warna parsial',
        'total' => 'Buta warna total',
    ];

    protected $table = 'erm_suratsehat';

    protected $fillable = [
        'visitation_id', 'pasien_id', 'dokter_id', 'tanggal', 'keperluan',
        'tb', 'bb', 'td', 'nadi', 'rr', 'suhu', 'buta_warna', 'sehat', 'catatan', 'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tb' => 'float',
        'bb' => 'float',
        'suhu' => 'float',
        'sehat' => 'boolean',
    ];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }

    public function visitation()
    {
        return $this->belongsTo(Visitation::class, 'visitation_id', 'id');
    }

    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
