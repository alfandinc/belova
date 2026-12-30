<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

/** Which account a kind of transaction goes to (KunciPemetaan). Company / unit 0 = applies to all. */
class Pemetaan extends Model
{
    protected $table = 'akuntansi_pemetaan';

    protected $fillable = ['kunci', 'rujukan', 'badan_usaha_id', 'unit_id', 'akun_id'];

    protected $casts = ['badan_usaha_id' => 'integer', 'unit_id' => 'integer', 'akun_id' => 'integer'];

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }
}
