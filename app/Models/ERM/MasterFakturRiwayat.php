<?php

namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Harga / diskon / isi per box of one obat + pemasok before and after one change (erm_master_faktur_riwayat).
 * Written by MasterFaktur model events; who and when (tanggal naik + system time) are on the batch.
 */
class MasterFakturRiwayat extends Model
{
    protected $table = 'erm_master_faktur_riwayat';

    public const AKSI = [
        'awal' => 'Saldo awal',
        'buat' => 'Baru',
        'ubah' => 'Diubah',
        'hapus' => 'Dihapus',
    ];

    private const FIELDS = ['harga', 'diskon', 'diskon_type', 'qty_per_box'];

    protected $fillable = [
        'batch_id', 'master_faktur_id', 'obat_id', 'pemasok_id', 'aksi',
        'harga_lama', 'harga_baru', 'diskon_lama', 'diskon_baru',
        'diskon_type_lama', 'diskon_type_baru', 'qty_per_box_lama', 'qty_per_box_baru',
    ];

    protected $casts = [
        'harga_lama' => 'float',
        'harga_baru' => 'float',
        'diskon_lama' => 'float',
        'diskon_baru' => 'float',
        'qty_per_box_lama' => 'integer',
        'qty_per_box_baru' => 'integer',
    ];

    public function batch()
    {
        return $this->belongsTo(MasterFakturBatch::class, 'batch_id');
    }

    public function obat()
    {
        return $this->belongsTo(Obat::class, 'obat_id')->withoutGlobalScope('active');
    }

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    /**
     * Record a created / updated / deleted Master Pembelian row. Called from the model events, so getOriginal()
     * still holds the values before the save. An update that changes none of the price fields is not recorded.
     */
    public static function catat(MasterFaktur $mf, string $aksi): void
    {
        $lama = $aksi === 'buat' ? null : self::values($mf->getOriginal());
        $baru = $aksi === 'hapus' ? null : self::values($mf->getAttributes());
        if ($aksi === 'ubah' && $lama == $baru) {
            return;
        }

        $batch = MasterFakturBatch::aktif() ?? MasterFakturBatch::create([
            'pemasok_id' => $mf->pemasok_id,
            'sumber' => 'manual',
            'tanggal_berlaku' => now()->toDateString(),
            'jumlah_item' => 1,
            'created_by' => Auth::id(),
        ]);

        $row = [
            'batch_id' => $batch->id,
            'master_faktur_id' => $mf->id,
            'obat_id' => $mf->obat_id,
            'pemasok_id' => $mf->pemasok_id,
            'aksi' => $aksi,
        ];
        foreach (self::FIELDS as $f) {
            $row[$f . '_lama'] = $lama[$f] ?? null;
            $row[$f . '_baru'] = $baru[$f] ?? null;
        }
        self::create($row);
    }

    /** Price fields normalised for comparing ("35000.00" == 35000). */
    public static function values(array $attrs): array
    {
        return [
            'harga' => round((float) ($attrs['harga'] ?? 0), 2),
            'diskon' => round((float) ($attrs['diskon'] ?? 0), 2),
            'diskon_type' => ($attrs['diskon_type'] ?? 'nominal') === 'percent' ? 'percent' : 'nominal',
            'qty_per_box' => (int) ($attrs['qty_per_box'] ?? 0),
        ];
    }
}
