<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Cek;
use App\Services\Akuntansi\RincianAwalService;
use App\Services\Akuntansi\SaldoAwalService;
use App\Support\Akuntansi\KategoriAkun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaldoAwalController extends Controller
{
    public function __construct(private SaldoAwalService $service)
    {
    }

    public function show(BadanUsaha $badanUsaha): JsonResponse
    {
        $jurnal = $this->service->aktif($badanUsaha);
        $isi = $this->service->isi($badanUsaha);

        return response()->json([
            'tanggal' => $badanUsaha->tanggal_mulai->toDateString(),
            'jurnal' => $jurnal ? [
                'id' => $jurnal->id, 'status' => $jurnal->status, 'status_label' => Jurnal::STATUS[$jurnal->status],
                'nomor' => $jurnal->nomor, 'alasan_tolak' => $jurnal->alasan_tolak, 'bisa_diubah' => $jurnal->bisaDiubah(),
            ] : null,
            'selisih' => $this->service->akunSelisih($badanUsaha)?->label(),
            'akun' => $this->service->akun($badanUsaha)->map(fn ($a) => [
                'id' => $a->id, 'label' => $a->label(), 'kategori' => KategoriAkun::label($a->kategori), 'normal' => $a->saldo_normal,
                'debit' => $isi[$a->id]->debit ?? null, 'kredit' => $isi[$a->id]->kredit ?? null,
            ]),
        ]);
    }

    /** Unpaid invoices and unused package sessions on the start date. */
    public function rincian(BadanUsaha $badanUsaha, RincianAwalService $rincian): JsonResponse
    {
        abort_unless(Cek::siap(), 404);

        return response()->json($rincian->hitung($badanUsaha) + ['tanggal' => $badanUsaha->tanggal_mulai->toDateString()]);
    }

    public function simpanRincian(Request $request, BadanUsaha $badanUsaha, RincianAwalService $rincian): JsonResponse
    {
        $data = $request->validate(['akun' => ['present', 'array', 'max:20000'], 'akun.*' => ['integer']]);
        $n = $rincian->simpan($badanUsaha, $data['akun'], $request->user());

        return response()->json(['message' => "Rincian saldo awal disimpan ({$n} baris)."]);
    }

    public function store(Request $request, BadanUsaha $badanUsaha): JsonResponse
    {
        $data = $request->validate([
            'baris' => ['required', 'array', 'max:500'],
            'baris.*.akun_id' => ['required', 'integer'],
            'baris.*.debit' => ['nullable', 'string', 'max:30'],
            'baris.*.kredit' => ['nullable', 'string', 'max:30'],
        ]);
        $jurnal = $this->service->simpan($badanUsaha, $data['baris'], $request->user());

        return response()->json(['message' => 'Saldo awal disimpan sebagai draf.', 'id' => $jurnal->id]);
    }
}
