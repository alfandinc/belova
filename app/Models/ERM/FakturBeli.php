<?php

namespace App\Models\ERM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FakturBeli extends Model
{
    use HasFactory;
    protected $table = 'erm_fakturbeli';
    protected $fillable = [
        'permintaan_id', 'pemasok_id', 'no_faktur', 'no_permintaan', 'received_date', 'requested_date', 'due_date', 'ship_date', 'notes', 'bukti',
        'subtotal', 'global_diskon', 'global_pajak', 'ongkir', 'total', 'status', 'approved_by', 'replaced_fakturbeli_id', 'source_retur_id',
        'approved_at', 'created_by',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function approver()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    public function permintaan()
    {
        return $this->belongsTo(\App\Models\ERM\Permintaan::class, 'permintaan_id');
    }

    public function pemasok()
    {
        return $this->belongsTo(\App\Models\ERM\Pemasok::class, 'pemasok_id');
    }

    public function items()
    {
        return $this->hasMany(\App\Models\ERM\FakturBeliItem::class, 'fakturbeli_id');
    }

    public function returs()
    {
        return $this->hasMany(\App\Models\ERM\FakturRetur::class, 'fakturbeli_id');
    }

    public function replacementInvoices()
    {
        return $this->hasMany(self::class, 'replaced_fakturbeli_id');
    }

    public function replacedFaktur()
    {
        return $this->belongsTo(self::class, 'replaced_fakturbeli_id');
    }

    public function sourceRetur()
    {
        return $this->belongsTo(\App\Models\ERM\FakturRetur::class, 'source_retur_id');
    }

    /**
     * Net purchase price per unit of each line, [item_id => price], as Laporan Pembelian values a retur:
     * line total (after its own diskon/tax) minus its share of the global diskon plus its share of the
     * global pajak, divided by qty. Ongkir is not included. Uses the loaded items relation.
     */
    public function hargaSatuanNetto(): array
    {
        $line = function ($i) {
            if ($i->total_amount !== null) {
                return (float) $i->total_amount;
            }
            $bruto = (float) $i->qty * (float) $i->harga;
            $diskon = $i->diskon_type === 'percent' ? $bruto * (float) $i->diskon / 100 : (float) $i->diskon;
            $tax = $i->tax_type === 'percent' ? $bruto * (float) $i->tax / 100 : (float) $i->tax;
            return max($bruto - $diskon + $tax, 0);
        };

        $lines = $this->items->mapWithKeys(fn ($i) => [$i->id => $line($i)]);
        $sub = (float) $lines->sum();
        $globalDiskon = (float) $this->global_diskon;
        $globalPajak = (float) $this->global_pajak;

        $harga = [];
        foreach ($this->items as $i) {
            $nilai = $lines[$i->id];
            $porsi = $sub > 0 ? $nilai / $sub : 0;
            $netto = $nilai - $globalDiskon * $porsi + $globalPajak * $porsi;
            $harga[$i->id] = (float) $i->qty > 0 ? $netto / (float) $i->qty : 0.0;
        }

        return $harga;
    }
}
