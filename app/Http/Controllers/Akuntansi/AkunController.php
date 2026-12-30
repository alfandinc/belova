<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Services\Akuntansi\AkunService;
use App\Support\Akuntansi\KategoriAkun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function __construct(private AkunService $service)
    {
    }

    public function index()
    {
        if (!BadanUsaha::siap()) {
            return view('akuntansi.belum-siap');
        }

        return view('akuntansi.akun.index', [
            'badanUsaha' => BadanUsaha::orderBy('nama')->get(['id', 'nama']),
            'kategori' => array_map(fn ($k) => $k[0], KategoriAkun::DAFTAR),
        ]);
    }

    /** The whole chart (some hundred rows) with balances; the page searches in it itself. */
    public function data(Request $request): JsonResponse
    {
        $saldo = $this->service->saldo($request->integer('badan_usaha_id') ?: null);
        $akun = Akun::with('kasBank.badanUsaha:id,nama')->withExists(['baris', 'pemetaan', 'anak'])->orderBy('kode')->get();
        $induk = $akun->pluck('parent_id', 'id');

        return response()->json(['akun' => $akun->map(function (Akun $a) use ($saldo, $induk) {
            for ($level = 0, $id = $a->parent_id; $id; $id = $induk[$id] ?? null) {
                $level++;
            }

            return [
                'id' => $a->id, 'parent_id' => $a->parent_id, 'kode' => $a->kode, 'nama' => $a->nama, 'kategori' => $a->kategori,
                'kategori_label' => KategoriAkun::label($a->kategori), 'level' => $level, 'is_induk' => $a->is_induk, 'is_active' => $a->is_active,
                'kontra' => $a->saldo_normal !== KategoriAkun::saldoNormal($a->kategori),
                'kas_bank' => $a->kasBank?->badanUsaha->nama,
                'bisa_dihapus' => !$a->baris_exists && !$a->pemetaan_exists && !$a->anak_exists && !$a->kasBank,
                'saldo' => $saldo[$a->id] / 100,
            ];
        })]);
    }

    public function standar(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->service->pasangStandar($request->user()) . ' akun standar dipasang.']);
    }

    public function simpan(Request $request, ?Akun $akun = null): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(KategoriAkun::DAFTAR))],
            'kontra' => ['required', 'boolean'],
            'is_induk' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ], ['kode.regex' => 'Kode hanya boleh berisi huruf, angka, titik, dan strip.']);
        foreach (['kontra', 'is_induk', 'is_active'] as $k) {
            $data[$k] = (bool) $data[$k];
        }
        $data['parent_id'] = ((int) ($data['parent_id'] ?? 0)) ?: null;
        $akun = $this->service->simpan($data, $request->user(), $akun);

        return response()->json(['message' => "Akun {$akun->label()} disimpan."]);
    }

    public function hapus(Request $request, Akun $akun): JsonResponse
    {
        $this->service->hapus($akun, $request->user());

        return response()->json(['message' => "Akun {$akun->label()} dihapus."]);
    }
}
