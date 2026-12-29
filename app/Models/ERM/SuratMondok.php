<?php

// App\Models\ERM\SuratMondok.php
namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Model;

class SuratMondok extends Model
{
    protected $table = 'erm_suratmondok';

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $fillable = [
        'visitation_id',
        'pasien_id',
        'dokter_id',
        'tujuan_igd',
        'diagnosa',
        'instruksi_terapi',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public function pembuat()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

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
}
