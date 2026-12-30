<?php

namespace App\Models\Akuntansi;

use App\Support\Akuntansi\KategoriAkun;
use Illuminate\Database\Eloquent\Model;

/** Ledger account. One chart for every company; a kas/bank account belongs to one company through KasBank. */
class Akun extends Model
{
    protected $table = 'akuntansi_akun';

    protected $fillable = ['parent_id', 'kode', 'nama', 'kategori', 'saldo_normal', 'is_induk', 'is_active'];

    protected $casts = ['parent_id' => 'integer', 'is_induk' => 'boolean', 'is_active' => 'boolean'];

    public function anak()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function kasBank()
    {
        return $this->hasOne(KasBank::class, 'akun_id');
    }

    public function baris()
    {
        return $this->hasMany(JurnalBaris::class, 'akun_id');
    }

    public function pemetaan()
    {
        return $this->hasMany(Pemetaan::class, 'akun_id');
    }

    public function label(): string
    {
        return $this->kode . ' ' . $this->nama;
    }

    public function isNeraca(): bool
    {
        return KategoriAkun::isNeraca($this->kategori);
    }
}
