<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Proses;
use App\Models\Akuntansi\Unit;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\KasService;
use App\Services\Akuntansi\Otomatis\ProsesService;
use App\Services\Akuntansi\Tolak;
use App\Services\Akuntansi\Uang;
use App\Support\Akuntansi\KategoriAkun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KasController extends Controller
{
    public function __construct(private KasService $service)
    {
    }

    public function index(Request $request)
    {
        if (!Cek::siap()) {
            return view('akuntansi.belum-siap');
        }

        return view('akuntansi.kas.index', [
            'isAdmin' => $request->user()->hasRole('Admin'),
            'badanUsaha' => BadanUsaha::where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'kode']),
            'kasBank' => KasBank::orderBy('akun_id')->get(['id', 'badan_usaha_id', 'akun_id', 'jenis', 'nama', 'is_active']),
            'unit' => Unit::where('is_active', true)->orderBy('id')->get(['id', 'badan_usaha_id', 'nama', 'jenis']),
            'akun' => Akun::whereDoesntHave('kasBank')->where('is_induk', false)->where('is_active', true)->orderBy('kode')->get()
                ->map(fn ($a) => ['id' => $a->id, 'label' => $a->label(), 'neraca' => $a->isNeraca(), 'grup' => KategoriAkun::label($a->kategori)]),
        ]);
    }

    /** Balances, what waits for approval, and the last run. */
    public function ringkas(BadanUsaha $badanUsaha): JsonResponse
    {
        $saldo = $this->service->saldo();
        $proses = Proses::terakhir();

        return response()->json([
            'kas' => KasBank::where('badan_usaha_id', $badanUsaha->id)->orderBy('akun_id')->get()->filter(fn ($k) => $k->is_active || ($saldo[$k->akun_id] ?? 0) !== 0)
                ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama, 'jenis' => $k->jenis, 'saldo' => $saldo[$k->akun_id] ?? 0])->values(),
            'belum_cair' => $this->service->belumCair($badanUsaha->id),
            'menunggu' => Jurnal::with(['baris.akun.kasBank', 'baris.unit', 'pembuat:id,name'])->where('badan_usaha_id', $badanUsaha->id)->whereIn('jenis', Jurnal::JENIS_KAS)
                ->where('status', '!=', Jurnal::DISETUJUI)->orderBy('tanggal')->orderBy('id')->get()->map(fn ($j) => $this->kasBaris($j)),
            'proses' => $proses ? $proses->selesai->format('d/m/Y H:i') : null,
        ]);
    }

    public function mutasi(Request $request, KasBank $kasBank): JsonResponse
    {
        $data = $request->validate(['dari' => ['required', 'date_format:Y-m-d'], 'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari']]);

        return response()->json($this->service->mutasi($kasBank, $data['dari'], $data['sampai']));
    }

    /** Kas masuk / keluar with a photo, so this one is a normal form post. */
    public function simpan(Request $request, ?Jurnal $jurnal = null): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(Jurnal::JENIS_KAS)], 'kas_bank_id' => ['required', 'integer'], 'tanggal' => ['required', 'date_format:Y-m-d'],
            'jumlah' => ['required', 'string', 'max:30'], 'akun_id' => ['required', 'integer'], 'unit_id' => ['nullable', 'integer'],
            'keterangan' => ['required', 'string', 'max:500'], 'referensi' => ['nullable', 'string', 'max:100'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [], ['kas_bank_id' => 'kas/rekening', 'akun_id' => 'akun lawan', 'lampiran' => 'foto bukti']);

        $lama = $jurnal?->lampiran;
        $berkas = $request->file('lampiran')?->store('akuntansi/' . now()->format('Y-m'), 'local');
        try {
            $this->service->masukKeluar($data, $request->user(), $jurnal, $berkas ?: null);
        } catch (\Throwable $e) {
            if ($berkas) {
                Storage::disk('local')->delete($berkas);
            }
            throw $e;
        }
        if ($berkas && $lama) {
            Storage::disk('local')->delete($lama);
        }

        return response()->json(['message' => 'Diajukan, menunggu persetujuan Admin.']);
    }

    public function lampiran(Jurnal $jurnal)
    {
        abort_unless($jurnal->lampiran && Storage::disk('local')->exists($jurnal->lampiran), 404);

        return Storage::disk('local')->response($jurnal->lampiran, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    /** Admin: several at once. Each stands on its own, so one that is refused does not stop the others. */
    public function setujui(Request $request, JurnalService $jurnal): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer']])['ids'];
        $beres = 0;
        $gagal = [];
        foreach (Jurnal::whereIn('id', $ids)->whereIn('jenis', Jurnal::JENIS_KAS)->orderBy('tanggal')->orderBy('id')->get() as $j) {
            try {
                $jurnal->setujui($j, $request->user());
                $beres++;
            } catch (ValidationException $e) {
                $gagal[] = "{$j->keterangan}: " . implode(' ', array_merge(...array_values($e->errors())));
            }
        }
        Tolak::jika(!$beres, implode("\n", $gagal) ?: 'Tidak ada yang bisa disetujui. Muat ulang halaman.');

        return response()->json(['message' => "{$beres} disetujui." . ($gagal ? ' ' . count($gagal) . " belum:\n" . implode("\n", $gagal) : ''), 'gagal' => count($gagal)]);
    }

    public function transfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dari_id' => ['required', 'integer'], 'ke_id' => ['required', 'integer'], 'tanggal' => ['required', 'date_format:Y-m-d'], 'jumlah' => ['required', 'string', 'max:30'],
            'keterangan' => ['nullable', 'string', 'max:500'], 'referensi' => ['nullable', 'string', 'max:100'], 'melunasi' => ['boolean'],
        ]);

        return response()->json(['message' => "Tercatat dengan nomor {$this->service->transfer($data, $request->user())->nomor}."]);
    }

    public function cairkan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'badan_usaha_id' => ['required', 'integer', 'exists:akuntansi_badan_usaha,id'], 'ke_id' => ['required', 'integer'], 'tanggal' => ['required', 'date_format:Y-m-d'],
            'diterima' => ['required', 'string', 'max:30'], 'keterangan' => ['nullable', 'string', 'max:500'], 'referensi' => ['nullable', 'string', 'max:100'],
            'baris' => ['required', 'array', 'max:300'], 'baris.*.akun_id' => ['required', 'integer'], 'baris.*.unit_id' => ['nullable', 'integer'],
            'baris.*.kunci' => ['nullable', 'string', 'max:255'], 'baris.*.jumlah' => ['nullable', 'string', 'max:30'],
        ], ['baris.required' => 'Pilih dana yang cair.']);

        return response()->json(['message' => "Pencairan tercatat dengan nomor {$this->service->cairkan($data, $request->user())->nomor}."]);
    }

    /** "Proses sekarang": the nightly run by hand. With pemetaan (Admin) journals of open months follow today's mapping. */
    public function proses(Request $request, ProsesService $proses): JsonResponse
    {
        $pemetaan = $request->boolean('pemetaan');
        abort_if($pemetaan && !$request->user()->hasRole('Admin'), 403);
        set_time_limit(0);
        $r = $proses->semua(false, $pemetaan, $request->user());

        return response()->json(['message' => $r['dibuat'] || $r['dibalik'] || $r['gagal']
            ? "Selesai: {$r['dibuat']} jurnal dibuat, {$r['dibalik']} dibalik" . ($r['gagal'] ? ", {$r['gagal']} gagal" : '') . '.'
            : 'Selesai. Semua transaksi sudah ada di buku.', 'masalah' => Cek::terbuka()->count()]);
    }

    private function kasBaris(Jurnal $j): array
    {
        $kas = $j->baris->first(fn ($b) => $b->akun->kasBank);
        $lawan = $j->baris->first(fn ($b) => !$b->akun->kasBank);

        return [
            'id' => $j->id, 'jenis' => $j->jenis, 'tanggal' => $j->tanggal->toDateString(), 'keterangan' => $j->keterangan, 'referensi' => $j->referensi, 'jumlah' => Uang::sen($j->total),
            'status' => $j->status, 'status_label' => Jurnal::STATUS[$j->status], 'alasan_tolak' => $j->alasan_tolak, 'lampiran' => (bool) $j->lampiran, 'oleh' => $j->pembuat?->name,
            'kas_bank_id' => $kas?->akun->kasBank->id, 'kas' => $kas?->akun->nama, 'akun_id' => $lawan?->akun_id, 'akun' => $lawan?->akun->label(), 'unit_id' => $lawan?->unit_id, 'unit' => $lawan?->unit?->nama,
        ];
    }
}
