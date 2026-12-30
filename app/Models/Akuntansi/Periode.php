<?php

namespace App\Models\Akuntansi;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** One month of a company's books. Closed = nothing can be posted in it. */
class Periode extends Model
{
    protected $table = 'akuntansi_periode';

    protected $fillable = ['badan_usaha_id', 'tahun', 'bulan', 'ditutup_at', 'ditutup_oleh'];

    protected $casts = ['badan_usaha_id' => 'integer', 'tahun' => 'integer', 'bulan' => 'integer', 'ditutup_at' => 'datetime'];

    public function badanUsaha()
    {
        return $this->belongsTo(BadanUsaha::class, 'badan_usaha_id');
    }

    public function penutup()
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function isTutup(): bool
    {
        return $this->ditutup_at !== null;
    }

    public function awal(): Carbon
    {
        return Carbon::create($this->tahun, $this->bulan, 1)->startOfDay();
    }

    public function label(): string
    {
        return $this->awal()->locale('id')->translatedFormat('F Y');
    }

    /** Journals dated in this month. */
    public function jurnal()
    {
        return Jurnal::where('badan_usaha_id', $this->badan_usaha_id)
            ->whereBetween('tanggal', [$this->awal()->toDateString(), $this->awal()->endOfMonth()->toDateString()]);
    }
}
