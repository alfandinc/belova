<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/** One need of a program (ads budget, print material, …): qty × harga = subtotal; realisasi = what was spent. */
class ProgramKebutuhan extends Model
{
    protected $table = 'marketing_program_kebutuhan';

    public const KATEGORI = [
        'ads' => 'Iklan / Ads',
        'cetak' => 'Materi cetak',
        'produksi' => 'Produksi konten',
        'merchandise' => 'Merchandise / hadiah',
        'event' => 'Event / venue',
        'fee' => 'Fee pihak ketiga (KOL, fotografer)',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = ['program_id', 'campaign_id', 'linkable_type', 'linkable_id', 'kategori', 'nama', 'qty', 'satuan', 'harga', 'subtotal', 'realisasi', 'catatan', 'urutan'];

    protected $casts = [
        'qty' => 'float',
        'harga' => 'float',
        'subtotal' => 'float',
        'realisasi' => 'float',
        'urutan' => 'integer',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}
