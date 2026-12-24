<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ERM\Obat;
use App\Models\ERM\Tindakan;
use App\Models\Marketing\Promo;
use App\Models\Marketing\PromoItem;
use App\Models\Marketing\PromoVoucher;
use App\Support\Marketing\CampaignUsage;
use App\Support\Marketing\ItemUnit;
use App\Support\Marketing\MarketingAccess;
use App\Support\Marketing\VoucherPrint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PromoController extends Controller
{
    /** The list is the Promo tab of Timeline & Program. */
    public function index()
    {
        return app(RencanaTahunanController::class)->page('promo');
    }

    /** What the Promo tab needs besides its data. */
    public function viewData(): array
    {
        return ['kodeReady' => PromoVoucher::ready(), 'canManage' => MarketingAccess::isMarketing(Auth::user())];
    }

    /** Promos running in ?year (no start / end date = open on that side; every promo without ?year). */
    public function data(Request $request)
    {
        $year = $request->validate(['year' => 'nullable|integer|between:2000,2100'])['year'] ?? null;
        $promos = Promo::with('promoItems')
            ->when(PromoVoucher::ready(), fn ($q) => $q
                ->withCount(['vouchers as satuan_count' => fn ($v) => $v->kodeAsli()->whereNull('kuota'), 'vouchers as terpakai_count' => fn ($v) => $v->whereNotNull('dipakai_at')])
                ->withSum('vouchers as kuota_total', 'kuota'))
            ->when($year, fn ($q) => $q
                ->where(fn ($w) => $w->whereNull('start_date')->orWhere('start_date', '<=', $year . '-12-31'))
                ->where(fn ($w) => $w->whereNull('end_date')->orWhere('end_date', '>=', $year . '-01-01')))
            ->get();
        $units = ItemUnit::ofPromos();
        $campaigns = CampaignUsage::names('promo', $promos->pluck('id'));

        return response()->json(['data' => $promos->map(fn (Promo $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'description' => $p->description,
            'unit' => $units[$p->id] ?? null,
            'start' => $p->start_date?->toDateString(),
            'end' => $p->end_date?->toDateString(),
            'status' => match (true) {
                $p->status === 'active' => 'active',
                $p->start_date?->isFuture() => 'upcoming',
                $p->end_date?->isPast() => 'ended',
                default => 'inactive',
            },
            'campaign' => $campaigns[$p->id] ?? null,
            'items' => $p->promoItems->map(fn ($i) => [
                'jenis' => $i->item_type,
                'nama' => $this->getPromoItemInfo($i->item_type, (int) $i->item_id)['name'] ?? $i->item_type . ':' . $i->item_id,
                'tipe' => $i->resolved_discount_type,
                'nilai' => $i->resolved_discount_value,
            ])->values(),
            'kode' => $p->pakaiKode() ? ['jumlah' => (int) $p->satuan_count + (int) $p->kuota_total, 'terpakai' => (int) $p->terpakai_count] : null,
        ])->values()]);
    }

    public function show(Promo $promo)
    {
        $promo->load('promoItems');
        $data = $promo->toArray();
        $data['start_date'] = $promo->start_date ? $promo->start_date->format('Y-m-d') : null;
        $data['end_date'] = $promo->end_date ? $promo->end_date->format('Y-m-d') : null;
        $data['voucher_image_url'] = $promo->voucher_image ? asset('storage/' . $promo->voucher_image) : null;
        $data['jumlah_kode'] = $promo->pakaiKode() ? $promo->vouchers()->kodeAsli()->count() : 0;
        // include items with readable info (name will be fetched client-side if needed)
        $data['items'] = collect($promo->promoItems)->map(function($it){
            $itemInfo = $this->getPromoItemInfo($it->item_type, (int) $it->item_id);
            $discountType = $it->resolved_discount_type;
            $discountValue = $it->resolved_discount_value;
            $basePrice = round((float) ($itemInfo['base_price'] ?? 0), 2);
            $discountAmount = $it->calculateDiscountAmount($basePrice);
            return [
                'id' => $it->id,
                'item_type' => $it->item_type,
                'item_id' => $it->item_id,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_percent' => $discountType === 'percent' ? $discountValue : 0,
                'discount_label' => $this->formatDiscountLabel($discountType, $discountValue),
                'discount_amount' => $discountAmount,
                'base_price' => $basePrice,
                'discounted_price' => $it->calculateDiscountedPrice($basePrice),
                'name' => $itemInfo['name'] ?? null,
            ];
        })->values();

        return response()->json($data);
    }

    public function checkItemConflict(Request $request)
    {
        $data = $request->validate([
            'item_type' => 'required|string|in:tindakan,obat',
            'item_id' => 'required|integer',
            'promo_id' => 'nullable|integer',
            'cara_pakai' => 'nullable|string',
        ]);
        if (($data['cara_pakai'] ?? null) === 'kode') {
            return response()->json(['success' => true]);   // applies only with its code, so it can't clash
        }

        $conflictPromo = $this->findActivePromoConflict(
            $data['item_type'],
            (int) $data['item_id'],
            isset($data['promo_id']) ? (int) $data['promo_id'] : null
        );

        if ($conflictPromo) {
            return response()->json([
                'success' => false,
                'message' => 'Item ini sudah ada di promo aktif lain (' . $conflictPromo->name . ').',
                'promo_name' => $conflictPromo->name,
                'promo_id' => $conflictPromo->id,
            ], 409);
        }

        return response()->json(['success' => true]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Promo());
    }

    public function update(Request $request, Promo $promo)
    {
        return $this->save($request, $promo);
    }

    /** Everything is checked before anything is written, so a refused form leaves nothing behind. */
    private function save(Request $request, Promo $promo)
    {
        MarketingAccess::authorizePromo();
        $kode = $request->input('cara_pakai') === 'kode';
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => [$kode ? 'required' : 'nullable', 'date'] + ($request->input('start_date') ? [2 => 'after_or_equal:start_date'] : []),
            'cara_pakai' => 'nullable|in:otomatis,kode',
            'voucher_image' => 'nullable|image|mimes:jpg,jpeg,png|max:4096|dimensions:max_width=6000,max_height=6000',
            'hapus_gambar' => 'nullable|boolean',
        ] + ($kode && !$promo->exists ? PromoVoucherController::rules($request, false) : []), [
            'name.required' => 'Nama promo wajib diisi.',
            'end_date.required' => 'Promo dengan kode wajib punya tanggal berakhir.',
            'end_date.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
            'voucher_image.*' => 'Gambar voucher harus JPG atau PNG, maksimal 4 MB dan 6000 piksel.',
        ] + PromoVoucherController::messages());

        $items = null;
        if ($request->has('items')) {
            [$items, $validationError] = $this->normalizePromoItemsPayload(json_decode((string) $request->input('items'), true) ?: []);
            if ($validationError !== null) {
                return $validationError;
            }
            $problem = $this->validatePromoItemsAreActive($items)
                ?? ($kode ? null : $this->validatePromoItemsDoNotConflictWithActivePromos($items, $promo->id));
            if ($problem !== null) {
                return response()->json(['success' => false, 'message' => $problem], 422);
            }
        }

        $ready = PromoVoucher::ready();
        $attributes = collect($data)->only(['name', 'description', 'start_date', 'end_date'])->all();
        if ($ready) {
            if ($kode && !$items) {
                return response()->json(['success' => false, 'message' => 'Tambahkan minimal satu item, karena kode promo hanya memotong item yang ada di daftar.'], 422);
            }
            if (!$kode && $promo->exists && $promo->pakaiKode() && PromoVoucher::where('promo_id', $promo->id)->exists()) {
                return response()->json(['success' => false, 'message' => 'Promo ini sudah punya kode, jadi tidak bisa diubah menjadi otomatis.'], 422);
            }
            $attributes['cara_pakai'] = $kode ? 'kode' : 'otomatis';
        }

        $old = $promo->voucher_image;
        $new = $ready && $kode && $request->hasFile('voucher_image') ? $request->file('voucher_image')->store('promo-voucher', VoucherPrint::DISK) : null;
        if ($ready && ($new || $request->boolean('hapus_gambar'))) {
            $attributes['voucher_image'] = $new;
        }

        try {
            $jumlah = DB::transaction(function () use ($promo, $attributes, $items, $kode, $ready, $data) {
                $isNew = !$promo->exists;
                $promo->fill($attributes)->save();
                if ($items !== null) {
                    $promo->promoItems()->delete();
                    $promo->promoItems()->createMany($items);
                }

                return $ready && $kode && $isNew ? PromoVoucherController::buat($promo, $data) : 0;
            });
        } catch (\Throwable $e) {
            if ($new) {
                Storage::disk(VoucherPrint::DISK)->delete($new);
            }
            if ($e instanceof \DomainException) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            throw $e;
        }
        if ($old && $promo->voucher_image !== $old) {
            Storage::disk(VoucherPrint::DISK)->delete($old);
        }

        return response()->json(['success' => true, 'data' => $promo, 'kode_dibuat' => $jumlah]);
    }

    // status is computed from start/end dates; no toggle method required

    public function destroy(Promo $promo)
    {
        MarketingAccess::authorizePromo();
        if ($blocker = CampaignUsage::deleteBlocker('promo', (int) $promo->id)) {
            return response()->json(['success' => false, 'message' => $blocker], 422);
        }
        if (PromoVoucher::ready() && $promo->vouchers()->count() > $promo->vouchers()->free()->count()) {
            return response()->json(['success' => false, 'message' => 'Kode promo ini sudah ada yang dipakai, jadi promonya tidak bisa dihapus.'], 422);
        }
        DB::transaction(function () use ($promo) {
            CampaignUsage::release('promo', (int) $promo->id, (string) $promo->name);
            if (PromoVoucher::ready()) {
                $promo->vouchers()->delete();
            }
            $promo->delete();
        });
        if ($promo->voucher_image) {
            Storage::disk(VoucherPrint::DISK)->delete($promo->voucher_image);
        }

        return response()->json(['success' => true]);
    }

    private function validatePromoItemsAreActive(array $items): ?string
    {
        foreach ($items as $item) {
            $itemType = $item['item_type'] ?? null;
            $itemId = $item['item_id'] ?? null;

            if ($itemType === 'tindakan') {
                if (!Tindakan::where('id', $itemId)->where('is_active', true)->exists()) {
                    return 'Promo hanya bisa memakai tindakan yang aktif.';
                }
            }

            if ($itemType === 'obat') {
                if (!Obat::where('id', $itemId)->where('status_aktif', 1)->exists()) {
                    return 'Promo hanya bisa memakai obat yang aktif.';
                }
            }
        }

        return null;
    }

    private function validatePromoItemsDoNotConflictWithActivePromos(array $items, ?int $ignorePromoId): ?string
    {
        $seenKeys = [];

        foreach ($items as $item) {
            $itemType = (string) ($item['item_type'] ?? '');
            $itemId = (int) ($item['item_id'] ?? 0);
            if ($itemType === '' || $itemId <= 0) {
                continue;
            }

            $key = $itemType . '|' . $itemId;
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;

            $conflictPromo = $this->findActivePromoConflict($itemType, $itemId, $ignorePromoId);
            if ($conflictPromo) {
                $itemInfo = $this->getPromoItemInfo($itemType, $itemId);
                $itemName = $itemInfo['name'] ?? ($itemType . ' #' . $itemId);
                return 'Item ' . $itemName . ' sudah ada di promo aktif lain (' . $conflictPromo->name . ').';
            }
        }

        return null;
    }

    private function findActivePromoConflict(string $itemType, int $itemId, ?int $ignorePromoId = null): ?Promo
    {
        $today = now()->toDateString();

        return Promo::query()
            ->when(PromoVoucher::ready(), fn ($query) => $query->where('cara_pakai', '!=', 'kode'))
            ->when($ignorePromoId, function ($query) use ($ignorePromoId) {
                $query->where('id', '!=', $ignorePromoId);
            })
            ->whereHas('promoItems', function ($query) use ($itemType, $itemId) {
                $query->where('item_type', $itemType)
                    ->where('item_id', $itemId);
            })
            ->where(function ($query) use ($today) {
                $query->where(function ($q) use ($today) {
                    $q->whereNotNull('start_date')
                        ->whereNotNull('end_date')
                        ->where('start_date', '<=', $today)
                        ->where('end_date', '>=', $today);
                })->orWhere(function ($q) use ($today) {
                    $q->whereNotNull('start_date')
                        ->whereNull('end_date')
                        ->where('start_date', '<=', $today);
                })->orWhere(function ($q) use ($today) {
                    $q->whereNull('start_date')
                        ->whereNotNull('end_date')
                        ->where('end_date', '>=', $today);
                });
            })
            ->orderBy('id')
            ->first();
    }

    private function normalizePromoItemsPayload(array $items): array
    {
        $validator = Validator::make(['items' => $items], [
            'items.*.item_type' => 'required|string|in:tindakan,obat',
            'items.*.item_id' => 'required|integer',
            'items.*.discount_type' => 'required|string|in:percent,nominal',
            'items.*.discount_value' => 'required|numeric|min:0',
        ]);
        if ($validator->fails()) {
            return [[], response()->json(['success' => false, 'errors' => $validator->errors()], 422)];
        }

        $normalized = [];
        foreach ($items as $item) {
            $discountType = strtolower(trim((string) ($item['discount_type'] ?? 'percent')));
            $discountValue = round((float) ($item['discount_value'] ?? 0), 2);
            if ($discountValue <= 0) {
                $nama = $this->getPromoItemInfo((string) $item['item_type'], (int) $item['item_id'])['name'] ?? 'Item';
                return [[], response()->json(['success' => false, 'message' => 'Diskon ' . $nama . ' masih 0. Isi diskonnya atau hapus dari daftar.'], 422)];
            }
            if ($discountType === 'percent' && $discountValue > 100) {
                return [[], response()->json(['success' => false, 'message' => 'Diskon persen tidak boleh lebih dari 100%.'], 422)];
            }

            $normalized[] = [
                'item_type' => $item['item_type'],
                'item_id' => (int) $item['item_id'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_percent' => $discountType === 'percent' ? $discountValue : 0,
            ];
        }

        return [$normalized, null];
    }

    private function getPromoItemInfo(string $itemType, int $itemId): array
    {
        try {
            if ($itemType === 'tindakan') {
                $tindakan = Tindakan::find($itemId);
                if ($tindakan) {
                    return [
                        'name' => (string) $tindakan->nama,
                        'base_price' => (float) ($tindakan->harga ?? $tindakan->harga_diskon ?? 0),
                    ];
                }
            }

            if ($itemType === 'obat') {
                $obat = Obat::withInactive()->find($itemId);
                if ($obat) {
                    return [
                        'name' => (string) $obat->nama,
                        'base_price' => (float) ($obat->harga_nonfornas ?? $obat->harga_net ?? 0),
                    ];
                }
            }
        } catch (\Exception $e) {
            return [];
        }

        return [];
    }

    private function formatDiscountLabel(string $discountType, float $discountValue): string
    {
        if ($discountType === 'nominal') {
            return 'Rp ' . number_format($discountValue, 0, ',', '.');
        }

        return number_format($discountValue, 2) . '%';
    }
}
