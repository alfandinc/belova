<?php

namespace App\Models\Marketing;

use App\Models\ERM\Visitation;
use App\Models\Finance\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * One promo code, good for one visit. visitation_id: entered in that visit's billing; dipakai_at: the payment
 * was processed. A code entered for a visit that was cancelled or deleted before payment is free again.
 *
 * A shared code (kuota set) is never held itself: every visit using it gets a row of its own (induk_id), which billing
 * treats like any other code. Its stored kode is "GLOW50#random" (the column is unique), read back as "GLOW50".
 */
class PromoVoucher extends Model
{
    protected $table = 'marketing_promo_vouchers';

    protected $fillable = ['promo_id', 'kode', 'kuota', 'induk_id', 'visitation_id', 'invoice_id', 'diklaim_oleh', 'diklaim_at', 'dipakai_at', 'created_by'];

    protected $casts = ['kuota' => 'integer', 'diklaim_at' => 'datetime', 'dipakai_at' => 'datetime'];

    /** False until the migrations have run, so billing keeps working in between. */
    public static function ready(): bool
    {
        static $ready;

        return $ready ??= Schema::hasTable('marketing_promo_vouchers') && Schema::hasColumn('marketing_promo_vouchers', 'induk_id');
    }

    public function getKodeAttribute($value): string
    {
        return explode('#', (string) $value)[0];
    }

    public function isBersama(): bool
    {
        return $this->kuota !== null;
    }

    /** The shared code this row is a use of. */
    public function induk()
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    /** Uses of a shared code. */
    public function pemakaian()
    {
        return $this->hasMany(self::class, 'induk_id');
    }

    /** The codes themselves, without the uses of shared ones. */
    public function scopeKodeAsli($query)
    {
        return $query->whereNull('induk_id');
    }

    /** Held in a billing or used up: the opposite of free(). */
    public function scopeTerpegang($query)
    {
        return $query->where(fn ($q) => $q->whereNotNull('dipakai_at')
            ->orWhereHas('visitation', fn ($v) => $v->where(fn ($s) => $s->whereNull('status_kunjungan')
                ->orWhere('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN))));
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

    public function visitation()
    {
        return $this->belongsTo(Visitation::class, 'visitation_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function pengklaim()
    {
        return $this->belongsTo(User::class, 'diklaim_oleh');
    }

    /** Nobody holds it: never entered, or entered for a visit that no longer goes on. */
    public function isFree(): bool
    {
        if ($this->dipakai_at) {
            return false;
        }

        return !$this->visitation_id || !$this->visitation
            || (int) $this->visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN;
    }

    /** The same rule as isFree(), as a query. */
    public function scopeFree($query)
    {
        return $query->whereNull('dipakai_at')->where(fn ($q) => $q->whereNull('visitation_id')
            ->orWhereDoesntHave('visitation', fn ($v) => $v->where(fn ($s) => $s->whereNull('status_kunjungan')
                ->orWhere('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN))));
    }
}
