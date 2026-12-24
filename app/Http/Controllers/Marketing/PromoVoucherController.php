<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Promo;
use App\Models\Marketing\PromoVoucher;
use App\Support\Marketing\KodeHasil;
use App\Support\Marketing\MarketingAccess;
use App\Support\Marketing\PromoVouchers;
use App\Support\Marketing\VoucherPrint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The codes of a promo, for one patient each or shared: list, make more, print, download one, remove unused ones. */
class PromoVoucherController extends Controller
{
    private const MAX_KUOTA = 100000;

    public function index(Promo $promo)
    {
        $semua = PromoVoucher::with(['visitation:id,status_kunjungan,pasien_id', 'visitation.pasien:id,nama', 'invoice:id,invoice_number', 'pengklaim:id,name'])
            ->where('promo_id', $promo->id)->orderByDesc('id')->get();
        $pakai = $semua->whereNotNull('induk_id')->reject->isFree();

        $hasil = KodeHasil::of($promo);
        $uang = fn (int $id) => $hasil[$id] ?? ['pasien_baru' => 0, 'potongan' => 0, 'omset' => 0];
        $satuan = $semua->filter(fn (PromoVoucher $v) => !$v->isBersama() && !$v->induk_id);
        $satuanTerpakai = $satuan->whereNotNull('dipakai_at')->count();
        $satuanSisa = $satuan->filter->isFree()->count();

        // single codes and the uses of shared ones; codes still to be given out are only for who hands them out
        $boleh = MarketingAccess::isMarketing(Auth::user());
        $rows = $semua->filter(fn (PromoVoucher $v) => !$v->isBersama() && !(($v->induk_id || !$boleh) && $v->isFree()))->map(function (PromoVoucher $v) {
            $status = $v->dipakai_at ? 'terpakai' : ($v->isFree() ? 'tersedia' : 'billing');
            $held = $status !== 'tersedia';

            return [
                'id' => $v->id,
                'kode' => $v->kode,
                'status' => $status,
                'pasien' => $held ? $v->visitation?->pasien?->nama : null,
                'invoice' => $held ? $v->invoice?->invoice_number : null,
                'oleh' => $held ? $v->pengklaim?->name : null,
                'tanggal' => $held ? ($v->dipakai_at ?? $v->diklaim_at)?->translatedFormat('j M Y H:i') : null,
            ];
        })->values();

        return response()->json([
            'promo' => ['id' => $promo->id, 'nama' => $promo->name, 'keterangan' => $promo->potonganLabel(), 'berakhir' => $this->berakhir($promo)],
            'satuan' => $satuan->isEmpty() ? null : ['jumlah' => $satuan->count(), 'terpakai' => $satuanTerpakai, 'billing' => $satuan->count() - $satuanTerpakai - $satuanSisa, 'sisa' => $satuanSisa] + $uang(0),
            'bersama' => $semua->filter->isBersama()->map(function (PromoVoucher $v) use ($pakai, $uang) {
                $milik = $pakai->where('induk_id', $v->id);
                $terpakai = $milik->whereNotNull('dipakai_at')->count();

                return ['id' => $v->id, 'kode' => $v->kode, 'kuota' => $v->kuota, 'terpakai' => $terpakai, 'billing' => $milik->count() - $terpakai, 'sisa' => max(0, $v->kuota - $milik->count())] + $uang((int) $v->id);
            })->values(),
            'kode' => $rows,
        ]);
    }

    public function store(Request $request, Promo $promo)
    {
        MarketingAccess::authorizePromo();
        $data = $request->validate(self::rules($request, true), self::messages());
        abort_unless($promo->pakaiKode(), 422, 'Promo ini tidak memakai kode.');
        if ($this->berakhir($promo)) {
            return response()->json(['message' => 'Masa berlaku promo sudah habis. Perpanjang periodenya dulu.'], 422);
        }
        try {
            $n = self::buat($promo, $data);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'message' => $n . ' kode dibuat.']);
    }

    /**
     * Makes the codes asked for in a validated form.
     *
     * @throws \DomainException
     */
    public static function buat(Promo $promo, array $data): int
    {
        if (($data['jenis_kode'] ?? 'satuan') === 'bersama') {
            PromoVouchers::buatBersama($promo, $data['kode_bersama'], (int) $data['kuota']);

            return 1;
        }

        return empty($data['jumlah_kode']) ? 0 : PromoVouchers::generate($promo, (int) $data['jumlah_kode'], (string) ($data['awalan_kode'] ?? ''));
    }

    /** Quota of a shared code: more patients, or down to what is used already (which stops it). */
    public function update(Request $request, PromoVoucher $voucher)
    {
        MarketingAccess::authorizePromo();
        abort_unless($voucher->isBersama(), 404);
        $data = $request->validate(['kuota' => 'required|integer|min:1|max:' . self::MAX_KUOTA], self::messages());

        return DB::transaction(function () use ($voucher, $data) {
            Promo::whereKey($voucher->promo_id)->lockForUpdate()->first();
            $dipakai = $voucher->pemakaian()->terpegang()->count();
            if ($data['kuota'] < $dipakai) {
                return response()->json(['message' => 'Kode ini sudah dipakai ' . $dipakai . ' pasien, jadi kuotanya minimal ' . $dipakai . '.'], 422);
            }
            $voucher->update(['kuota' => $data['kuota']]);

            return response()->json(['success' => true]);
        });
    }

    /** $required: codes must be made now (else a promo may be saved without codes; a shared code is always complete). */
    public static function rules(Request $request, bool $required): array
    {
        $bersama = $request->input('jenis_kode') === 'bersama';

        return [
            'jenis_kode' => 'nullable|in:satuan,bersama',
            'kode_bersama' => $bersama ? ['required', 'string', 'regex:/^\s*[A-Za-z0-9][A-Za-z0-9-]{3,19}\s*$/'] : 'nullable',
            'kuota' => $bersama ? 'required|integer|min:1|max:' . self::MAX_KUOTA : 'nullable',
            'jumlah_kode' => [$required && !$bersama ? 'required' : 'nullable', 'integer', 'min:1', 'max:' . PromoVouchers::MAX_SEKALI],
            'awalan_kode' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]*$/'],
        ];
    }

    public static function messages(): array
    {
        return [
            'kode_bersama.*' => 'Isi kode bersama dengan 4 sampai 20 huruf atau angka, tanpa spasi (tanda - boleh).',
            'kuota.*' => 'Isi kuota pasien, 1 sampai 100.000.',
            'jumlah_kode.*' => 'Jumlah kode 1 sampai ' . PromoVouchers::MAX_SEKALI . ' sekali buat.',
            'awalan_kode.*' => 'Awalan maksimal 10 huruf atau angka, tanpa spasi.',
        ];
    }

    /** All codes that can still be given out, or one of them with ?id=. */
    public function cetak(Request $request, Promo $promo)
    {
        MarketingAccess::authorizePromo();
        abort_if($this->berakhir($promo), 422, 'Masa berlaku promo sudah habis.');
        $vouchers = PromoVoucher::free()->kodeAsli()->where('promo_id', $promo->id)
            ->when($request->integer('id'), fn ($q, $id) => $q->whereKey($id))->withCount(['pemakaian as dipegang_count' => fn ($q) => $q->terpegang()])->orderBy('id')->get()
            ->reject(fn (PromoVoucher $v) => $v->isBersama() && $v->dipegang_count >= $v->kuota);
        abort_if($vouchers->isEmpty(), 404, 'Tidak ada kode yang bisa dicetak.');
        @set_time_limit(300);

        return response(VoucherPrint::pdf($promo, $vouchers), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="voucher-' . Str::slug($promo->name) . '.pdf"',
        ]);
    }

    public function gambar(PromoVoucher $voucher)
    {
        MarketingAccess::authorizePromo();
        $voucher->load('promo');

        return response(VoucherPrint::png($voucher), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="voucher-' . $voucher->kode . '.png"',
        ]);
    }

    public function destroy(PromoVoucher $voucher)
    {
        MarketingAccess::authorizePromo();
        if ($voucher->isBersama()) {
            return DB::transaction(function () use ($voucher) {
                Promo::whereKey($voucher->promo_id)->lockForUpdate()->first();
                if ($n = $voucher->pemakaian()->terpegang()->count()) {
                    return response()->json(['message' => 'Kode ini sudah dipakai ' . $n . ' pasien, jadi tidak bisa dihapus. Untuk menghentikannya, ubah kuotanya menjadi ' . $n . '.'], 422);
                }
                $voucher->pemakaian()->delete();
                $voucher->delete();

                return response()->json(['success' => true]);
            });
        }
        if (!PromoVoucher::free()->kodeAsli()->whereKey($voucher->id)->delete()) {
            return response()->json(['message' => 'Kode ini sudah dipakai, jadi tidak bisa dihapus.'], 422);
        }

        return response()->json(['success' => true]);
    }

    private function berakhir(Promo $promo): bool
    {
        return $promo->end_date && now()->startOfDay()->gt($promo->end_date);
    }
}
