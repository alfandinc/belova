<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

/** One run over every transaction (nightly, or the "Proses sekarang" button). */
class Proses extends Model
{
    public $timestamps = false;

    protected $table = 'akuntansi_proses';

    protected $guarded = ['id'];

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime'];

    public static function terakhir(): ?self
    {
        return self::whereNotNull('selesai')->latest('id')->first();
    }
}
