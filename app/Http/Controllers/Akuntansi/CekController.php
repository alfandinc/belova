<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Proses;
use App\Models\Akuntansi\Riwayat;
use App\Services\Akuntansi\Otomatis\ProsesService;
use App\Services\Akuntansi\Otomatis\Selaras;
use App\Services\Akuntansi\PembandingService;
use App\Services\Akuntansi\Tolak;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CekController extends Controller
{
    /** Where an issue is solved: code => [button, address]; "invoice" = the invoice's own page. */
    private const TEMPAT = [
        'unit' => ['Buka Badan Usaha', '/akuntansi/pengaturan?tab=badan-usaha'],
        'pemetaan' => ['Buka Pemetaan', '/akuntansi/pengaturan?tab=pemetaan'],
        'transaksi_lepas' => ['Buka Kas & Bank', '/akuntansi/kas'],
        'piutang_lepas' => ['Buka Kas & Bank', '/akuntansi/kas'],
        'asuransi_lunas' => ['Buka Kas & Bank', '/akuntansi/kas'],
        'belum_cair' => ['Buka Kas & Bank', '/akuntansi/kas'],
        'tutup_kasir' => ['Buka Tutup Kasir', '/akuntansi/tutup-kasir'],
        'piutang_beda' => ['Buka Piutang', '/finance/piutang'],
        'jual_ulang' => ['Buka Laporan Omset', '/finance/omset'],
    ];

    public function index(Request $request)
    {
        if (!Cek::siap()) {
            return view('akuntansi.belum-siap');
        }

        return view('akuntansi.perlu-dicek.index', ['isAdmin' => $request->user()->hasRole('Admin'), 'badanUsaha' => BadanUsaha::orderBy('nama')->get(['id', 'nama'])]);
    }

    public function data(Request $request): JsonResponse
    {
        $diterima = $request->boolean('diterima');
        $cek = Cek::with(['badanUsaha:id,kode', 'penerima:id,name'])->whereNull('selesai_at')->when($diterima, fn ($q) => $q->whereNotNull('diterima_at'), fn ($q) => $q->whereNull('diterima_at'))
            ->when($request->integer('badan_usaha_id'), fn ($q, $v) => $q->where(fn ($w) => $w->where('badan_usaha_id', $v)->orWhereNull('badan_usaha_id')))
            ->orderByDesc('menahan')->orderBy('kode')->orderBy('tanggal')->limit(500)->get();
        $kunjungan = DB::table('finance_invoices')->whereIn('id', $cek->where('sumber_type', 'invoice')->pluck('sumber_id'))->pluck('visitation_id', 'id');

        return response()->json([
            'baris' => $cek->map(fn (Cek $c) => [
                'id' => $c->id, 'jenis' => Cek::JENIS[$c->kode][0], 'menahan' => $c->menahan, 'bisa_diterima' => Cek::JENIS[$c->kode][2], 'kode_bu' => $c->badanUsaha?->kode,
                'tanggal' => $c->tanggal?->toDateString(), 'pesan' => $c->pesan, 'alasan' => $c->alasan, 'oleh' => $c->penerima?->name,
                'tempat' => $this->tempat($c, $kunjungan[$c->sumber_id] ?? null),
            ]),
            'proses' => Proses::terakhir()?->selesai->format('d/m/Y H:i'),
        ]);
    }

    public function banding(Request $request, PembandingService $banding): JsonResponse
    {
        $bulan = $request->validate(['bulan' => ['required', 'date_format:Y-m']])['bulan'];

        return response()->json($banding->bulan(Carbon::createFromFormat('Y-m-d', "{$bulan}-01")->startOfDay()));
    }

    /** Admin looked at it and it is fine. Only a changed message brings it back. */
    public function terima(Request $request, Cek $cek): JsonResponse
    {
        $alasan = trim($request->validate(['alasan' => ['required', 'string', 'max:500']])['alasan']);
        Tolak::jika(!Cek::JENIS[$cek->kode][2], 'Yang ini harus dibereskan, tidak bisa diterima begitu saja.');
        Tolak::jika($alasan === '', 'Alasan wajib diisi.', 'alasan');
        $cek->update(['diterima_oleh' => $request->user()->id, 'diterima_at' => now(), 'alasan' => $alasan]);
        Riwayat::catat($cek, 'diterima', $request->user(), "{$cek->pesan} Alasan: {$alasan}");
        if ($cek->menahan && $cek->sumber_type === 'invoice') {
            app(Selaras::class)->sumber('invoice', $cek->sumber_id); // it was waiting for this
        }

        return response()->json(['message' => 'Ditandai diterima.']);
    }

    /** @return ?array{0: string, 1: string} label and address */
    private function tempat(Cek $c, ?string $kunjungan): ?array
    {
        if (isset(self::TEMPAT[$c->kode])) {
            return [self::TEMPAT[$c->kode][0], url(self::TEMPAT[$c->kode][1])];
        }

        return $kunjungan ? ['Buka invoice', url('/finance/billing/create/' . $kunjungan)] : null;
    }
}
