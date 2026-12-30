<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Pemetaan;
use App\Models\Akuntansi\Unit;
use App\Services\Akuntansi\PemetaanService;
use App\Services\Akuntansi\PengaturanService;
use App\Support\Akuntansi\KunciPemetaan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Settings of the books: companies and units, kas/bank, account mapping. */
class PengaturanController extends Controller
{
    public function __construct(private PengaturanService $service)
    {
    }

    public function index(Request $request)
    {
        if (!BadanUsaha::siap()) {
            return view('akuntansi.belum-siap');
        }

        return view('akuntansi.pengaturan.index', [
            'isAdmin' => $request->user()->hasRole('Admin'),
            'badanUsaha' => BadanUsaha::with(['unit' => fn ($q) => $q->orderByRaw("jenis = 'umum'")->orderBy('id')])->orderBy('nama')->get()
                ->each(fn ($b) => $b->setAttribute('mulai', $b->tanggal_mulai->toDateString())),
            'kasBank' => KasBank::with('akun:id,kode')->orderBy('badan_usaha_id')->orderBy('akun_id')->get(),
            'klinik' => DB::table('erm_klinik')->orderBy('id')->get(['id', 'nama']),
            'persiapan' => $this->service->persiapan(),
        ]);
    }

    public function simpanBadanUsaha(Request $request, ?BadanUsaha $badanUsaha = null): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:6'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'is_pkp' => ['required', 'boolean'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:' . (now()->year + 1) . '-12-31'],
            'is_active' => ['required', 'boolean'],
        ], [], ['nama' => 'nama', 'kode' => 'kode', 'tanggal_mulai' => 'tanggal mulai']);
        $this->service->simpanBadanUsaha($this->boolean($data, ['is_pkp', 'is_active']), $request->user(), $badanUsaha);

        return $this->ok('Badan usaha disimpan.');
    }

    public function hapusBadanUsaha(Request $request, BadanUsaha $badanUsaha): JsonResponse
    {
        $this->service->hapusBadanUsaha($badanUsaha, $request->user());

        return $this->ok('Badan usaha dihapus.');
    }

    public function simpanUnit(Request $request, ?Unit $unit = null): JsonResponse
    {
        $data = $request->validate([
            'badan_usaha_id' => ['required', 'integer', 'exists:akuntansi_badan_usaha,id'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(Unit::JENIS))],
            'klinik_id' => ['nullable', 'integer', 'exists:erm_klinik,id'],
            'is_active' => ['required', 'boolean'],
        ], [], ['badan_usaha_id' => 'badan usaha']);
        $this->service->simpanUnit($this->boolean($data, ['is_active']), $request->user(), $unit);

        return $this->ok('Unit disimpan.');
    }

    public function hapusUnit(Request $request, Unit $unit): JsonResponse
    {
        $this->service->hapusUnit($unit, $request->user());

        return $this->ok('Unit dihapus.');
    }

    public function simpanKasBank(Request $request, ?KasBank $kasBank = null): JsonResponse
    {
        $data = $request->validate([
            'badan_usaha_id' => ['required', 'integer', 'exists:akuntansi_badan_usaha,id'],
            'jenis' => ['required', Rule::in(array_keys(KasBank::JENIS))],
            'nama' => ['required', 'string', 'max:150'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:50'],
            'atas_nama' => ['nullable', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ], [], ['badan_usaha_id' => 'badan usaha']);
        $kas = $this->service->simpanKasBank($this->boolean($data, ['is_active']), $request->user(), $kasBank);

        return $this->ok($kasBank ? 'Kas/bank disimpan.' : "Kas/bank disimpan dengan akun {$kas->akun->label()}.");
    }

    public function hapusKasBank(Request $request, KasBank $kasBank): JsonResponse
    {
        $this->service->hapusKasBank($kasBank, $request->user());

        return $this->ok('Kas/bank dihapus.');
    }

    /** Mapping rows of one scope, each with its own account, what it falls back to and what can be picked. */
    public function pemetaan(Request $request): JsonResponse
    {
        [$bu, $unit] = $this->cakupan($request);
        $semua = Pemetaan::with(['akun:id,kode,nama', 'akun.kasBank:id,akun_id,badan_usaha_id'])->whereIn('badan_usaha_id', [0, $bu])->whereIn('unit_id', [0, $unit])->get()
            ->groupBy(fn ($p) => $p->kunci . '|' . $p->rujukan);
        $kodeBu = BadanUsaha::pluck('kode', 'id');
        $akun = Akun::with('kasBank:id,akun_id,badan_usaha_id')->where('is_induk', false)->where('is_active', true)->orderBy('kode')->get()
            ->reject(fn ($a) => $a->kasBank && !$bu);
        $label = fn (?Akun $a) => $a ? $a->label() . ($a->kasBank && $a->kasBank->badan_usaha_id !== $bu ? ' (milik ' . $kodeBu[$a->kasBank->badan_usaha_id] . ')' : '') : null;

        $baris = collect(KunciPemetaan::semua())->map(function ($k) use ($semua, $bu, $unit, $label) {
            $cocok = $semua->get($k['kunci'] . '|' . $k['rujukan'], collect());
            $sendiri = $cocok->first(fn ($p) => $p->badan_usaha_id === $bu && $p->unit_id === $unit);
            $ikut = $cocok->reject(fn ($p) => $p === $sendiri)->sortByDesc('badan_usaha_id')->first();

            return [
                'grup' => $k['grup'], 'kunci' => $k['kunci'], 'rujukan' => $k['rujukan'], 'label' => $k['label'], 'kategori' => $k['kategori'],
                'akun_id' => $sendiri?->akun_id, 'ikut' => $label($ikut?->akun),
            ];
        });

        return response()->json([
            'baris' => $baris,
            'akun' => $akun->map(fn ($a) => ['id' => $a->id, 'label' => $label($a), 'kategori' => $a->kategori])->values(),
        ]);
    }

    public function simpanPemetaan(Request $request, PemetaanService $service): JsonResponse
    {
        [$bu, $unit] = $this->cakupan($request);
        $data = $request->validate([
            'isi' => ['required', 'array', 'max:200'],
            'isi.*.kunci' => ['required', 'string', 'max:50'],
            'isi.*.rujukan' => ['nullable', 'string', 'max:50'],
            'isi.*.akun_id' => ['nullable', 'integer'],
        ]);
        $service->simpan($bu, $unit, $data['isi'], $request->user());

        return $this->ok('Pemetaan disimpan.');
    }

    /** @return array{0: int, 1: int} company and unit, 0 = all */
    private function cakupan(Request $request): array
    {
        $request->validate(['badan_usaha_id' => ['nullable', 'integer'], 'unit_id' => ['nullable', 'integer']]);
        $unit = $request->integer('unit_id') ? Unit::findOrFail($request->integer('unit_id')) : null;
        $bu = $unit ? $unit->badan_usaha_id : $request->integer('badan_usaha_id');
        if ($bu) {
            BadanUsaha::findOrFail($bu);
        }

        return [$bu, $unit->id ?? 0];
    }

    private function boolean(array $data, array $kolom): array
    {
        foreach ($kolom as $k) {
            $data[$k] = (bool) $data[$k];
        }

        return $data;
    }

    private function ok(string $pesan): JsonResponse
    {
        return response()->json(['message' => $pesan]);
    }
}
