<?php

// App\Models\ERM\SuratDiagnosa.php
namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Model;

class SuratDiagnosa extends Model
{
    protected $table = 'erm_suratdiagnosa';

    protected $fillable = [
        'visitation_id',
        'diagnosa',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        // Diagnosa kerja when the surat was saved (null = made before this was kept)
        'diagnosa' => 'array',
    ];
    
    public function pembuat()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function visitation()
    {
        return $this->belongsTo(Visitation::class, 'visitation_id', 'id');
    }
}
