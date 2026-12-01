<?php

namespace App\Models\ERM;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * One save of Master Pembelian prices (penawaran, update massal, upload Excel, faktur approve, edit, pembatalan).
 * tanggal_berlaku = when the price went up (typed by the user); created_at = when it was saved in the system.
 * Changes made inside MasterFakturBatch::jalankan() are written to erm_master_faktur_riwayat under this batch
 * (see MasterFaktur::booted); a change made outside one gets its own 'manual' batch.
 */
class MasterFakturBatch extends Model
{
    protected $table = 'erm_master_faktur_batch';

    public const SUMBER = [
        'awal' => 'Saldo awal',
        'manual' => 'Edit harga',
        'penawaran' => 'Input penawaran',
        'massal' => 'Update massal',
        'upload' => 'Upload Excel',
        'faktur' => 'Faktur di-approve',
        'batal' => 'Pembatalan update',
    ];

    protected $fillable = [
        'pemasok_id', 'sumber', 'tanggal_berlaku', 'keterangan', 'nama_file', 'jumlah_item',
        'created_by', 'batal_dari_batch_id', 'dibatalkan_at', 'dibatalkan_by',
    ];

    protected $casts = [
        'tanggal_berlaku' => 'date',
        'dibatalkan_at' => 'datetime',
        'jumlah_item' => 'integer',
    ];

    /** The batch changes are being recorded under (set only inside jalankan()). */
    private static ?self $aktif = null;

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pembatal()
    {
        return $this->belongsTo(User::class, 'dibatalkan_by');
    }

    public function riwayat()
    {
        return $this->hasMany(MasterFakturRiwayat::class, 'batch_id');
    }

    public function getSumberLabelAttribute(): string
    {
        return self::SUMBER[$this->sumber] ?? $this->sumber;
    }

    public static function aktif(): ?self
    {
        return self::$aktif;
    }

    /**
     * Run $fn with every Master Pembelian change recorded under one new batch. Call inside a DB transaction.
     * The batch is removed again when nothing actually changed.
     */
    public static function jalankan(array $attrs, callable $fn)
    {
        $batch = self::create($attrs + [
            'tanggal_berlaku' => now()->toDateString(),
            'created_by' => Auth::id(),
        ]);

        $sebelumnya = self::$aktif;
        self::$aktif = $batch;
        try {
            $result = $fn($batch);
        } finally {
            self::$aktif = $sebelumnya;
        }

        $jumlah = $batch->riwayat()->count();
        if ($jumlah === 0) {
            $batch->delete();
        } else {
            $batch->update(['jumlah_item' => $jumlah]);
        }

        return $result;
    }
}
