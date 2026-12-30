<?php

namespace App\Http\Controllers\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Riwayat;
use App\Models\Akuntansi\Unit;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\Tolak;
use App\Support\Akuntansi\KategoriAkun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class JurnalController extends Controller
{
    private const AKSI = [
        'dibuat' => 'Dibuat', 'diubah' => 'Diubah', 'diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibalik' => 'Dibalik', 'otomatis' => 'Dibuat dari transaksinya',
    ];

    public function __construct(private JurnalService $service)
    {
    }

    public function index(Request $request)
    {
        if (!BadanUsaha::siap()) {
            return view('akuntansi.belum-siap');
        }

        return view('akuntansi.jurnal.index', [
            'isAdmin' => $request->user()->hasRole('Admin'),
            'badanUsaha' => BadanUsaha::orderByDesc('is_active')->orderBy('nama')->get()
                ->map(fn ($b) => ['id' => $b->id, 'nama' => $b->nama, 'mulai' => $b->tanggal_mulai->toDateString(), 'aktif' => $b->is_active]),
            'unit' => Unit::where('is_active', true)->orderBy('id')->get(['id', 'badan_usaha_id', 'nama']),
            'akun' => Akun::with('kasBank:id,akun_id,badan_usaha_id')->where('is_induk', false)->orderBy('kode')->get()
                ->map(fn ($a) => ['id' => $a->id, 'label' => $a->label(), 'aktif' => $a->is_active, 'neraca' => $a->isNeraca(), 'bu' => $a->kasBank?->badan_usaha_id, 'grup' => KategoriAkun::label($a->kategori)]),
            'menunggu' => Jurnal::where('status', Jurnal::MENUNGGU)->count(),
        ]);
    }

    /** Rows for the server-side DataTable. */
    public function data(Request $request): JsonResponse
    {
        $request->validate(['dari' => ['nullable', 'date_format:Y-m-d'], 'sampai' => ['nullable', 'date_format:Y-m-d']]);
        $query = Jurnal::query()->with(['badanUsaha:id,kode', 'pembalik:id,pembalik_dari_id,nomor'])
            ->when($request->integer('badan_usaha_id'), fn ($q, $v) => $q->where('badan_usaha_id', $v))
            ->when($request->input('dari'), fn ($q, $v) => $q->where('tanggal', '>=', $v))
            ->when($request->input('sampai'), fn ($q, $v) => $q->where('tanggal', '<=', $v))
            ->when($request->input('jenis'), fn ($q, $v) => $q->where('jenis', $v))
            ->when(!$request->boolean('batal'), fn ($q) => $q->whereRaw('NOT ' . Jurnal::batalSql()))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->integer('akun_id'), fn ($q, $v) => $q->whereHas('baris', fn ($b) => $b->where('akun_id', $v)));

        $total = (clone $query)->count();
        $cari = trim((string) $request->input('search.value'));
        if ($cari !== '') {
            $like = '%' . addcslashes($cari, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('nomor', 'like', $like)->orWhere('keterangan', 'like', $like)->orWhere('referensi', 'like', $like));
        }
        $kolom = ['tanggal', 'nomor', 'badan_usaha_id', 'keterangan', 'total', 'status'][$request->integer('order.0.column')] ?? 'tanggal';
        $arah = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';

        return response()->json([
            'draw' => $request->integer('draw'), 'recordsTotal' => $total, 'recordsFiltered' => $cari === '' ? $total : (clone $query)->count(),
            'data' => $query->orderBy($kolom, $arah)->orderBy('id', $arah)
                ->offset(max(0, $request->integer('start')))->limit(min(max(1, $request->integer('length', 25)), 100))
                ->get()->map(fn (Jurnal $j) => $this->ringkas($j)),
        ]);
    }

    public function show(Jurnal $jurnal): JsonResponse
    {
        $jurnal->load(['badanUsaha', 'baris.akun', 'baris.unit', 'pembuat:id,name', 'pemutus:id,name', 'pembalik', 'asal']);

        return response()->json($this->ringkas($jurnal) + [
            'badan_usaha_id' => $jurnal->badan_usaha_id, 'badan_usaha' => $jurnal->badanUsaha->nama, 'referensi' => $jurnal->referensi,
            'sumber' => $this->sumber($jurnal), 'asal' => $jurnal->asal?->nomor, 'asal_id' => $jurnal->pembalik_dari_id, 'alasan_tolak' => $jurnal->alasan_tolak,
            'baris' => $jurnal->baris->map(fn ($b) => [
                'akun_id' => $b->akun_id, 'akun' => $b->akun->label(), 'unit_id' => $b->unit_id, 'unit' => $b->unit?->nama,
                'debit' => $b->debit, 'kredit' => $b->kredit, 'keterangan' => $b->keterangan,
            ]),
            'riwayat' => Riwayat::with('user:id,name')->where(['objek_type' => 'jurnal', 'objek_id' => $jurnal->id])->orderBy('id')->get()->map(fn ($r) => [
                'aksi' => self::AKSI[$r->aksi] ?? $r->aksi, 'oleh' => $r->user->name ?? 'Sistem', 'waktu' => $r->created_at->format('d/m/Y H:i'),
                'catatan' => in_array($r->aksi, ['ditolak', 'dibalik'], true) ? $r->catatan : null,
            ]),
        ]);
    }

    public function simpan(Request $request, ?Jurnal $jurnal = null): JsonResponse
    {
        Tolak::jika($jurnal && !in_array($jurnal->jenis, Jurnal::JENIS_MANUAL, true), in_array($jurnal?->jenis, Jurnal::JENIS_KAS, true)
            ? 'Kas masuk dan kas keluar diubah dari halaman Kas & Bank.' : 'Jurnal ini tidak diubah dari sini. Saldo awal diubah dari Pengaturan > Saldo Awal.');
        $data = $request->validate([
            'badan_usaha_id' => ['required', 'integer', 'exists:akuntansi_badan_usaha,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', Rule::in(Jurnal::JENIS_MANUAL)],
            'keterangan' => ['required', 'string', 'max:500'],
            'referensi' => ['nullable', 'string', 'max:100'],
            'baris' => ['required', 'array', 'max:200'],
            'baris.*.akun_id' => ['nullable', 'integer'],
            'baris.*.unit_id' => ['nullable', 'integer'],
            'baris.*.debit' => ['nullable', 'string', 'max:30'],
            'baris.*.kredit' => ['nullable', 'string', 'max:30'],
            'baris.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], ['baris.required' => 'Isi paling sedikit satu baris jurnal.'], ['badan_usaha_id' => 'badan usaha']);
        $jurnal = $this->service->simpan($data, $request->user(), $jurnal);

        return response()->json(['message' => 'Jurnal disimpan sebagai draf.', 'id' => $jurnal->id]);
    }

    public function ajukan(Request $request, Jurnal $jurnal): JsonResponse
    {
        $this->service->ajukan($jurnal, $request->user());

        return response()->json(['message' => 'Jurnal diajukan, menunggu persetujuan Admin.']);
    }

    public function setujui(Request $request, Jurnal $jurnal): JsonResponse
    {
        return response()->json(['message' => "Jurnal disetujui dengan nomor {$this->service->setujui($jurnal, $request->user())->nomor}."]);
    }

    public function tolak(Request $request, Jurnal $jurnal): JsonResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']]);
        $this->service->tolak($jurnal, $request->user(), $data['alasan']);

        return response()->json(['message' => 'Jurnal ditolak.']);
    }

    public function balik(Request $request, Jurnal $jurnal): JsonResponse
    {
        $data = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d'], 'alasan' => ['required', 'string', 'max:400']]);

        return response()->json(['message' => "Jurnal pembalik {$this->service->balik($jurnal, $data['tanggal'], $request->user(), $data['alasan'])->nomor} dibuat."]);
    }

    public function hapus(Request $request, Jurnal $jurnal): JsonResponse
    {
        $this->service->hapus($jurnal, $request->user());
        if ($jurnal->lampiran) {
            Storage::disk('local')->delete($jurnal->lampiran);
        }

        return response()->json(['message' => 'Jurnal dihapus.']);
    }

    /** Address of the visit an automatic journal came from. */
    private function sumber(Jurnal $j): ?string
    {
        $kunjungan = match ($j->sumber_type) {
            'invoice' => DB::table('finance_invoices')->where('id', $j->sumber_id)->value('visitation_id'),
            'paket' => DB::table('erm_multi_visit_usages')->where('id', $j->sumber_id)->value('first_visitation_id'),
            default => null,
        };

        return $kunjungan ? route('finance.billing.create', $kunjungan) : null;
    }

    private function ringkas(Jurnal $j): array
    {
        return [
            'id' => $j->id, 'tanggal' => $j->tanggal->toDateString(), 'nomor' => $j->nomor, 'kode' => $j->badanUsaha->kode,
            'keterangan' => $j->keterangan, 'total' => $j->total, 'jenis' => $j->jenis, 'jenis_label' => Jurnal::JENIS[$j->jenis][0],
            'status' => $j->status, 'status_label' => Jurnal::STATUS[$j->status], 'pembalik' => $j->pembalik?->nomor,
            'otomatis' => $j->isOtomatis(), 'lampiran' => (bool) $j->lampiran,
        ];
    }
}
