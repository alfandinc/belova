<?php

namespace App\Support\Marketing;

use App\Models\ERM\ResepFarmasi;
use App\Models\ERM\RiwayatTindakan;
use App\Models\ERM\Tindakan;
use App\Models\ERM\Visitation;
use App\Models\Finance\Billing;
use App\Models\Finance\Invoice;
use App\Models\Marketing\Promo;
use App\Models\Marketing\PromoVoucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Promo codes: making them, holding one for a visit, and what they take off the bill. */
class PromoVouchers
{
    public const MAX_SEKALI = 500;

    /** No 0/O, 1/I/L: codes are read out and typed at the counter. */
    private const HURUF = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function awalan(string $value): string
    {
        return substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($value)), 0, 10);
    }

    /** Typed or scanned: upper case, without spaces. */
    public static function normal(string $kode): string
    {
        return strtoupper(preg_replace('/\s+/', '', $kode));
    }

    public static function generate(Promo $promo, int $jumlah, string $awalan = ''): int
    {
        $awalan = self::awalan($awalan);
        $max = strlen(self::HURUF) - 1;

        return DB::transaction(function () use ($promo, $jumlah, $awalan, $max) {
            $codes = [];
            while (count($codes) < $jumlah) {
                $new = [];
                while (count($codes) + count($new) < $jumlah) {
                    $acak = '';
                    for ($i = 0; $i < 6; $i++) {
                        $acak .= self::HURUF[random_int(0, $max)];
                    }
                    $new[($awalan !== '' ? $awalan . '-' : '') . $acak] = true;
                }
                foreach (PromoVoucher::whereIn('kode', array_map('strval', array_keys($new)))->pluck('kode') as $taken) {
                    unset($new[$taken]);
                }
                $codes += $new;
            }
            $now = now();
            foreach (array_chunk(array_keys($codes), 200) as $chunk) {
                PromoVoucher::insert(array_map(fn ($kode) => [
                    'promo_id' => $promo->id, 'kode' => (string) $kode, 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
                ], $chunk));
            }

            return count($codes);
        });
    }

    /**
     * One code for many patients.
     *
     * @throws \DomainException when the code exists already
     */
    public static function buatBersama(Promo $promo, string $kode, int $kuota): PromoVoucher
    {
        $kode = self::normal($kode);
        if (PromoVoucher::where('kode', $kode)->exists()) {
            throw new \DomainException('Kode "' . $kode . '" sudah ada. Pakai kode lain.');
        }

        return PromoVoucher::create(['promo_id' => $promo->id, 'kode' => $kode, 'kuota' => $kuota, 'created_by' => Auth::id()]);
    }

    /** The code held by this visit, with its promo. */
    public static function forVisitation($visitationId): ?PromoVoucher
    {
        if (!$visitationId || !PromoVoucher::ready()) {
            return null;
        }

        return PromoVoucher::with('promo')->where('visitation_id', (string) $visitationId)->orderByDesc('id')->get()
            ->first(fn ($v) => $v->promo && $v->promo->pakaiKode());
    }

    /**
     * Hold a code for a visit. Call inside a transaction, with the visit row locked.
     *
     * @throws \DomainException with a message for the kasir
     */
    public static function claim(string $kode, $visitationId): PromoVoucher
    {
        $kode = self::normal($kode);
        $v = $kode === '' ? null : PromoVoucher::with('promo', 'visitation')->kodeAsli()->where('kode', $kode)->lockForUpdate()->first();
        if (!$v || !$v->promo || !$v->promo->pakaiKode()) {
            throw new \DomainException('Kode "' . $kode . '" tidak ditemukan. Periksa kembali penulisannya.');
        }
        $held = self::forVisitation($visitationId);
        if ($held && in_array($v->id, [$held->id, (int) $held->induk_id], true)) {
            return $held;
        }
        if ($held) {
            throw new \DomainException('Kunjungan ini sudah memakai kode ' . $held->kode . '. Lepas dulu kode itu untuk memakai kode lain.');
        }
        if ($v->isBersama()) {
            self::assertMasaBerlaku($v->promo);

            return self::claimBersama($v, (string) $visitationId);
        }
        if ($v->dipakai_at) {
            throw new \DomainException('Kode ini sudah dipakai pada ' . $v->dipakai_at->translatedFormat('j F Y') . '.');
        }
        if (!$v->isFree()) {
            throw new \DomainException('Kode ini sedang dipakai di billing kunjungan lain.');
        }
        self::assertMasaBerlaku($v->promo);
        if ($v->visitation_id) {
            self::release($v->visitation_id);   // held by a cancelled visit: its bill must not keep the discount
        }

        $v->update(['visitation_id' => (string) $visitationId, 'invoice_id' => null, 'diklaim_oleh' => Auth::id(), 'diklaim_at' => now()]);

        return $v;
    }

    /**
     * A use of a shared code: 1x per patient per promo (whichever of its shared codes), as long as there is quota.
     * The counts are locking reads: a plain read could miss a use saved by another kasir a moment ago.
     */
    private static function claimBersama(PromoVoucher $induk, string $visitationId): PromoVoucher
    {
        Promo::whereKey($induk->promo_id)->lockForUpdate()->first(); // one claim at a time per promo
        $pasienId = Visitation::whereKey($visitationId)->value('pasien_id');
        if (!$pasienId) {
            throw new \DomainException('Kode ini berlaku 1 kali per pasien. Isi dulu data pasien di kunjungan ini.');
        }
        // uses held by a cancelled visit give their place back
        foreach (PromoVoucher::where('promo_id', $induk->promo_id)->whereNotNull('induk_id')->free()->pluck('visitation_id') as $batal) {
            self::release($batal);
        }

        $lama = PromoVoucher::where('promo_id', $induk->promo_id)->whereNotNull('induk_id')
            ->whereIn('visitation_id', Visitation::where('pasien_id', $pasienId)->pluck('id'))->lockForUpdate()->first();
        if ($lama) {
            throw new \DomainException($lama->dipakai_at
                ? 'Pasien ini sudah memakai kode promo ini pada ' . $lama->dipakai_at->translatedFormat('j F Y') . '. Berlaku 1 kali per pasien.'
                : 'Pasien ini sudah memasukkan kode promo ini di billing kunjungan lain.');
        }
        if (PromoVoucher::where('induk_id', $induk->id)->lockForUpdate()->count() >= $induk->kuota) {
            throw new \DomainException('Kuota kode ' . $induk->kode . ' sudah habis (' . number_format($induk->kuota, 0, ',', '.') . ' pasien).');
        }

        return PromoVoucher::create([
            'promo_id' => $induk->promo_id, 'induk_id' => $induk->id, 'kode' => $induk->kode . '#' . Str::random(12),
            'visitation_id' => $visitationId, 'diklaim_oleh' => Auth::id(), 'diklaim_at' => now(), 'created_by' => Auth::id(),
        ])->setRelation('promo', $induk->promo);
    }

    public static function assertMasaBerlaku(Promo $promo): void
    {
        $today = Carbon::today();
        if ($promo->start_date && $today->lt($promo->start_date)) {
            throw new \DomainException('Kode ini baru berlaku mulai ' . $promo->start_date->translatedFormat('j F Y') . '.');
        }
        if (!$promo->end_date || $today->gt($promo->end_date)) {
            throw new \DomainException('Masa berlaku kode ini sudah habis' . ($promo->end_date ? ' pada ' . $promo->end_date->translatedFormat('j F Y') : '') . '.');
        }
    }

    /** Give the code back, with everything it took off (not after payment: that is Batal Bayar). */
    public static function release($visitationId): void
    {
        if (!PromoVoucher::ready()) {
            return;
        }
        $visitationId = (string) $visitationId;
        foreach (PromoVoucher::with('promo')->where('visitation_id', $visitationId)->whereNull('dipakai_at')->get() as $v) {
            if ($v->promo && !Invoice::isLockedForVisitation($visitationId)) {
                self::hapusPotongan($v->promo, $visitationId);
            }
            if ($v->induk_id) {
                $v->delete();   // a use of a shared code: its place in the quota is free again
                continue;
            }
            $v->update(['visitation_id' => null, 'invoice_id' => null, 'diklaim_oleh' => null, 'diklaim_at' => null]);
        }
    }

    /** Rows saved while the code was in use hold its discount: back without it. */
    private static function hapusPotongan(Promo $promo, string $visitationId): void
    {
        foreach (Billing::withTrashed()->where('visitation_id', $visitationId)->where('promo_id', $promo->id)->get() as $billing) {
            $diskon = 0.0;
            if (in_array($billing->billable_type, [RiwayatTindakan::class, Tindakan::class], true)) {
                // the tindakan's own discount counts again
                $tindakan = $billing->billable_type === Tindakan::class ? $billing->billable : $billing->billable?->tindakan;
                if ($tindakan && $tindakan->diskon_active && (float) $tindakan->harga_diskon > 0 && (float) $tindakan->harga_diskon < (float) $tindakan->harga) {
                    $diskon = (float) $tindakan->harga - (float) $tindakan->harga_diskon;
                }
            }
            $billing->update(['diskon' => $diskon, 'diskon_type' => $diskon > 0 ? 'nominal' : null, 'promo_id' => null]);
            if ($billing->billable_type === ResepFarmasi::class && $billing->billable) {
                $billing->billable->update(['diskon' => 0, 'total' => (float) $billing->jumlah * max(1, (float) $billing->qty)]);
            }
        }
    }

    /** A payment was voided: the visit still holds the code, but it is no longer used up. */
    public static function unuse(int $invoiceId): void
    {
        if (PromoVoucher::ready()) {
            PromoVoucher::where('invoice_id', $invoiceId)->update(['invoice_id' => null, 'dipakai_at' => null]);
        }
    }

    /**
     * The code an invoice was made with and what it took off, for the printed nota (null: no code, or it took nothing off).
     *
     * @return array{kode: string, hemat: float}|null
     */
    public static function untukInvoice(Invoice $invoice): ?array
    {
        if (!PromoVoucher::ready()) {
            return null;
        }
        $hemat = DB::table('finance_invoice_items')->where('invoice_id', $invoice->id)->whereNotNull('promo_id')
            ->groupBy('promo_id')->selectRaw('promo_id, SUM(GREATEST(0, unit_price * quantity - final_amount)) as hemat')->pluck('hemat', 'promo_id');
        if ($hemat->isEmpty()) {
            return null;
        }
        // before payment the code is only held by the visit
        $v = PromoVoucher::whereIn('promo_id', $hemat->keys())->where(fn ($q) => $q->where('invoice_id', $invoice->id)
            ->when($invoice->visitation_id, fn ($w, $id) => $w->orWhere(fn ($x) => $x->whereNull('invoice_id')->where('visitation_id', (string) $id))))
            ->orderByDesc('invoice_id')->first();
        $nilai = $v ? (float) $hemat[$v->promo_id] : 0.0;

        return $nilai > 0 ? ['kode' => $v->kode, 'hemat' => $nilai] : null;
    }

    /** What the billing page needs to show the code; its discounts come with the billing rows. */
    public static function untukBilling(?PromoVoucher $v): ?array
    {
        return $v ? [
            'kode' => $v->kode,
            'promo_id' => (int) $v->promo_id,
            'promo' => $v->promo->name,
            'keterangan' => $v->promo->potonganLabel(),
            'item' => $v->promo->itemLabels(),
        ] : null;
    }
}
