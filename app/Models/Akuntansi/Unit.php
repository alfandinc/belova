<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

/** Part of a company that income and costs are split by: a clinic, the kos, or "Umum" for shared costs. */
class Unit extends Model
{
    public const JENIS = ['klinik' => 'Klinik', 'kos' => 'Kos', 'umum' => 'Umum'];

    protected $table = 'akuntansi_unit';

    protected $fillable = ['badan_usaha_id', 'nama', 'jenis', 'klinik_id', 'is_active'];

    protected $casts = ['badan_usaha_id' => 'integer', 'klinik_id' => 'integer', 'is_active' => 'boolean'];

    public function badanUsaha()
    {
        return $this->belongsTo(BadanUsaha::class, 'badan_usaha_id');
    }
}
