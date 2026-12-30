<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** A company with its own books. Its clinics are units (Unit). */
class BadanUsaha extends Model
{
    protected $table = 'akuntansi_badan_usaha';

    protected $fillable = ['nama', 'kode', 'npwp', 'is_pkp', 'tanggal_mulai', 'is_active'];

    protected $casts = ['is_pkp' => 'boolean', 'tanggal_mulai' => 'date', 'is_active' => 'boolean'];

    /** The tables come with a migration. */
    public static function siap(): bool
    {
        static $siap;

        return $siap ??= Schema::hasTable('akuntansi_riwayat');
    }

    public function unit()
    {
        return $this->hasMany(Unit::class, 'badan_usaha_id');
    }

    public function kasBank()
    {
        return $this->hasMany(KasBank::class, 'badan_usaha_id');
    }

    public function periode()
    {
        return $this->hasMany(Periode::class, 'badan_usaha_id');
    }

    public function jurnal()
    {
        return $this->hasMany(Jurnal::class, 'badan_usaha_id');
    }
}
