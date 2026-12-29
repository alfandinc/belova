<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use Illuminate\Http\Request;
use App\Models\ERM\Pasien;
use App\Models\ERM\SuratDiagnosa;
use App\Models\ERM\SuratIstirahat;
use App\Models\ERM\SuratMondok;
use App\Models\ERM\SuratSehat;
use App\Models\ERM\Visitation;
use App\Models\ERM\Dokter;
use App\Support\PdfLetterhead;
use App\Support\TandaVital;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Surat Keterangan page of a patient: Surat Istirahat, Surat Mondok, Surat Sehat and Surat Diagnosa (the last one is
 * stored and printed by RiwayatKunjunganController). The others are printed here as A4 or A5 PDFs (?kertas=) with the
 * letterhead of the visit's klinik.
 */
class SuratIstirahatController extends Controller
{
    /** Longest sick leave a Surat Istirahat may give, in days */
    public const MAX_HARI_ISTIRAHAT = 6;

    /** A Surat Istirahat starts at most this many days before / after the day it is made */
    public const MAX_GESER_HARI = 7;

    /** Examination values of a Surat Sehat; the asesmen perawat has them under the same names */

    /** Roles that may make a surat (istirahat, mondok, sehat, diagnosa): it carries the dokter's signature */
    public const ROLE_PEMBUAT = 'Dokter|Perawat|Admin';

    public static function bolehBuat(): bool
    {
        return (bool) Auth::user()?->hasAnyRole(explode('|', self::ROLE_PEMBUAT));
    }

    public function index(Request $request, $pasien_id)
    {
        // The Surat Istirahat table's own request needs none of the page data
        if ($request->ajax()) {
            return $this->istirahatData($pasien_id);
        }

        $pasien = Pasien::findOrFail($pasien_id);
        // The visit the page was opened from (navbar menu + identity card); the latest one when none is given
        $visitation = $request->filled('visitation_id')
            ? Visitation::where('pasien_id', $pasien_id)->whereKey($request->query('visitation_id'))->first()
            : null;
        $visitation ??= Visitation::where('pasien_id', $pasien_id)
            ->orderByRaw('status_kunjungan = ?', [Visitation::STATUS_DIBATALKAN])->latest('tanggal_visitation')->first();
        abort_if(!$visitation, 404, 'Pasien ini belum punya kunjungan.');

        $pasienData = PasienHelperController::getDataPasien($visitation->id);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitation->id);

        // Dokter aktif, and the visit's own dokter
        $dokters = Dokter::with('user:id,name')->where(fn ($q) => $q->active()->orWhere('id', $visitation->dokter_id))->get(['id', 'user_id'])
            ->sortBy(fn ($d) => mb_strtolower($d->user->name ?? ''))->values();
        // The visit's doctor, else the logged-in doctor
        $defaultDokterId = $visitation->dokter_id ?: Dokter::where('user_id', Auth::id())->value('id');

        return view('erm.suratistirahat.index', array_merge([
            'visitation' => $visitation,
            'pasien' => $pasien,
            'dokters' => $dokters,
            'defaultDokterId' => $defaultDokterId,
            'visitOptions' => $this->visitOptions($pasien_id),
            'bolehBuat' => self::bolehBuat(),
        ], $pasienData, $createKunjunganData));
    }

    /**
     * The patient's visits for the Mondok / Sehat / Diagnosa selects: date + doctor, tanda vital of its asesmen perawat, its diagnosa kerja and the keterangan
     * of its Surat Diagnosa (a visit has at most one, saving again replaces it). Only examined visits up to today:
     * no cancelled ones and no transactions (beli produk, lab, ...), unless they already have a Surat Diagnosa.
     */
    private function visitOptions($pasienId): array
    {
        $visits = Visitation::where('pasien_id', $pasienId)
            ->where(function ($q) {
                $q->where(function ($v) {
                    $v->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
                        ->whereDate('tanggal_visitation', '<=', now()->toDateString())
                        ->where(fn ($j) => $j->whereIn('jenis_kunjungan', Visitation::CLINICAL_TYPES)->orWhereNull('jenis_kunjungan'));
                })->orWhereIn('id', SuratDiagnosa::whereNotNull('visitation_id')->select('visitation_id'));
            })
            ->with(['dokter.user:id,name', 'asesmenPenunjang', 'asesmenPerawat', 'cppts'])
            ->orderByDesc('tanggal_visitation')->orderByDesc('id')
            ->get(['id', 'pasien_id', 'dokter_id', 'tanggal_visitation']);
        $keterangan = SuratDiagnosa::whereIn('visitation_id', $visits->pluck('id'))->pluck('keterangan', 'visitation_id');

        return $visits->map(function ($visit) use ($keterangan) {
            $tanggal = $visit->tanggal_visitation ? Carbon::parse($visit->tanggal_visitation) : null;

            return [
                'id' => $visit->id,
                'label' => ($tanggal ? $tanggal->format('d/m/Y') : '-') . ' — ' . ($visit->dokter->user->name ?? 'Tanpa dokter'),
                'tanggal' => $tanggal ? $tanggal->format('Y-m-d') : null,
                'dokter_id' => $visit->dokter_id,
                'diagnosa' => $visit->diagnosaList(),
                'vital' => $visit->asesmenPerawat ? \App\Support\DataImpor::vitalPerawat($visit->asesmenPerawat) : null,
                'has_surat_diagnosa' => $keterangan->has($visit->id),
                'keterangan' => $keterangan->get($visit->id),
            ];
        })->all();
    }

    /** Admin, or the doctor the surat is for, may delete it */
    private function canDelete($surat): bool
    {
        $user = Auth::user();

        return $user && ($user->hasRole('Admin') || optional($surat->dokter)->user_id === $user->id);
    }

    /** Doctor name with the spesialisasi under it (as in the letter: of the visit's klinik), for the tables */
    private function dokterCell($surat): string
    {
        $visit = $this->visitForSurat($surat->pasien_id, Carbon::parse($surat->created_at ?? now()), $surat->visitation_id, $surat->dokter_id);
        $nama = e($surat->dokter->user->name ?? '-');
        $spesialisasi = $surat->dokter?->spesialisasiForKlinik($visit?->klinik_id)?->nama;

        return $nama . ($spesialisasi ? '<div class="small text-muted">' . e($spesialisasi) . '</div>' : '');
    }

    /** Date of the surat with who made it under it (unknown for a surat from before that was kept) */
    private function tanggalCell($surat, $tanggal): string
    {
        return ($tanggal ? $tanggal->format('d/m/Y') : '-')
            . ($surat->pembuat ? '<div class="small text-muted">oleh ' . e($surat->pembuat->name) . '</div>' : '');
    }

    /** Visible Cetak (prints the PDF straight away) and, when allowed, Hapus buttons */
    private function aksiButtons(string $printUrl, string $title, string $deleteUrl, bool $canDelete): string
    {
        $html = '<a href="' . e($printUrl) . '" class="btn btn-sm btn-outline-primary btn-pdf-print js-surat-kertas mr-1" data-title="' . e($title) . '"><i class="fas fa-print mr-1"></i>Cetak</a>';
        if ($canDelete) {
            $html .= '<button type="button" class="btn btn-sm btn-outline-danger btn-hapus-surat" data-url="' . e($deleteUrl) . '" data-title="' . e($title) . '"><i class="fas fa-trash-alt mr-1"></i>Hapus</button>';
        }

        return '<div class="text-nowrap">' . $html . '</div>';
    }

    private function istirahatData($pasienId)
    {
        $surats = SuratIstirahat::where('pasien_id', $pasienId)
            ->with('dokter.user:id,name', 'dokter.spesialisasi:id,nama', 'pembuat:id,name')
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        return datatables()->of($surats)
            ->addColumn('dokter_name', fn ($surat) => $this->dokterCell($surat))
            ->addColumn('periode', function ($surat) {
                return Carbon::parse($surat->tanggal_mulai)->format('d/m/Y') . ' – ' . Carbon::parse($surat->tanggal_selesai)->format('d/m/Y')
                    . '<div class="small text-muted">' . (int) $surat->jumlah_hari . ' hari</div>';
            })
            ->addColumn('tanggal_dibuat', fn ($surat) => $this->tanggalCell($surat, $surat->created_at))
            ->addColumn('aksi', fn ($surat) => $this->aksiButtons(
                route('surat.istirahat', $surat->id), 'Surat Istirahat',
                route('erm.suratistirahat.destroy', $surat->id), $this->canDelete($surat)
            ))
            ->rawColumns(['dokter_name', 'periode', 'tanggal_dibuat', 'aksi'])
            ->make(true);
    }

    /**
     * Tell Perawat, Pendaftaran, Farmasi and the dokter whose signature it carries about a new surat. Never fails the save.
     * Spesialisasi follows the klinik of the visit, or the dokter's own klinik (surat istirahat has no visit).
     */
    private function notifySurat($surat, string $title, array $detailLines, string $printUrl, $klinikId = null): void
    {
        try {
            $notif = \App\Support\ErmStaffNotifications::class;
            $surat->load(['pasien:id,nama', 'dokter.user:id,name', 'dokter.spesialisasi:id,nama']);
            $sender = optional(Auth::user())->name;

            $message = implode("\n", array_merge([
                'Pasien: ' . $notif::pasienLabel($surat->pasien),
                'Dokter: ' . $notif::dokterLabel($surat->dokter, $klinikId ?: optional($surat->dokter)->klinik_id, $sender),
            ], $detailLines, ['Dibuat oleh: ' . ($sender ?: '-')]));

            $notifikasi = new \App\Notifications\SuratNotification($title, $message, $sender, $printUrl);
            $notif::send($notifikasi);
            $notif::sendDokter($notifikasi, $surat->dokter);
        } catch (\Throwable $e) {
            Log::error('Surat notification failed: ' . $e->getMessage(), ['surat_id' => $surat->id ?? null]);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'pasien_id' => 'required|exists:erm_pasiens,id',
            'dokter_id' => 'required|exists:erm_dokters,id',
            'tanggal_mulai' => 'required|date|after_or_equal:' . now()->subDays(self::MAX_GESER_HARI)->toDateString() . '|before_or_equal:' . now()->addDays(self::MAX_GESER_HARI)->toDateString(),
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ], [
            'dokter_id.required' => 'Pilih dokter.',
            'dokter_id.exists' => 'Dokter tidak ditemukan.',
            'tanggal_mulai.required' => 'Tanggal mulai harus diisi.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai paling lama ' . self::MAX_GESER_HARI . ' hari yang lalu.',
            'tanggal_mulai.before_or_equal' => 'Tanggal mulai paling jauh ' . self::MAX_GESER_HARI . ' hari ke depan.',
            'tanggal_selesai.required' => 'Tanggal selesai harus diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $jumlahHari = Carbon::parse($request->tanggal_mulai)->startOfDay()->diffInDays(Carbon::parse($request->tanggal_selesai)->startOfDay()) + 1;
        if ($jumlahHari > self::MAX_HARI_ISTIRAHAT) {
            return response()->json([
                'message' => 'Maksimal istirahat ' . self::MAX_HARI_ISTIRAHAT . ' hari.',
                'errors' => ['tanggal_selesai' => ['Maksimal istirahat ' . self::MAX_HARI_ISTIRAHAT . ' hari.']],
            ], 422);
        }

        $sama = SuratIstirahat::where($request->only('pasien_id', 'dokter_id'))
            ->whereDate('tanggal_mulai', $request->tanggal_mulai)->whereDate('tanggal_selesai', $request->tanggal_selesai)->exists();
        if ($sama) {
            return response()->json(['message' => 'Surat istirahat yang sama sudah ada. Cetak dari daftar.'], 422);
        }

        $surat = SuratIstirahat::create([
            'pasien_id' => $request->pasien_id,
            'dokter_id' => $request->dokter_id,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'jumlah_hari' => $jumlahHari,
            'created_by' => Auth::id(),
        ]);

        $notif = \App\Support\ErmStaffNotifications::class;
        $this->notifySurat($surat, 'Surat Istirahat Baru', [
            'Istirahat: ' . $jumlahHari . ' hari (' . $notif::tanggal($surat->tanggal_mulai) . ' – ' . $notif::tanggal($surat->tanggal_selesai) . ')',
        ], route('surat.istirahat', $surat->id));
        Log::info('Surat istirahat dibuat', ['id' => $surat->id, 'dokter_id' => $surat->dokter_id, 'user_id' => Auth::id()]);

        return response()->json([
            'success' => true,
            'message' => 'Surat istirahat ' . $jumlahHari . ' hari dibuat.',
            'id' => $surat->id,
            'print_url' => route('surat.istirahat', $surat->id),
        ]);
    }

    public function destroy($id)
    {
        $surat = SuratIstirahat::with('dokter')->findOrFail($id);
        abort_unless($this->canDelete($surat), 403, 'Hanya Admin atau dokter surat ini yang dapat menghapusnya.');
        $surat->delete();
        Log::info('Surat istirahat dihapus', $surat->only('id', 'pasien_id', 'dokter_id', 'tanggal_mulai', 'tanggal_selesai') + ['user_id' => Auth::id()]);

        return response()->json(['success' => true, 'message' => 'Surat istirahat dihapus.']);
    }

    public function suratIstirahat($id)
    {
        $surat = SuratIstirahat::with(['dokter.user', 'dokter.spesialisasi', 'pasien'])->findOrFail($id);
        $tanggal = Carbon::parse($surat->created_at ?? now());

        return $this->streamSurat('erm.suratistirahat.print-simple', array_merge(
            $this->suratCommon($surat->pasien, $surat->dokter, $tanggal, $this->visitForSurat($surat->pasien_id, $tanggal, null, $surat->dokter_id)),
            [
                'tanggal_mulai' => $surat->tanggal_mulai,
                'tanggal_selesai' => $surat->tanggal_selesai,
                'jumlah_hari' => $surat->jumlah_hari,
            ]
        ), 'SuratIstirahat', $surat->pasien_id, $tanggal);
    }

    public function suratMondok($id)
    {
        $surat = SuratMondok::with(['dokter.user', 'dokter.spesialisasi', 'pasien'])->findOrFail($id);
        $tanggal = Carbon::parse($surat->created_at ?? now());

        return $this->streamSurat('erm.suratmondok.print-simple', array_merge(
            $this->suratCommon($surat->pasien, $surat->dokter, $tanggal, $this->visitForSurat($surat->pasien_id, $tanggal, $surat->visitation_id, $surat->dokter_id)),
            [
                'tujuan_igd' => $surat->tujuan_igd,
                'diagnosa' => $surat->diagnosa,
                'instruksi_terapi' => $surat->instruksi_terapi,
            ]
        ), 'SuratMondok', $surat->pasien_id, $tanggal);
    }

    /**
     * The visit a surat belongs to, for its klinik letterhead: the stored one (Surat Mondok), else the patient's
     * visit on the surat's date (with the surat's dokter first, so two klinik on one day pick the right one),
     * else the last one before it, else the latest. Surat Istirahat has no visit column.
     */
    private function visitForSurat($pasienId, Carbon $tanggal, $visitationId = null, $dokterId = null): ?Visitation
    {
        if ($visitationId && ($visit = Visitation::with('klinik')->find($visitationId))) {
            return $visit;
        }
        $visits = Visitation::with('klinik')->where('pasien_id', $pasienId)->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN);
        $sameDay = (clone $visits)->whereDate('tanggal_visitation', $tanggal->toDateString());

        return ($dokterId ? (clone $sameDay)->where('dokter_id', $dokterId)->latest('id')->first() : null)
            ?? $sameDay->latest('id')->first()
            ?? (clone $visits)->whereDate('tanggal_visitation', '<', $tanggal->toDateString())->latest('tanggal_visitation')->first()
            ?? (clone $visits)->latest('tanggal_visitation')->first();
    }

    /** Fields shared by Surat Istirahat and Surat Mondok; the patient's age is the age on the surat's date */
    private function suratCommon(?Pasien $pasien, ?Dokter $dokter, Carbon $tanggal, ?Visitation $visit): array
    {
        abort_if(!$pasien, 404, 'Data pasien surat ini tidak ditemukan.');

        // Doctor's QR signature as a small JPEG (DomPDF needs seconds for the big PNG)
        $ttdFile = basename((string) ($dokter->ttd ?? ''));

        return [
            'kop' => PdfLetterhead::forVisitation($visit ?? new Visitation()),
            'identitas' => \App\Support\IdentitasPasien::untuk($pasien, $tanggal),
            'nama_dokter' => $dokter->user->name ?? '-',
            // Of the letterhead's klinik: a dokter can practise as something else in another klinik
            'spesialisasi' => $dokter?->spesialisasiForKlinik($visit?->klinik_id)?->nama,
            'ttd' => $ttdFile !== '' ? PdfLetterhead::logo('img/qr/' . $ttdFile, 300) : null,
            'tanggal_surat' => $tanggal->copy()->locale('id')->translatedFormat('j F Y'),
        ];
    }

    private function streamSurat(string $view, array $data, string $what, $pasienId, Carbon $tanggal)
    {
        $fileName = $what . '_' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $pasienId) . '_' . $tanggal->format('Ymd') . '.pdf';
        [$kertas, $lebar] = PdfLetterhead::kertas(request()->query('kertas'));
        try {
            return Pdf::loadView($view, $data + ['kopPaper' => $lebar])->setPaper($kertas, 'portrait')->stream($fileName);
        } catch (\Throwable $e) {
            Log::error($what . ' PDF gagal dibuat: ' . $e->getMessage());

            return response()->json(['message' => 'PDF gagal dibuat. Silakan coba lagi atau hubungi admin.'], 500);
        }
    }

    public function getAsesmenData($visitation_id)
    {
        $visitation = Visitation::with(['asesmenPenunjang', 'cppts'])->find($visitation_id);

        return response()->json([
            'diagnosa' => implode(', ', $visitation?->diagnosaList() ?? []),
            'instruksi_terapi' => $visitation?->asesmenPenunjang?->standing_order ?? '',
        ]);
    }

    public function storeMondok(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'pasien_id' => 'required|exists:erm_pasiens,id',
            'dokter_id' => 'required|exists:erm_dokters,id',
            'tujuan_igd' => 'required|string|max:255',
            'diagnosa' => 'required|string',
            'instruksi_terapi' => 'required|string',
            'created_at' => 'nullable|date',
        ], [
            'dokter_id.required' => 'Pilih dokter.',
            'dokter_id.exists' => 'Dokter tidak ditemukan.',
            'tujuan_igd.required' => 'Tujuan IGD harus diisi.',
            'diagnosa.required' => 'Diagnosa harus diisi.',
            'instruksi_terapi.required' => 'Instruksi terapi harus diisi.',
        ]);

        $visitation = Visitation::where('id', $request->visitation_id)
            ->where('pasien_id', $request->pasien_id)
            ->first();

        if (! $visitation) {
            return response()->json([
                'message' => 'Kunjungan tidak sesuai dengan pasien.',
                'errors' => ['visitation_id' => ['Kunjungan tidak sesuai dengan pasien.']],
            ], 422);
        }

        if ((int) $visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return response()->json(['message' => 'Kunjungan ini sudah dibatalkan, suratnya tidak bisa dibuat.'], 422);
        }

        if ($request->filled('created_at')) {
            $suratDate = Carbon::parse($request->created_at);
        } elseif ($visitation->tanggal_visitation) {
            $suratDate = Carbon::parse($visitation->tanggal_visitation);
        } else {
            $suratDate = now();
        }

        // Dated from the visit up to today
        $tanggalVisit = $visitation->tanggal_visitation ? Carbon::parse($visitation->tanggal_visitation) : null;
        if ($suratDate->toDateString() > now()->toDateString() || ($tanggalVisit && $suratDate->toDateString() < $tanggalVisit->toDateString())) {
            $pesan = 'Tanggal surat harus antara tanggal kunjungan' . ($tanggalVisit ? ' (' . $tanggalVisit->format('d/m/Y') . ')' : '') . ' dan hari ini.';

            return response()->json(['message' => $pesan, 'errors' => ['created_at' => [$pesan]]], 422);
        }

        $sama = SuratMondok::where($request->only('visitation_id', 'dokter_id', 'tujuan_igd', 'diagnosa', 'instruksi_terapi'))
            ->whereDate('created_at', $suratDate->toDateString())->exists();
        if ($sama) {
            return response()->json(['message' => 'Surat mondok yang sama sudah ada. Cetak dari daftar.'], 422);
        }

        $surat = SuratMondok::create([
            'visitation_id' => $visitation->id,
            'pasien_id' => $request->pasien_id,
            'dokter_id' => $request->dokter_id,
            'tujuan_igd' => $request->tujuan_igd,
            'diagnosa' => $request->diagnosa,
            'instruksi_terapi' => $request->instruksi_terapi,
            'created_by' => Auth::id(),
            'created_at' => $suratDate,
            'updated_at' => $suratDate,
        ]);

        $this->notifySurat($surat, 'Surat Mondok Baru', [
            'Tujuan IGD: ' . $surat->tujuan_igd,
            'Diagnosa: ' . \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', strip_tags($surat->diagnosa)), 120),
            'Tanggal: ' . \App\Support\ErmStaffNotifications::tanggal($suratDate),
        ], route('surat.mondok', $surat->id), $visitation->klinik_id);
        Log::info('Surat mondok dibuat', ['id' => $surat->id, 'dokter_id' => $surat->dokter_id, 'user_id' => Auth::id()]);

        return response()->json([
            'success' => true,
            'message' => 'Surat mondok dibuat.',
            'id' => $surat->id,
            'print_url' => route('surat.mondok', $surat->id),
        ]);
    }

    public function destroyMondok($id)
    {
        $surat = SuratMondok::with('dokter')->findOrFail($id);
        abort_unless($this->canDelete($surat), 403, 'Hanya Admin atau dokter surat ini yang dapat menghapusnya.');
        $surat->delete();
        Log::info('Surat mondok dihapus', $surat->only('id', 'pasien_id', 'dokter_id', 'tujuan_igd') + ['user_id' => Auth::id()]);

        return response()->json(['success' => true, 'message' => 'Surat mondok dihapus.']);
    }

    // ---- Surat Sehat ----

    public function getSehatData($pasien_id)
    {
        $surats = SuratSehat::where('pasien_id', $pasien_id)
            ->with('dokter.user:id,name', 'dokter.spesialisasi:id,nama', 'pembuat:id,name')
            ->orderByDesc('tanggal')->orderByDesc('id')->get();

        return datatables()->of($surats)
            ->addColumn('dokter_name', fn ($surat) => $this->dokterCell($surat))
            ->addColumn('hasil', fn ($surat) => $surat->sehat ? 'Sehat' : 'Tidak sehat')
            ->addColumn('tanggal_dibuat', fn ($surat) => $this->tanggalCell($surat, $surat->tanggal))
            ->addColumn('aksi', fn ($surat) => $this->aksiButtons(
                route('surat.sehat', $surat->id), 'Surat Sehat',
                route('erm.suratsehat.destroy', $surat->id), $this->canDelete($surat)
            ))
            ->rawColumns(['dokter_name', 'tanggal_dibuat', 'aksi'])
            ->make(true);
    }

    public function storeSehat(Request $request)
    {
        // 36,5 / 60,5: decimal comma
        foreach (['tb', 'bb', 'suhu'] as $angka) {
            $request->merge([$angka => str_replace(',', '.', trim((string) $request->input($angka))) ?: null]);
        }
        $visitation = Visitation::with('pasien:id,tanggal_lahir')->where('pasien_id', $request->pasien_id)->find($request->visitation_id);
        if (!$visitation) {
            return response()->json(['message' => 'Pilih kunjungan pasien ini.'], 422);
        }
        if ((int) $visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return response()->json(['message' => 'Kunjungan ini sudah dibatalkan, suratnya tidak bisa dibuat.'], 422);
        }

        // Same rule as the asesmen perawat: tanda vital required for adults
        $tanggalVisit = Carbon::parse($visitation->tanggal_visitation ?? now())->toDateString();
        $lahir = $visitation->pasien?->tanggal_lahir;
        $dewasa = !$lahir || Carbon::parse($lahir)->diff(Carbon::parse($tanggalVisit))->y >= 18;
        $data = $request->validate([
            'dokter_id' => 'required|exists:erm_dokters,id',
            'tanggal' => 'required|date|after_or_equal:' . $tanggalVisit . '|before_or_equal:' . now()->toDateString(),
            'keperluan' => 'required|string|max:191',
            'tb' => 'nullable|numeric|between:30,250',
            'bb' => 'nullable|numeric|between:1,400',
            'buta_warna' => 'nullable|in:' . implode(',', array_keys(SuratSehat::BUTA_WARNA)),
            'sehat' => 'required|boolean',
            'catatan' => 'nullable|required_if:sehat,0|string|max:500',
        ] + TandaVital::rules($dewasa), [
            'dokter_id.required' => 'Pilih dokter.',
            'dokter_id.exists' => 'Dokter tidak ditemukan.',
            'tanggal.*' => 'Tanggal surat harus antara tanggal kunjungan (' . Carbon::parse($tanggalVisit)->format('d/m/Y') . ') dan hari ini.',
            'keperluan.required' => 'Keperluan surat harus diisi.',
            'tb.*' => 'Tinggi badan diisi dalam cm, antara 30 dan 250.',
            'bb.*' => 'Berat badan diisi dalam kg, antara 1 dan 400.',
            'sehat.required' => 'Pilih hasil pemeriksaan: sehat atau tidak sehat.',
            'catatan.required_if' => 'Isi catatan kalau hasilnya tidak sehat.',
        ] + TandaVital::messages());

        $sama = SuratSehat::where('visitation_id', $visitation->id)->where('dokter_id', $data['dokter_id'])
            ->where('keperluan', $data['keperluan'])->whereDate('tanggal', $data['tanggal'])->exists();
        if ($sama) {
            return response()->json(['message' => 'Surat sehat untuk keperluan ini sudah ada. Cetak dari daftar, atau hapus dulu kalau isinya salah.'], 422);
        }

        $surat = SuratSehat::create($data + [
            'visitation_id' => $visitation->id,
            'pasien_id' => $visitation->pasien_id,
            'created_by' => Auth::id(),
        ]);
        Log::info('Surat sehat dibuat', ['id' => $surat->id, 'dokter_id' => $surat->dokter_id, 'user_id' => Auth::id()]);

        $this->notifySurat($surat, 'Surat Sehat Baru', [
            'Hasil: ' . ($surat->sehat ? 'Sehat' : 'Tidak sehat'),
            'Keperluan: ' . $surat->keperluan,
            'Tanggal: ' . \App\Support\ErmStaffNotifications::tanggal($surat->tanggal),
        ], route('surat.sehat', $surat->id), $visitation->klinik_id);

        return response()->json([
            'success' => true,
            'message' => 'Surat sehat dibuat.',
            'id' => $surat->id,
            'print_url' => route('surat.sehat', $surat->id),
        ]);
    }

    public function destroySehat($id)
    {
        $surat = SuratSehat::with('dokter')->findOrFail($id);
        abort_unless($this->canDelete($surat), 403, 'Hanya Admin atau dokter surat ini yang dapat menghapusnya.');
        $surat->delete();
        Log::info('Surat sehat dihapus', $surat->only('id', 'pasien_id', 'dokter_id', 'keperluan') + ['user_id' => Auth::id()]);

        return response()->json(['success' => true, 'message' => 'Surat sehat dihapus.']);
    }

    public function suratSehat($id)
    {
        $surat = SuratSehat::with(['dokter.user', 'dokter.spesialisasi', 'pasien', 'visitation'])->findOrFail($id);
        $tanggal = Carbon::parse($surat->tanggal);
        $angka = fn ($nilai) => rtrim(rtrim(number_format((float) $nilai, 1, ',', '.'), '0'), ',');

        // Only what was examined is printed
        $pemeriksaan = array_filter([
            'Tinggi badan' => $surat->tb ? $angka($surat->tb) . ' cm' : null,
            'Berat badan' => $surat->bb ? $angka($surat->bb) . ' kg' : null,
            'Tekanan darah' => $surat->td ? $surat->td . ' mmHg' : null,
            'Nadi' => $surat->nadi ? $surat->nadi . ' x/menit' : null,
            'Pernapasan' => $surat->rr ? $surat->rr . ' x/menit' : null,
            'Suhu' => $surat->suhu ? $angka($surat->suhu) . ' °C' : null,
            'Buta warna' => SuratSehat::BUTA_WARNA[$surat->buta_warna] ?? null,
        ]);

        return $this->streamSurat('erm.suratsehat.print', array_merge(
            $this->suratCommon($surat->pasien, $surat->dokter, $tanggal, $this->visitForSurat($surat->pasien_id, $tanggal, $surat->visitation_id, $surat->dokter_id)),
            [
                'surat' => $surat,
                'pemeriksaan' => $pemeriksaan,
                'tanggal_periksa' => Carbon::parse($surat->visitation->tanggal_visitation ?? $tanggal)->locale('id')->translatedFormat('j F Y'),
                'sip' => trim((string) $surat->dokter?->sip) ?: null,
            ]
        ), 'SuratSehat', $surat->pasien_id, $tanggal);
    }

    public function getMondokData($pasien_id)
    {
        $suratsMondok = SuratMondok::where('pasien_id', $pasien_id)
            ->with('dokter.user:id,name', 'dokter.spesialisasi:id,nama', 'pembuat:id,name')
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        return datatables()->of($suratsMondok)
            ->addColumn('dokter_name', fn ($surat) => $this->dokterCell($surat))
            // Escaped by DataTables (not in rawColumns)
            ->addColumn('tujuan_igd_short', fn ($surat) => \Illuminate\Support\Str::limit((string) $surat->tujuan_igd, 40))
            ->addColumn('tanggal_dibuat', fn ($surat) => $this->tanggalCell($surat, $surat->created_at))
            ->addColumn('aksi', fn ($surat) => $this->aksiButtons(
                route('surat.mondok', $surat->id), 'Surat Mondok',
                route('erm.suratmondok.destroy', $surat->id), $this->canDelete($surat)
            ))
            ->rawColumns(['dokter_name', 'tanggal_dibuat', 'aksi'])
            ->make(true);
    }
}
