<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use App\Models\ERM\Visitation;
use App\Models\ERM\SuratDiagnosa;
use App\Support\ResumeMedis;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RiwayatKunjunganController extends Controller
{
    /** Who can open a resume medis: medical content, so not Kasir and Finance */
    public const ROLE_RESUME = 'Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Manager';

    public function getDataDiagnosisTable($pasienId)
    {
        $diagnosas = SuratDiagnosa::whereHas('visitation', function($q) use ($pasienId) {
            $q->where('pasien_id', $pasienId);
        })->with(['visitation.dokter.user', 'visitation.dokter.spesialisasi', 'visitation.spesialisasi', 'pembuat:id,name'])
            ->orderByDesc('updated_at')->get();

        return \Yajra\DataTables\DataTables::of($diagnosas)
            ->addIndexColumn()
            ->addColumn('dokter', function($row) {
                return $row->visitation->dokter->user->name ?? '-';
            })
            ->addColumn('spesialisasi', function($row) {
                return $row->visitation->listSpesialisasiNama() ?? '-';
            })
            ->addColumn('tanggal', function($row) {
                return $row->created_at ? $row->created_at->format('d/m/Y') : '-';
            })
            ->addColumn('pembuat', fn ($row) => $row->pembuat->name ?? null)
            // Escaped by DataTables (not in rawColumns)
            ->editColumn('keterangan', fn ($row) => $row->keterangan ?? '-')
            ->addColumn('aksi', function($row) {
                // Printed straight away (.btn-pdf-print, public/js/erm-pdf-preview.js); Ubah fills the form again
                $printUrl = route('riwayatkunjungan.print-surat-diagnosis', $row->visitation_id);
                $printUrlEn = route('riwayatkunjungan.print-surat-diagnosis-en', $row->visitation_id);
                $bolehBuat = SuratIstirahatController::bolehBuat();
                // The keterangan is in Indonesian: whoever can make the letter is asked for its English version first
                $tanyaEn = $bolehBuat && trim((string) $row->keterangan) !== '';
                return '<div class="text-nowrap">'
                    . '<a href="' . $printUrl . '" class="btn btn-sm btn-outline-primary btn-pdf-print js-surat-kertas mr-1" data-title="Surat Keterangan Diagnosis"><i class="fas fa-print mr-1"></i>Cetak</a>'
                    . '<a href="' . $printUrlEn . '" class="btn btn-sm btn-outline-info ' . ($tanyaEn ? 'btn-diagnosa-en' : 'btn-pdf-print js-surat-kertas') . ' mr-1" data-title="Medical Diagnosis Certificate"><i class="fas fa-print mr-1"></i>EN</a>'
                    // Visit ids are 21 digits: never cast them to int
                    . ($bolehBuat
                        ? '<button type="button" class="btn btn-sm btn-outline-secondary btn-ubah-diagnosa" data-visit="' . e($row->visitation_id) . '"><i class="fas fa-pen mr-1"></i>Ubah</button>' : '')
                    . ($this->bolehHapusDiagnosa($row)
                        ? '<button type="button" class="btn btn-sm btn-outline-danger btn-hapus-surat ml-1" data-url="' . e(route('riwayatkunjungan.hapus-surat-diagnosis', $row->visitation_id)) . '" data-visit="' . e($row->visitation_id) . '" data-title="Surat Diagnosa"><i class="fas fa-trash mr-1"></i>Hapus</button>' : '')
                    . '</div>';
            })
            ->rawColumns(['aksi'])
            ->make(true);
    }
    public function index(Request $request, $pasien)
    {
        // The table's own requests need none of the page data below
        if ($request->ajax()) {
            return $this->riwayatData($request, $pasien);
        }

        // The visit the page was opened from (navbar menu + identity card), so the menu keeps pointing at it;
        // the patient's latest visit when none is given
        $visitation = $request->filled('visitation_id')
            ? Visitation::where('pasien_id', $pasien)->whereKey($request->query('visitation_id'))->first()
            : null;
        $visitation ??= Visitation::where('pasien_id', $pasien)->latest()->first();
        abort_if(!$visitation, 404, 'Pasien ini belum punya kunjungan.');

        $pasienData = PasienHelperController::getDataPasien($visitation->id);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitation->id);

        $invoices = \App\Models\Finance\Invoice::whereHas('visitation', fn ($q) => $q->where('pasien_id', $pasien));
        $lastVisit = Visitation::where('pasien_id', $pasien)->where('status_kunjungan', 2)->max('tanggal_visitation');

        return view('erm.riwayatkunjungan.index', array_merge([
            'visitation' => $visitation,
            'pasien' => $pasien,
            'jenisFilters' => Visitation::rawatJalanFilters(),
            'stats' => [
                'total_visits' => Visitation::where('pasien_id', $pasien)->where('status_kunjungan', 2)->count(),
                'last_visit' => $lastVisit ? \Carbon\Carbon::parse($lastVisit)->translatedFormat('d M Y') : '-',
                'total_tagihan' => (clone $invoices)->sum('total_amount'),
                'total_terbayar' => (clone $invoices)->sum('amount_paid'),
            ],
        ], $pasienData, $createKunjunganData));
    }

    private const STATUS_KUNJUNGAN = [
        0 => ['Tidak datang', '#94a3b8'],
        1 => ['Belum diperiksa', '#d97706'],
        2 => ['Sudah diperiksa', '#16a34a'],
        Visitation::STATUS_DIBATALKAN => ['Dibatalkan', '#dc2626'],
    ];

    /** Filters shared by the rows and the chip counts: status, date range and unpaid bill (jenis is the chips themselves). */
    private function applyRiwayatFilters($query, Request $request): void
    {
        if ($request->filled('status_kunjungan')) {
            $query->where('status_kunjungan', $request->get('status_kunjungan'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('tanggal_visitation', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('tanggal_visitation', '<=', $request->get('date_to'));
        }
        // Belum lunas: the visit's invoice is issued or partly paid
        if ($request->get('bayar') === 'belum') {
            $query->whereHas('invoice', fn ($q) => $q->whereIn('status', ['issued', 'partial']));
        }
    }

    private const INVOICE_LABEL = ['paid' => ['Lunas', '#16a34a'], 'partial' => ['Dibayar sebagian', '#0284c7'], 'issued' => ['Ditagih', '#d97706']];

    /** DataTable rows of the Riwayat Kunjungan page (+ the per-chip counts and how many visits the filters hide). */
    private function riwayatData(Request $request, $pasien)
    {
        $filters = Visitation::rawatJalanFilters();

        $kunjungan = Visitation::with([
                'metodeBayar:id,nama', 'dokter.user:id,name', 'dokter.spesialisasi:id,nama', 'spesialisasi:id,nama',
                'asesmenPenunjang:id,visitation_id,diagnosakerja_1,diagnosakerja_2,diagnosakerja_3,diagnosakerja_4,diagnosakerja_5,diagnosakerja_6',
                'cppts:id,visitation_id,user_id,icd_10,a',
                'invoice:id,visitation_id,total_amount,amount_paid,status',
            ])
            ->select('erm_visitations.*') // ini penting!
            ->withCount(['riwayatTindakan', 'resepDokter', 'labPermintaan'])
            ->selectSub(fn ($q) => $q->from('erm_radiologi_permintaan')->selectRaw('count(*)')
                ->whereColumn('erm_radiologi_permintaan.visitation_id', 'erm_visitations.id'), 'radiologi_count')
            ->where('pasien_id', $pasien);
        // Newest first unless the user sorts a column (a fixed orderBy here would override that sort)
        if (!$request->has('order')) {
            $kunjungan->orderByDesc('tanggal_visitation')->orderByDesc('erm_visitations.created_at');
        }
        $this->applyRiwayatFilters($kunjungan, $request);

        // Visits per jenis chip under the other filters
        $countQuery = Visitation::where('pasien_id', $pasien);
        $this->applyRiwayatFilters($countQuery, $request);
        $perType = $countQuery->selectRaw('jenis_kunjungan, count(*) as c')->groupBy('jenis_kunjungan')->pluck('c', 'jenis_kunjungan');
        $jenisCounts = collect($filters)->map(fn ($f) => $f['types'] ? collect($f['types'])->sum(fn ($t) => (int) ($perType[$t] ?? 0)) : (int) $perType->sum());

        if ($request->filled('jenis_kunjungan')) {
            // Same groups as the Rawat Jalan filter ('klinis', 'produk', or one type)
            $jenis = (string) $request->get('jenis_kunjungan');
            $kunjungan->whereIn('jenis_kunjungan', $filters[$jenis]['types'] ?? [(int) $jenis]);
        }

        $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $badge = fn ($label, $color) => '<span class="rk-badge" style="--rk-c:' . $color . '">' . e($label) . '</span>';

        return DataTables::of($kunjungan)
            ->with('jenis_counts', $jenisCounts)
            ->with('total_all', Visitation::where('pasien_id', $pasien)->count())
            ->addIndexColumn()
            ->addColumn('kunjungan', function ($row) use ($badge) {
                [$label, $color] = self::STATUS_KUNJUNGAN[(int) $row->status_kunjungan] ?? ['Status ' . $row->status_kunjungan, '#64748b'];
                return '<div class="rk-date">' . e(\Carbon\Carbon::parse($row->tanggal_visitation)->translatedFormat('d F Y')) . '</div>'
                    . '<div class="rk-badges">' . $badge(Visitation::typeLabel($row->jenis_kunjungan), Visitation::TYPE_COLORS[(int) $row->jenis_kunjungan] ?? '#64748b')
                    . $badge($label, $color) . '</div>';
            })
            ->addColumn('dokter', function ($row) {
                $spesialisasi = $row->listSpesialisasiNama();
                return '<div class="rk-dokter">' . e(optional(optional($row->dokter)->user)->name ?? '-') . '</div>'
                    . ($spesialisasi ? '<div class="rk-sub">' . e($spesialisasi) . '</div>' : '');
            })
            ->addColumn('ringkasan', function ($row) {
                $dx = collect($row->diagnosaList());
                $html = $dx->isNotEmpty()
                    ? '<div class="rk-dx" title="' . e($dx->implode(' · ')) . '">' . e($dx->first()) . ($dx->count() > 1 ? ' <span class="rk-sub">+' . ($dx->count() - 1) . '</span>' : '') . '</div>'
                    : '';
                $chips = collect([
                    ['Tindakan', $row->riwayat_tindakan_count, 'fa-syringe'],
                    ['Resep', $row->resep_dokter_count, 'fa-prescription'],
                    ['Lab', $row->lab_permintaan_count, 'fa-flask'],
                    ['Radiologi', $row->radiologi_count, 'fa-x-ray'],
                ])->filter(fn ($c) => (int) $c[1] > 0)
                    ->map(fn ($c) => '<span class="rk-chip-sm"><i class="fas ' . $c[2] . '"></i>' . $c[0] . ' ' . (int) $c[1] . '</span>')->implode('');

                return ($html . ($chips ? '<div class="rk-chips-sm">' . $chips . '</div>' : '')) ?: '<span class="text-muted">-</span>';
            })
            ->addColumn('tagihan', function ($row) use ($rupiah, $badge) {
                // Line 1: amount + status; line 2: what is still due (only when partly paid) and the metode bayar
                $metode = $row->metodeBayar->nama ?? null;
                $invoice = $row->invoice;
                $total = (float) ($invoice->total_amount ?? 0);
                if (!$invoice) {
                    $top = '<span class="rk-amount is-muted">-</span>' . $badge('Belum ditagih', '#94a3b8');
                    $sub = [];
                } elseif ($total <= 0) {
                    $top = '<span class="rk-amount">' . $rupiah(0) . '</span>' . $badge('Tanpa biaya', '#94a3b8');
                    $sub = [];
                } else {
                    [$label, $color] = self::INVOICE_LABEL[$invoice->status] ?? [ucfirst((string) $invoice->status), '#64748b'];
                    $sisa = $total - (float) $invoice->amount_paid;
                    $top = '<span class="rk-amount">' . $rupiah($total) . '</span>' . $badge($label, $color);
                    $sub = $invoice->status === 'partial' && $sisa > 0 ? ['<span class="is-due">Sisa ' . $rupiah($sisa) . '</span>'] : [];
                }
                if ($metode) {
                    $sub[] = e($metode);
                }

                return '<div class="rk-bill">' . $top . '</div>' . ($sub ? '<div class="rk-sub">' . implode(' &middot; ', $sub) . '</div>' : '');
            })
            ->addColumn('aksi', function ($row) {
                $jenis = (int) $row->jenis_kunjungan;
                $btn = fn ($url, $label, $icon, $class) => '<a href="' . e($url) . '" class="btn btn-sm ' . $class . '" target="_blank"><i class="fas ' . $icon . ' mr-1"></i>' . e($label) . '</a>';

                // Beli Produk / Reseller: only the resep; Laboratorium: only the lab page
                if ($jenis === Visitation::TYPE_PRODUK || $jenis === Visitation::TYPE_RESELLER) {
                    return '<div class="rk-actions">' . $btn(route('erm.eresep.create', $row->id), 'Resep', 'fa-prescription', 'btn-outline-success') . '</div>';
                }
                if ($jenis === Visitation::TYPE_LAB) {
                    return '<div class="rk-actions">' . $btn(route('erm.elab.create', $row->id), 'Lab', 'fa-flask', 'btn-outline-warning') . '</div>';
                }

                // Resume: PDF preview in the page's modal (erm-pdf-preview.js). Not for a visit that did not take place (yet)
                $dibatalkan = (int) $row->status_kunjungan === Visitation::STATUS_DIBATALKAN;
                $belumTiba = \Carbon\Carbon::parse($row->tanggal_visitation)->toDateString() > now()->toDateString();
                $buttons = $dibatalkan || $belumTiba || !self::bolehResume() ? '' : '<a href="' . e(route('resume.medis', $row->id)) . '" class="btn btn-sm btn-outline-primary btn-pdf-preview js-surat-kertas" data-title="Resume Medis '
                    . e(\Carbon\Carbon::parse($row->tanggal_visitation)->translatedFormat('d M Y')) . '"><i class="fas fa-file-medical mr-1"></i>Resume</a>';
                // Dokumen: the asesmen or CPPT the doctor filled (none: the Resume above is all there is)
                $dokumen = match (strtolower((string) $row->status_dokumen)) {
                    'cppt' => [route('erm.cppt.create', $row->id), 'CPPT'],
                    'asesmen' => [route('erm.asesmendokter.create', $row->id), 'Asesmen'],
                    default => null,
                };
                if ($dokumen) {
                    $buttons .= $btn($dokumen[0], $dokumen[1], 'fa-notes-medical', 'btn-outline-secondary');
                }
                if (SuratIstirahatController::bolehBuat() && !$dibatalkan) {
                    $buttons .= '<button type="button" class="btn btn-sm btn-outline-success diagnosis-btn" data-id="' . e($row->id) . '"><i class="fas fa-file-signature mr-1"></i>Surat Diagnosis</button>';
                }
                // Slimming / Vaksin / MCU: also their own page
                $servicePage = Visitation::servicePage($jenis, (string) $row->id);
                if ($servicePage) {
                    $buttons .= $btn($servicePage['url'], $servicePage['label'], 'fa-external-link-alt', 'btn-outline-info');
                }

                return '<div class="rk-actions">' . $buttons . '</div>';
            })
            ->rawColumns(['kunjungan', 'dokter', 'ringkasan', 'tagihan', 'aksi'])
            ->make(true);
    }

    // ---- Patient PDFs: resume medis + surat diagnosis (ID / EN) ----

    /** The visit with what the PDFs need; the patient comes from the relation (no full getDataPasien). */
    private function loadVisitForPdf($visitationId, array $relations = ['asesmenPenunjang', 'cppts']): Visitation
    {
        return Visitation::with(['pasien.village.district.regency.province', 'klinik', 'dokter.user', 'dokter.spesialisasi', ...$relations])->findOrFail($visitationId);
    }

    public static function bolehResume(): bool
    {
        return (bool) Auth::user()?->hasAnyRole(explode('|', self::ROLE_RESUME));
    }

    /** Doctor's QR signature ('' when there is none), as a small JPEG: DomPDF needs ~0.4 s for the 500px PNG. */
    private function ttdImage(Visitation $visitation): string
    {
        $file = basename((string) ($visitation->dokter->ttd ?? ''));

        return $file !== '' ? (\App\Support\PdfLetterhead::logo('img/qr/' . $file, 300) ?? '') : '';
    }

    /** Fields shared by every patient PDF; the age is the age on the visit's date (the date on these PDFs), not today's. */
    private function pdfCommon(Visitation $visitation, bool $en = false): array
    {
        $pasien = $visitation->pasien;
        abort_if(!$pasien, 404, 'Data pasien kunjungan ini tidak ditemukan.');

        return [
            'kop' => \App\Support\PdfLetterhead::forVisitation($visitation),
            'visitation_id' => $visitation->id,
            'tanggal_visit' => $visitation->tanggal_visitation,
            'nama_dokter' => $visitation->dokter->user->name ?? 'Dokter',
            'spesialisasi' => $visitation->resolvedSpesialisasi()?->nama ?? '-',
            'identitas' => \App\Support\IdentitasPasien::untuk($pasien, \Carbon\Carbon::parse($visitation->tanggal_visitation ?? now()), $en),
            'ttd_image_path' => $this->ttdImage($visitation),
        ];
    }

    /** "<what>_<No RM>_<tanggal>.pdf", so a download keeps a meaningful name. */
    private function pdfFileName(string $what, Visitation $visitation): string
    {
        return $what . '_' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $visitation->pasien_id) . '_'
            . \Carbon\Carbon::parse($visitation->tanggal_visitation)->format('Ymd') . '.pdf';
    }

    private function streamPdf(string $view, array $data, string $fileName, string $errorMessage, string $kertas = 'a4')
    {
        try {
            return \App\Support\PdfLetterhead::suratPdf($view, $data, $kertas)->stream($fileName);
        } catch (\Exception $e) {
            Log::error($errorMessage . ': ' . $e->getMessage());
            return response()->view('errors.custom', ['message' => $errorMessage . '. Silakan coba lagi atau hubungi admin.', 'exception' => $e], 500);
        }
    }

    /** Resume medis rawat jalan (?kertas=a4|a5); what it says comes from App\Support\ResumeMedis */
    public function resumeMedis($visitationId)
    {
        $visitation = $this->loadVisitForPdf($visitationId, ResumeMedis::relations());
        if ($alasan = ResumeMedis::alasanBelumBisa($visitation)) {
            return response()->json(['message' => $alasan], 422);
        }
        [$kertas, $lebar] = \App\Support\PdfLetterhead::kertas(request()->query('kertas'));

        return $this->streamPdf('erm.riwayatkunjungan.resume-medis', array_merge($this->pdfCommon($visitation), (new ResumeMedis($visitation))->data(), [
            'kopPaper' => $lebar,
        ]), $this->pdfFileName('Resume_Medis', $visitation), 'Gagal membuat resume medis', $kertas);
    }

    public function getDataDiagnosis($visitationId)
    {
        $visitation = Visitation::with(['pasien', 'asesmenPenunjang', 'cppts'])->findOrFail($visitationId);
        $pasien = $visitation->pasien;

        return response()->json([
            'pasien' => $pasien ? [
                'id' => $pasien->id,
                'nama' => $pasien->nama,
                'tanggal_lahir' => $pasien->tanggal_lahir,
                'gender' => in_array($pasien->gender, ['Laki-laki', 'Perempuan'], true) ? $pasien->gender : null,
                'alamat' => $pasien->full_alamat,
            ] : null,
            'diagnoses' => $visitation->diagnosaList(),
            'suratDiagnosa' => SuratDiagnosa::where('visitation_id', $visitationId)->first(['keterangan', 'diagnosa']),
        ]);
    }

    /**
     * Tell Perawat, Pendaftaran and Farmasi about a new surat diagnosa. Never fails the save.
     */
    private function notifySuratDiagnosa(SuratDiagnosa $surat): void
    {
        try {
            $notif = \App\Support\ErmStaffNotifications::class;
            $visitation = Visitation::with(['pasien:id,nama', 'dokter.user:id,name', 'dokter.spesialisasi:id,nama', 'asesmenPenunjang', 'cppts'])
                ->find($surat->visitation_id);
            $sender = optional(Auth::user())->name;
            $diagnosa = $visitation ? implode(', ', $visitation->diagnosaList()) : '';

            $message = implode("\n", [
                'Pasien: ' . $notif::pasienLabel(optional($visitation)->pasien),
                'Dokter: ' . $notif::dokterLabel(optional($visitation)->dokter, optional($visitation)->klinik_id, $sender),
                'Diagnosa: ' . \Illuminate\Support\Str::limit($diagnosa !== '' ? $diagnosa : '-', 120),
                'Tanggal kunjungan: ' . $notif::tanggal(optional($visitation)->tanggal_visitation),
                'Dibuat oleh: ' . ($sender ?: '-'),
            ]);

            $notifikasi = new \App\Notifications\SuratNotification(
                'Surat Diagnosa Baru', $message, $sender, route('riwayatkunjungan.print-surat-diagnosis', $surat->visitation_id)
            );
            $notif::send($notifikasi);
            $notif::sendDokter($notifikasi, optional($visitation)->dokter);
        } catch (\Throwable $e) {
            Log::error('Surat diagnosa notification failed: ' . $e->getMessage(), ['visitation_id' => $surat->visitation_id]);
        }
    }

    public function storeSuratDiagnosis(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            // erm_suratdiagnosa.keterangan is varchar(191)
            'keterangan' => 'nullable|string|max:191'
        ], [
            'keterangan.max' => 'Keterangan maksimal 191 karakter.',
        ]);

        $visitation = Visitation::with(['asesmenPenunjang', 'cppts'])->findOrFail($request->visitation_id);
        if ((int) $visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return response()->json(['message' => 'Kunjungan ini sudah dibatalkan, suratnya tidak bisa dibuat.'], 422);
        }
        // No diagnosa recorded by the dokter: then the keterangan has to say it
        if (!$visitation->diagnosaList() && trim((string) $request->keterangan) === '') {
            return response()->json(['message' => self::SURAT_DIAGNOSA_KOSONG], 422);
        }

        // One surat diagnosa per visit: saving again updates its keterangan and takes the asesmen's diagnosa of now.
        // The diagnosa is kept with the surat, so editing the asesmen later does not change what was issued
        $surat = SuratDiagnosa::firstOrNew(['visitation_id' => $request->visitation_id], ['created_by' => Auth::id()]);
        $surat->fill(['keterangan' => $request->keterangan, 'diagnosa' => $visitation->diagnosaList()])->save();

        Log::info('Surat diagnosa ' . ($surat->wasRecentlyCreated ? 'dibuat' : 'diperbarui'), ['id' => $surat->id, 'visitation_id' => $surat->visitation_id, 'user_id' => Auth::id()]);

        // Only a new surat notifies; editing the keterangan later does not
        if ($surat->wasRecentlyCreated) {
            $this->notifySuratDiagnosa($surat);
        }

        return response()->json([
            'success' => true,
            'created' => $surat->wasRecentlyCreated,
            'message' => $surat->wasRecentlyCreated ? 'Surat diagnosa dibuat.' : 'Surat diagnosa kunjungan ini diperbarui.',
        ]);
    }

    private const SURAT_DIAGNOSA_KOSONG = 'Kunjungan ini belum punya diagnosa dari dokter. Isi diagnosanya di asesmen atau CPPT, atau tulis di keterangan surat.';

    /** The surat diagnosis of a visit in Indonesian or English (?kertas=a4|a5); only when it was made and says something. */
    private function cetakSuratDiagnosis($visitationId, bool $en, string $namaFile)
    {
        $surat = SuratDiagnosa::where('visitation_id', $visitationId)->first();
        if (!$surat) {
            return response()->json(['message' => 'Surat diagnosa kunjungan ini belum dibuat.'], 404);
        }
        $visitation = $this->loadVisitForPdf($visitationId);
        $diagnosa = $surat->diagnosa ?? $visitation->diagnosaList();
        // The saved keterangan is in Indonesian. The English one is typed when printing (?remarks=), and only by who can make the letter
        $keterangan = $en
            ? (SuratIstirahatController::bolehBuat() ? mb_substr(trim((string) request()->query('remarks')), 0, 191) : '')
            : trim((string) $surat->keterangan);
        if (!$diagnosa && $keterangan === '') {
            return response()->json(['message' => $en
                ? 'Surat ini hanya berisi keterangan. Isi keterangan bahasa Inggrisnya dulu sebelum mencetak versi Inggris.' : self::SURAT_DIAGNOSA_KOSONG], 422);
        }
        [$kertas, $lebar] = \App\Support\PdfLetterhead::kertas(request()->query('kertas'));
        $data = $this->pdfCommon($visitation, $en);
        if ($en) {
            $data['spesialisasi'] = self::SPESIALISASI_EN[$data['spesialisasi']] ?? $data['spesialisasi'];
        }

        return $this->streamPdf('erm.riwayatkunjungan.surat-diagnosis' . ($en ? '-en' : ''), array_merge($data, [
            'diagnosis_list' => $diagnosa,
            'keterangan' => $keterangan !== '' ? $keterangan : '-',
            'kopPaper' => $lebar,
        ]), $this->pdfFileName($namaFile, $visitation), 'Gagal membuat surat diagnosis', $kertas);
    }

    private const SPESIALISASI_EN = [
        'Umum' => 'General Practitioner', 'Penyakit Dalam' => 'Internal Medicine', 'Anak' => 'Pediatrics', 'Gigi' => 'Dentistry',
        'Saraf' => 'Neurology', 'Estetika' => 'Aesthetic Medicine', 'Laboratorium' => 'Laboratory Medicine',
    ];

    public function printSuratDiagnosis($visitationId)
    {
        return $this->cetakSuratDiagnosis($visitationId, false, 'Surat_Diagnosis');
    }

    public function printSuratDiagnosisEn($visitationId)
    {
        return $this->cetakSuratDiagnosis($visitationId, true, 'Diagnosis_Certificate');
    }

    /** Admin or the visit's dokter, as for the other letters */
    private function bolehHapusDiagnosa(SuratDiagnosa $surat): bool
    {
        $user = Auth::user();

        return $user && ($user->hasRole('Admin') || $surat->visitation?->dokter?->user_id === $user->id);
    }

    public function hapusSuratDiagnosis($visitationId)
    {
        $surat = SuratDiagnosa::with('visitation.dokter')->where('visitation_id', $visitationId)->firstOrFail();
        abort_unless($this->bolehHapusDiagnosa($surat), 403, 'Hanya Admin atau dokter kunjungan ini yang dapat menghapusnya.');
        $surat->delete();
        Log::info('Surat diagnosa dihapus', $surat->only('id', 'visitation_id', 'diagnosa', 'keterangan') + ['user_id' => Auth::id()]);

        return response()->json(['success' => true, 'message' => 'Surat diagnosa dihapus.']);
    }
}
