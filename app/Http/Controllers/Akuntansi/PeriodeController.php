<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Periode;
use App\Services\Akuntansi\PeriodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodeController extends Controller
{
    public function __construct(private PeriodeService $service)
    {
    }

    public function index(Request $request, BadanUsaha $badanUsaha): JsonResponse
    {
        $mulai = $badanUsaha->tanggal_mulai->year;
        $akhir = max($mulai, now()->year + 1);
        $tahun = min(max($request->integer('tahun') ?: now()->year, $mulai), $akhir);

        $jumlah = $badanUsaha->jurnal()->whereYear('tanggal', $tahun)
            ->selectRaw('MONTH(tanggal) as bulan, SUM(status = ?) as disetujui, SUM(status <> ?) as belum', [Jurnal::DISETUJUI, Jurnal::DISETUJUI])
            ->groupByRaw('MONTH(tanggal)')->get()->keyBy('bulan');

        return response()->json([
            'tahun' => $tahun,
            'pilihan' => range($mulai, $akhir),
            'periode' => $this->service->tahun($badanUsaha, $tahun)->map(fn (Periode $p) => [
                'id' => $p->id, 'label' => $p->label(), 'tutup' => $p->isTutup(),
                'selesai' => $p->awal()->endOfMonth()->isPast(),
                'disetujui' => (int) ($jumlah[$p->bulan]->disetujui ?? 0), 'belum' => (int) ($jumlah[$p->bulan]->belum ?? 0),
                'oleh' => $p->isTutup() ? trim(($p->penutup->name ?? '') . ', ' . $p->ditutup_at->format('d/m/Y H:i'), ', ') : null,
            ])->values(),
        ]);
    }

    public function tutup(Request $request, Periode $periode): JsonResponse
    {
        $this->service->tutup($periode, $request->user());

        return response()->json(['message' => "{$periode->label()} ditutup."]);
    }

    public function buka(Request $request, Periode $periode): JsonResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:400']]);
        $this->service->buka($periode, $request->user(), $data['alasan']);

        return response()->json(['message' => "{$periode->label()} dibuka kembali."]);
    }
}
