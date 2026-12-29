<?php

namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StokOpnameItem extends Model
{
    use HasFactory;
    protected $table = 'erm_stok_opname_items';
    protected $fillable = [
        'stok_opname_id',
        'obat_id',
        'batch_id', // Reference to ObatStokGudang
        'batch_name',
        'expiration_date',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'notes',
        'batch_snapshot',
        'dihitung_oleh', // user who counted it
        'dihitung_at',
        'hpp', // at Submit; NULL while the opname runs (then the master HPP counts)
    ];

    protected $casts = [
        'batch_snapshot' => 'array',
        'stok_sistem' => 'decimal:2',
        'stok_fisik' => 'decimal:2',
        'selisih' => 'decimal:2',
        'dihitung_at' => 'datetime',
        'hpp' => 'decimal:2',
    ];

    public function stokOpname()
    {
        return $this->belongsTo(StokOpname::class, 'stok_opname_id');
    }
    public function obat()
    {
        // Include inactive obat: an obat turned off during / after the opname keeps its nama and hpp here
        return $this->belongsTo(Obat::class, 'obat_id')->withInactive();
    }

    public function obatStokGudang()
    {
        return $this->belongsTo(ObatStokGudang::class, 'batch_id');
    }
}
