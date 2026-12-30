<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

class JurnalBaris extends Model
{
    public $timestamps = false;

    protected $table = 'akuntansi_jurnal_baris';

    protected $guarded = ['id'];

    protected $casts = ['akun_id' => 'integer', 'unit_id' => 'integer', 'debit' => 'decimal:2', 'kredit' => 'decimal:2'];

    public function jurnal()
    {
        return $this->belongsTo(Jurnal::class, 'jurnal_id');
    }

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
}
