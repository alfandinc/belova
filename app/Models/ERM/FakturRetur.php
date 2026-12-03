<?php

namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FakturRetur extends Model
{
    use HasFactory;
    protected $table = 'erm_fakturretur';
    protected $fillable = [
        'fakturbeli_id', 'pemasok_id', 'no_retur', 'tanggal_retur', 'notes', 'status', 'approved_by',
        'approved_at', 'rejected_reason',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function fakturbeli()
    {
        return $this->belongsTo(FakturBeli::class, 'fakturbeli_id');
    }

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function items()
    {
        return $this->hasMany(FakturReturItem::class, 'fakturretur_id');
    }

    /** Faktur(s) made as a replacement for this retur (the supplier sent goods instead of a refund). */
    public function fakturPengganti()
    {
        return $this->hasMany(FakturBeli::class, 'source_retur_id');
    }

    /** Pengajuan dana (Inkaso) rows where this retur cut the payment. */
    public function pengajuanItems()
    {
        return $this->hasMany(\App\Models\Finance\FinancePengajuanDanaItem::class, 'fakturretur_id');
    }

    /**
     * The active (not declined) pengajuan Inkaso row that cut this retur, or null. A retur used that way
     * is settled as money, so it may not also get a faktur pengganti (and the other way round).
     */
    public function potonganInkasoAktif()
    {
        return $this->pengajuanItems()
            ->whereHas('pengajuan', function ($p) {
                $p->whereDoesntHave('approvals', fn ($a) => $a->whereIn('status', ['declined', 'rejected']));
            })
            ->with('pengajuan:id,kode_pengajuan')
            ->first();
    }

    /**
     * Value of the retur: qty x the faktur's net unit price (FakturBeli::hargaSatuanNetto).
     * Loads fakturbeli.items and items when they are not loaded yet.
     */
    public function nilai(): float
    {
        $this->loadMissing(['fakturbeli.items', 'items']);
        if (!$this->fakturbeli) {
            return 0.0;
        }
        $harga = $this->fakturbeli->hargaSatuanNetto();

        return round((float) $this->items->sum(fn ($i) => (float) $i->qty * ($harga[$i->fakturbeli_item_id] ?? 0)), 2);
    }
}
