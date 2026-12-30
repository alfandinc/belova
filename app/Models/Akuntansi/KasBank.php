<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

/** A company's own cash box or bank account; every one has its own ledger account. */
class KasBank extends Model
{
    public const JENIS = ['kas' => 'Kas', 'bank' => 'Bank', 'ewallet' => 'E-wallet'];

    protected $table = 'akuntansi_kas_bank';

    protected $fillable = ['badan_usaha_id', 'akun_id', 'jenis', 'nama', 'nama_bank', 'no_rekening', 'atas_nama', 'is_active'];

    protected $casts = ['badan_usaha_id' => 'integer', 'akun_id' => 'integer', 'is_active' => 'boolean'];

    public function badanUsaha()
    {
        return $this->belongsTo(BadanUsaha::class, 'badan_usaha_id');
    }

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'akun_id');
    }
}
