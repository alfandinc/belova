<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    use HasFactory;

    protected $table = 'marketing_promos';

    protected $fillable = [
        'name',
        'description',
        'start_date',
        'end_date',
        // otomatis: discount applies by itself; kode: only with one of its codes (PromoVoucher)
        'cara_pakai',
        // kode only
        'voucher_image',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function promoItems()
    {
        return $this->hasMany(PromoItem::class, 'promo_id');
    }

    public function vouchers()
    {
        return $this->hasMany(PromoVoucher::class, 'promo_id');
    }

    public function pakaiKode(): bool
    {
        return $this->cara_pakai === 'kode';
    }

    /** What each listed item gets, e.g. "Facial Glow (20%)". */
    public function itemLabels(): array
    {
        $ids = fn (string $type) => $this->promoItems->where('item_type', $type)->pluck('item_id');
        $nama = [
            'tindakan' => \App\Models\ERM\Tindakan::whereIn('id', $ids('tindakan'))->pluck('nama', 'id'),
            'obat' => \App\Models\ERM\Obat::withInactive()->whereIn('id', $ids('obat'))->pluck('nama', 'id'),
        ];

        return $this->promoItems->map(fn ($i) => ($nama[$i->item_type][$i->item_id] ?? 'Item') . ' (' . self::besar($i) . ')')->values()->all();
    }

    /** "Diskon 20% Facial Glow", or how many items when there are more. */
    public function potonganLabel(): string
    {
        if ($this->promoItems->count() === 1) {
            $item = $this->promoItems->first();
            $nama = $item->item_type === 'tindakan'
                ? \App\Models\ERM\Tindakan::whereKey($item->item_id)->value('nama')
                : \App\Models\ERM\Obat::withInactive()->whereKey($item->item_id)->value('nama');

            return 'Diskon ' . self::besar($item) . ($nama ? ' ' . $nama : '');
        }

        return 'Diskon untuk ' . $this->promoItems->count() . ' item pilihan';
    }

    private static function besar(PromoItem $item): string
    {
        $v = $item->resolved_discount_value;

        return $item->resolved_discount_type === 'percent'
            ? rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%'
            : 'Rp ' . number_format($v, 0, ',', '.');
    }

    public function events()
    {
        return $this->belongsToMany(MarketingEvent::class, 'marketing_event_promos', 'promo_id', 'event_id')
            ->withTimestamps();
    }

    // Computed status based on current date and promo periode
    public function getStatusAttribute()
    {
        $now = \Carbon\Carbon::now()->startOfDay();
        $start = $this->start_date ? \Carbon\Carbon::parse($this->start_date)->startOfDay() : null;
        $end = $this->end_date ? \Carbon\Carbon::parse($this->end_date)->endOfDay() : null;

        if ($start && $end) {
            return ($now->between($start, $end)) ? 'active' : 'inactive';
        }
        if ($start && !$end) {
            return $now->gte($start) ? 'active' : 'inactive';
        }
        if (!$start && $end) {
            return $now->lte($end) ? 'active' : 'inactive';
        }
        // No dates defined: treat as inactive by default
        return 'inactive';
    }
}
