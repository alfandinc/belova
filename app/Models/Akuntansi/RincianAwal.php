<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

/** What an opening balance is made of: an unpaid invoice, or the unused sessions of a package. */
class RincianAwal extends Model
{
    protected $table = 'akuntansi_rincian_awal';

    protected $fillable = ['badan_usaha_id', 'jenis', 'sumber_id', 'akun_id', 'nilai'];

    protected $casts = ['badan_usaha_id' => 'integer', 'sumber_id' => 'integer', 'akun_id' => 'integer', 'nilai' => 'decimal:2'];
}
