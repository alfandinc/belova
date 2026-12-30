<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\TutupKasir;
use App\Services\Akuntansi\TutupKasirService;
use App\Services\Akuntansi\Uang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Kasir counts the till of the clinic they are logged in to; Finance and Admin see every till; Admin settles differences. */
class TutupKasirController extends Controller
{
    public function __construct(private TutupKasirService $service)
    {
    }

    public function index(Request $request)
    {
        if (!Cek::siap()) {
            return view('akuntansi.belum-siap');
        }

        return view('akuntansi.tutup-kasir.index', [
            'isAdmin' => $request->user()->hasRole('Admin'),
            'laci' => $this->laci($request)->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama, 'hari' => $this->service->hariIni($k)])->values(),
        ]);
    }

    /** The till on one day. The balance of the books only shows once it was counted. */
    public function show(Request $request, KasBank $kasBank): JsonResponse
    {
        $kas = $this->punya($request, $kasBank);
        $tanggal = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']])['tanggal'];
        $tutup = TutupKasir::where('kas_bank_id', $kas->id)->whereDate('tanggal', $tanggal)->first();

        return response()->json([
            'tutup' => $tutup ? $this->baris($tutup) : null,
            'menunggu' => $this->service->kasMenunggu($kas, $tanggal),
            'belum' => array_slice(array_reverse($this->service->belumDihitung($kas)), 0, 10),
            'riwayat' => TutupKasir::with(['penghitung:id,name', 'penyetuju:id,name'])->where('kas_bank_id', $kas->id)->orderByDesc('tanggal')->limit(31)->get()->map(fn ($t) => $this->baris($t)),
        ]);
    }

    public function simpan(Request $request, KasBank $kasBank): JsonResponse
    {
        $kas = $this->punya($request, $kasBank);
        $data = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d'], 'pecahan' => ['present', 'array'], 'pecahan.*' => ['nullable'], 'catatan' => ['nullable', 'string', 'max:500']]);
        $tutup = $this->service->hitung($kas, $data['tanggal'], $data['pecahan'], $data['catatan'] ?? null, $request->user());

        return response()->json(['message' => $tutup->status === TutupKasir::COCOK ? 'Cocok dengan buku.' : 'Tersimpan, ada selisih.', 'tutup' => $this->baris($tutup)]);
    }

    public function jelaskan(Request $request, TutupKasir $tutupKasir): JsonResponse
    {
        $this->punya($request, $tutupKasir->kasBank);
        $this->service->jelaskan($tutupKasir, $request->validate(['catatan' => ['required', 'string', 'max:500']])['catatan'], $request->user());

        return response()->json(['message' => 'Penjelasan disimpan, menunggu persetujuan Admin.']);
    }

    public function setujui(Request $request, TutupKasir $tutupKasir): JsonResponse
    {
        $tutup = $this->service->setujui($tutupKasir, $request->user());

        return response()->json(['message' => $tutup->status === TutupKasir::COCOK ? 'Selisihnya sudah hilang, jadi tidak perlu jurnal.' : "Disetujui dengan jurnal {$tutup->jurnal->nomor}."]);
    }

    /** @return Collection<int, KasBank> */
    private function laci(Request $request): Collection
    {
        if ($request->user()->hasAnyRole(['Admin', 'Finance'])) {
            return $this->service->laci();
        }
        $klinik = $this->service->klinikLogin();

        return $klinik ? $this->service->laci($klinik) : collect();
    }

    private function punya(Request $request, KasBank $kasBank): KasBank
    {
        $kas = $this->laci($request)->get($kasBank->id);
        abort_unless((bool) $kas, 403);

        // a drawer shared by clinics is always compared as a whole
        return $this->service->laci()->get($kasBank->id);
    }

    private function baris(TutupKasir $t): array
    {
        $fisik = Uang::sen($t->uang_fisik);
        $buku = (int) round((float) $t->saldo_buku * 100); // may be negative

        return [
            'id' => $t->id, 'tanggal' => $t->tanggal->toDateString(), 'pecahan' => $t->pecahan ?: (object) [], 'fisik' => $fisik, 'buku' => $buku, 'selisih' => $fisik - $buku,
            'catatan' => $t->catatan, 'status' => $t->status, 'status_label' => TutupKasir::STATUS[$t->status], 'jurnal_id' => $t->jurnal_id,
            'oleh' => $t->penghitung?->name, 'waktu' => $t->dihitung_at?->format('d/m/Y H:i'), 'penyetuju' => $t->penyetuju?->name,
        ];
    }
}
