<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use App\Models\ERM\AsesmenAnak;
use Illuminate\Http\Request;
use App\Models\ERM\Visitation;
use App\Models\ERM\AsesmenPerawat;
use App\Models\ERM\AsesmenDalam;
use App\Models\ERM\AsesmenPenunjang;
use App\Models\ERM\AsesmenUmum;
use App\Models\ERM\AsesmenEstetika;
use App\Models\ERM\AsesmenGigi;
use App\Models\ERM\AsesmenSaraf;
use App\Models\Finance\Billing;
use App\Models\ERM\JasaMedis;
use App\Models\ERM\Konsultasi;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Support\SaveErrorMessage;


class AsesmenController extends Controller
{
    private const ASESMENT_THT_MODEL = 'App\\Models\\ERM\\AsesmenTht';

    public function create($visitationId)
    {
        $visitation = Visitation::with('dokter.spesialisasi')->findOrFail($visitationId);
        $dataperawat = AsesmenPerawat::where('visitation_id', $visitationId)->first();
        $asesmenPenunjang = AsesmenPenunjang::where('visitation_id', $visitationId)->first();

        $spesialisasiNama = $visitation->resolvedSpesialisasi()->nama ?? '';
        $spesialisasi = Str::slug($spesialisasiNama, '_');

        $asesmen = [
            'penyakit_dalam' => AsesmenDalam::where('visitation_id', $visitationId)->first(),
            'tht' => self::ASESMENT_THT_MODEL::where('visitation_id', $visitationId)->first(),
            'umum' => AsesmenUmum::where('visitation_id', $visitationId)->first(),
            'estetika' => AsesmenEstetika::where('visitation_id', $visitationId)->first(),
            'anak' => AsesmenAnak::where('visitation_id', $visitationId)->first(),
            'saraf' => AsesmenSaraf::where('visitation_id', $visitationId)->first(),
            'gigi' => AsesmenGigi::where('visitation_id', $visitationId)->first(),
        ];
        $currentAsesmen = $asesmen[$spesialisasi] ?? null;

        // Lokalis image logic
        $lokalisDefaults = [
            'penyakit_dalam' => 'img/asesmen/dalam.png',
            'tht' => 'img/asesmen/tht.PNG',
            'estetika' => 'img/asesmen/estetika.png',
            'gigi' => 'img/asesmen/gigi.png',
        ];
        $lokalisPath = old('status_lokalis', $currentAsesmen->status_lokalis ?? null);
        $lokalisBackground = $lokalisPath ?: ($lokalisDefaults[$spesialisasi] ?? 'img/lokalis/default.png');

        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        // Jenis konsultasi mapped to this visit's spesialisasi plus those for all spesialisasi (master Biaya Konsultasi)
        $jenisKonsultasi = Konsultasi::untukSpesialisasi($visitation->resolvedSpesialisasiId())->get();

        // Riwayat / obat are taken over from the patient's latest earlier asesmen of the same form. Visits without one
        // (lab, beli produk), cancelled visits and visits after this one do not count.
        $prefillModel = match ($spesialisasi) {
            'tht' => self::ASESMENT_THT_MODEL,
            'penyakit_dalam' => AsesmenDalam::class,
            default => null, // the other forms do not take it over
        };
        $lastAsesmenDalam = null;
        if ($prefillModel) {
            $prefillTable = (new $prefillModel)->getTable();
            $jam = $visitation->waktu_kunjungan ?: '23:59:59';
            $lastAsesmenDalam = $prefillModel::query()
                ->join('erm_visitations as v', 'v.id', '=', $prefillTable . '.visitation_id')
                ->where('v.pasien_id', $visitation->pasien_id)
                ->where('v.id', '!=', $visitationId)
                ->where('v.status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
                ->where(fn ($q) => $q->where('v.tanggal_visitation', '<', $visitation->tanggal_visitation)
                    ->orWhere(fn ($s) => $s->where('v.tanggal_visitation', $visitation->tanggal_visitation)
                        ->whereRaw("COALESCE(v.waktu_kunjungan, '00:00:00') <= ?", [$jam])))
                ->orderByDesc('v.tanggal_visitation')
                ->orderByDesc('v.waktu_kunjungan')
                ->orderByDesc($prefillTable . '.id')
                ->first([$prefillTable . '.riwayat_penyakit_dahulu', $prefillTable . '.obat_dikonsumsi']);
        }

        // Gigi: an odontogram continues per patient, so a new visit starts from the latest earlier one
        $odontogramSebelumnya = null;
        if ($spesialisasi === 'gigi' && empty($currentAsesmen?->odontogram)
            && \Illuminate\Support\Facades\Schema::hasColumn('erm_asesmen_gigi', 'odontogram')) {
            $previous = AsesmenGigi::query()
                ->join('erm_visitations as v', 'v.id', '=', 'erm_asesmen_gigi.visitation_id')
                ->where('v.pasien_id', $visitation->pasien_id)
                ->where('erm_asesmen_gigi.visitation_id', '!=', $visitationId)
                ->where('v.tanggal_visitation', '<=', $visitation->tanggal_visitation)
                ->whereNotNull('erm_asesmen_gigi.odontogram')
                ->orderByDesc('v.tanggal_visitation')
                ->orderByDesc('erm_asesmen_gigi.id')
                ->first(['erm_asesmen_gigi.odontogram', 'v.tanggal_visitation']);
            if ($previous && \App\Support\Odontogram::clean($previous->odontogram)) {
                $odontogramSebelumnya = [
                    'data' => \App\Support\Odontogram::clean($previous->odontogram),
                    'tanggal' => $previous->tanggal_visitation,
                ];
            }
        }

        // Prepare prefill values for penyakit_dalam fields
        $prefill_riwayat_penyakit_dahulu = $lastAsesmenDalam ? $lastAsesmenDalam->riwayat_penyakit_dahulu : '';
        $prefill_obat_dikonsumsi = $lastAsesmenDalam ? $lastAsesmenDalam->obat_dikonsumsi : '';

        return view('erm.asesmendokter.create', array_merge([
            'visitation' => $visitation,
            'dataperawat' => $dataperawat,
            'asesmenPenunjang' => $asesmenPenunjang,
            'currentAsesmen' => $currentAsesmen,
            'spesialisasi' => $spesialisasi,
            'jenisKonsultasi' => $jenisKonsultasi,
            'konsultasiTerpilih' => \App\Services\ERM\KonsultasiBillingService::terpilihUntuk($visitation),
            'radiologiTambahan' => \App\Services\ERM\KonsultasiBillingService::tambahanUntuk($visitation),
            'lokalisPath' => $lokalisPath,
            'lokalisBackground' => $lokalisBackground,
            'lokalisTemplate' => $lokalisDefaults[$spesialisasi] ?? 'img/lokalis/default.png',
            'odontogramSebelumnya' => $odontogramSebelumnya,
            'prefill_riwayat_penyakit_dahulu' => $prefill_riwayat_penyakit_dahulu,
            'prefill_obat_dikonsumsi' => $prefill_obat_dikonsumsi,
        ], $pasienData, $createKunjunganData));
    }

    public function store(Request $request)
    {
        // Get spesialisasi from visitation (safe from manipulation)
        $visitation = Visitation::with('dokter.spesialisasi')->findOrFail($request->visitation_id);
        $visitation->pastikanBolehDiisi(['Dokter', 'Admin'], 'asesmen dokter');
        $visitation->pastikanSudahHarinya('asesmen dokter');
        $spesialisasi = strtolower($visitation->resolvedSpesialisasi()->nama ?? '');

        // All parts in one transaction: a failure must not leave the asesmen half saved.
        // Validation errors go through as usual (422); anything else returns a readable message for the Swal.
        try {
            $notes = [];
            DB::transaction(function () use ($request, $spesialisasi, &$notes) {
                // Call spesialisasi-based save function
                if ($spesialisasi === 'penyakit dalam') {
                    $this->storeAsesmenDalam($request);
                } elseif ($spesialisasi === 'tht') {
                    $this->storeAsesmenTht($request);
                } elseif ($spesialisasi === 'umum') {
                    $this->storeAsesmenUmum($request);
                } elseif ($spesialisasi === 'estetika') {
                    $this->storeAsesmenEstetika($request);
                } elseif ($spesialisasi === 'anak') {
                    $this->storeAsesmenAnak($request);
                } elseif ($spesialisasi === 'saraf') {
                    $this->storeAsesmenSaraf($request);
                } elseif ($spesialisasi === 'gigi') {
                    $this->storeAsesmenGigi($request);
                }

                // Shared Penunjang logic
                $this->storeAsesmenPenunjang($request);

                $notes = $this->storeJenisKonsultasi($request);

                Visitation::where('id', $request->visitation_id)->update(['status_kunjungan' => 2]);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Simpan asesmen dokter gagal: ' . $e->getMessage(), ['visitation_id' => $request->visitation_id]);
            return response()->json(['status' => 'error', 'message' => SaveErrorMessage::from($e)], 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => trim('Asesmen Dokter berhasil disimpan. ' . e(implode(' ', $notes))),
            'eresep_url' => route('erm.eresep.create', $visitation->id),
            'ada_resep' => $visitation->resepDokter()->exists(),
        ]);
    }

    private function storeAsesmenDalam(Request $request)
    {
        $this->storeAsesmenDalamLike($request, AsesmenDalam::class);
    }

    private function storeAsesmenTht(Request $request)
    {
        $this->storeAsesmenDalamLike($request, self::ASESMENT_THT_MODEL);
    }

    private function storeAsesmenDalamLike(Request $request, string $modelClass)
    {
        if ($request->has('status_lokalis_image') && !empty($request->status_lokalis_image)) {
            $this->saveLokalisImage($request);
        }

        // Keep the saved drawing when no new one is sent
        $existingLokalis = $modelClass::where('visitation_id', $request->visitation_id)->value('status_lokalis');

        $modelClass::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'keluhan_utama' => $request->keluhan_utama,
                'riwayat_penyakit_sekarang' => $request->riwayat_penyakit_sekarang,
                'riwayat_penyakit_dahulu' => $request->riwayat_penyakit_dahulu,
                'obat_dikonsumsi' => $request->obat_dikonsumsi,
                'keadaan_umum' => $request->keadaan_umum,
                'e' => $request->e,
                'v' => $request->v,
                'm' => $request->m,
                'hsl' => $request->hsl,
                'td' => $request->td,
                'n' => $request->n,
                's' => $request->s,
                'r' => $request->r,
                'kepala' => $request->kepala,
                'leher' => $request->leher,
                'thorax' => $request->thorax,
                'abdomen' => $request->abdomen,
                'genitalia' => $request->genitalia,
                'ext_atas' => $request->ext_atas,
                'ext_bawah' => $request->ext_bawah,
                'status_lokalis' => $request->status_lokalis ?? $existingLokalis,
                'ket_status_lokalis' => $request->ket_status_lokalis,
            ]
        );
    }

    private function storeAsesmenUmum(Request $request)
    {
        if ($request->has('status_lokalis_image')) {
            $this->saveLokalisImage($request);
        }

        AsesmenUmum::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'keluhan_utama' => $request->keluhan_utama,
                'riwayat_penyakit_sekarang' => $request->riwayat_penyakit_sekarang,
                'riwayat_penyakit_dahulu' => $request->riwayat_penyakit_dahulu,
                'obat_dikonsumsi' => $request->obat_dikonsumsi,
                'keadaan_umum' => $request->keadaan_umum,
                'e' => $request->e,
                'v' => $request->v,
                'm' => $request->m,
                'hsl' => $request->hsl,
                'td' => $request->td,
                'n' => $request->n,
                's' => $request->s,
                'r' => $request->r,
                'kepala' => $request->kepala,
                'leher' => $request->leher,
                'thorax' => $request->thorax,
                'abdomen' => $request->abdomen,
                'genitalia' => $request->genitalia,
                'ext_atas' => $request->ext_atas,
                'ext_bawah' => $request->ext_bawah,
            ]
        );
    }

    private function storeAsesmenEstetika(Request $request)
    {
        // Check if a new image is provided
        if ($request->has('status_lokalis_image') && !empty($request->status_lokalis_image)) {
            $this->saveLokalisImage($request);
        }

        // Retain the existing image if no new image is provided
        $existingAsesmen = AsesmenEstetika::where('visitation_id', $request->visitation_id)->first();
        $statusLokalis = $existingAsesmen->status_lokalis ?? null;

        AsesmenEstetika::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'autoanamnesis' => $request->autoanamnesis,
                'alloanamnesis' => $request->alloanamnesis,
                'anamnesis1' => $request->anamnesis1,
                'anamnesis2' => $request->anamnesis2,
                'keluhan_utama' => $request->keluhan_utama,
                'riwayat_penyakit_sekarang' => $request->riwayat_penyakit_sekarang,
                'allo_dengan' => $request->allo_dengan,
                'hasil_allo' => $request->hasil_allo,
                'riwayat_penyakit_dahulu' => $request->riwayat_penyakit_dahulu,
                'obat_dikonsumsi' => $request->obat_dikonsumsi,
                'keadaan_umum' => $request->keadaan_umum,
                'td' => $request->td,
                'n' => $request->n,
                'r' => $request->r,
                's' => $request->s,
                'kebiasaan_makan' => $request->filled('kebiasaan_makan') ? json_encode($request->kebiasaan_makan) : null, // Convert array to JSON
                'kebiasaan_minum' => $request->filled('kebiasaan_minum') ? json_encode($request->kebiasaan_minum) : null, // Convert array to JSON
                'pola_tidur' => $request->pola_tidur,
                'kontrasepsi' => $request->kontrasepsi,
                'riwayat_perawatan' => $request->riwayat_perawatan,
                'jenis_kulit' => $request->jenis_kulit,
                'kelembaban' => $request->kelembaban,
                'kekenyalan' => $request->kekenyalan,
                'area_kerutan' => $request->filled('area_kerutan') ? json_encode($request->area_kerutan) : null, // Convert array to JSON
                'kelainan_kulit' => $request->filled('kelainan_kulit') ? json_encode($request->kelainan_kulit) : null, // Convert array to JSON
                'anjuran' => $request->anjuran,
                'status_lokalis' => $request->status_lokalis ?? $statusLokalis,
                'ket_status_lokalis' => $request->ket_status_lokalis,
            ]
        );
    }

    private function storeAsesmenAnak(Request $request)
    {
        AsesmenAnak::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'autoanamnesis' => $request->autoanamnesis,
                'alloanamnesis' => $request->alloanamnesis,
                'allo_dengan' => $request->allo_dengan,
                'anamnesis2' => $request->anamnesis2,
                'keluhan_utama' => $request->keluhan_utama,
                'riwayat_penyakit_sekarang' => $request->riwayat_penyakit_sekarang,
                'riwayat_penyakit_dahulu' => $request->riwayat_penyakit_dahulu,
                'hasil_allo' => $request->hasil_allo,
                'riwayat_penyakit_keluarga' => $request->riwayat_penyakit_keluarga,
                'riwayat_makanan' => $request->riwayat_makanan,
                'riwayat_tumbang' => $request->riwayat_tumbang,
                'riwayat_kehamilan' => $request->riwayat_kehamilan,
                'riwayat_persalinan' => $request->riwayat_persalinan,
                'imunisasi_dasar' => $request->imunisasi_dasar,
                'imunisasi_dasar_ket' => $request->imunisasi_dasar_ket,
                'imunisasi_lanjut' => $request->imunisasi_lanjut,
                'imunisasi_lanjut_ket' => $request->imunisasi_lanjut_ket,
                'keadaan_umum' => $request->keadaan_umum,
                'e' => $request->e,
                'v' => $request->v,
                'm' => $request->m,
                'hsl' => $request->hsl,
                'td' => $request->td,
                'n' => $request->n,
                's' => $request->s,
                'r' => $request->r,
                'tb' => $request->tb,
                'bb' => $request->bb,
                'lk' => $request->lk,
            ]
        );
    }

    private function storeAsesmenSaraf(Request $request)
    {
        // Check if a new image is provided
        if ($request->has('status_lokalis_image') && !empty($request->status_lokalis_image)) {
            $this->saveLokalisImage($request);
        }

        // Retain the existing image if no new image is provided
        $existingAsesmen = AsesmenSaraf::where('visitation_id', $request->visitation_id)->first();
        $statusLokalis = $existingAsesmen->status_lokalis ?? null;

        AsesmenSaraf::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'autoanamnesis' => $request->autoanamnesis,
                'alloanamnesis' => $request->alloanamnesis,
                'anamnesis1' => $request->anamnesis1,
                'anamnesis2' => $request->anamnesis2,
                'keluhan_utama' => $request->keluhan_utama,
                'riwayat_penyakit_sekarang' => $request->riwayat_penyakit_sekarang,
                'allo_dengan' => $request->allo_dengan,
                'hasil_allo' => $request->hasil_allo,
                'riwayat_penyakit_dahulu' => $request->riwayat_penyakit_dahulu,
                'obat_dikonsumsi' => $request->obat_dikonsumsi,
                'keadaan_umum' => $request->keadaan_umum,
                'td' => $request->td,
                'n' => $request->n,
                'r' => $request->r,
                's' => $request->s,
                'e' => $request->e,
                'v' => $request->v,
                'm' => $request->m,
                'hsl' => $request->hsl,
                'kepala' => $request->kepala,
                'leher' => $request->leher,
                'thorax' => $request->thorax,
                'abdomen' => $request->abdomen,
                'genitalia' => $request->genitalia,
                'ext_atas' => $request->ext_atas,
                'ext_bawah' => $request->ext_bawah,
                'vas' => $request->vas,
                'diameter_ket' => $request->diameter_ket,
                'diameter_1' => $request->diameter_1,
                'diameter_2' => $request->diameter_2,
                'isokor' => $request->isokor,
                'anisokor' => $request->anisokor,
                'reflek_cahaya' => $request->reflek_cahaya,
                'reflek_cahaya1' => $request->reflek_cahaya1,
                'reflek_cahaya2' => $request->reflek_cahaya2,
                'reflek_cornea' => $request->reflek_cornea,
                'reflek_cornea1' => $request->reflek_cornea1,
                'reflek_cornea2' => $request->reflek_cornea2,
                'nervus' => $request->nervus,
                'kaku_kuduk' => $request->kaku_kuduk,
                'sign' => $request->sign,
                'brudzinki' => $request->brudzinki,
                'kernig' => $request->kernig,
                'doll' => $request->doll,
                'phenomena' => $request->phenomena,
                'vertebra' => $request->vertebra,
                'extremitas' => $request->extremitas,
                'gerak1' => $request->gerak1,
                'gerak2' => $request->gerak2,
                'gerak3' => $request->gerak3,
                'gerak4' => $request->gerak4,
                'reflek_fisio1' => $request->reflek_fisio1,
                'reflek_fisio2' => $request->reflek_fisio2,
                'reflek_fisio3' => $request->reflek_fisio3,
                'reflek_fisio4' => $request->reflek_fisio4,
                'reflek_pato1' => $request->reflek_pato1,
                'reflek_pato2' => $request->reflek_pato2,
                'reflek_pato3' => $request->reflek_pato3,
                'reflek_pato4' => $request->reflek_pato4,
                'add_tambahan' => $request->add_tambahan,
                'clonus' => $request->clonus,
                'sensibilitas' => $request->sensibilitas,


            ]
        );
    }

    private function storeAsesmenGigi(Request $request)
    {
        // Check if a new image is provided
        if ($request->has('status_lokalis_image') && !empty($request->status_lokalis_image)) {
            $this->saveLokalisImage($request);
        }

        // Retain the existing image if no new image is provided
        $existingAsesmen = AsesmenGigi::where('visitation_id', $request->visitation_id)->first();

        // Only when the form has the odontogram, so a tab opened before this update does not wipe it
        // and skipped while the columns do not exist yet (code pulled before the migration ran)
        $odontogramFields = [];
        if (\Illuminate\Support\Facades\Schema::hasColumns('erm_asesmen_gigi', ['odontogram', 'intra_oral'])) {
            if ($request->has('odontogram')) {
                $odontogramFields['odontogram'] = \App\Support\Odontogram::clean($request->input('odontogram'));
            }
            if ($request->has('intra_oral')) {
                $odontogramFields['intra_oral'] = \App\Support\Odontogram::cleanIntraOral($request->input('intra_oral'));
            }
        } elseif ($request->has('odontogram')) {
            Log::warning('Odontogram tidak tersimpan: kolom belum ada, jalankan migration 2026_11_10_000001', ['visitation_id' => $request->visitation_id]);
        }

        // Rekam medis: every change of the odontogram is kept (who, when, what); same transaction as the save
        if (array_key_exists('odontogram', $odontogramFields) && \Illuminate\Support\Facades\Schema::hasTable('erm_odontogram_riwayat')) {
            $before = \App\Support\Odontogram::clean($existingAsesmen?->odontogram);
            $after = $odontogramFields['odontogram'];
            $changes = \App\Support\Odontogram::changes($before, $after);
            if ($changes) {
                \App\Models\ERM\OdontogramRiwayat::create([
                    'visitation_id' => $request->visitation_id,
                    'pasien_id' => (string) Visitation::where('id', $request->visitation_id)->value('pasien_id'),
                    'user_id' => auth()->id(),
                    'sebelum' => $before,
                    'sesudah' => $after,
                    'perubahan' => $changes,
                ]);
            }
        }

        AsesmenGigi::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'keluhan_utama' => $request->keluhan_utama,
                'autoanamnesis' => $request->autoanamnesis,
                'alloanamnesis' => $request->alloanamnesis,
                'anamnesis1' => $request->anamnesis1,
                'anamnesis2' => $request->anamnesis2,
                'keluhan_utama' => $request->keluhan_utama,
                'riwayat_penyakit_sekarang' => $request->riwayat_penyakit_sekarang,
                'allo_dengan' => $request->allo_dengan,
                'hasil_allo' => $request->hasil_allo,
                'riwayat_penyakit_dahulu' => $request->riwayat_penyakit_dahulu,
                'obat_dikonsumsi' => $request->obat_dikonsumsi,
                'keadaan_umum' => $request->keadaan_umum,
                'td' => $request->td,
                'n' => $request->n,
                'r' => $request->r,
                's' => $request->s,
                'e' => $request->e,
                'm' => $request->m,
                'v' => $request->v,
                'hsl' => $request->hsl,
                'kepala' => $request->kepala,
                'leher' => $request->leher,
                'thorax' => $request->thorax,
                'abdomen' => $request->abdomen,
                'genitalia' => $request->genitalia,
                'ext_atas' => $request->ext_atas,
                'ext_bawah' => $request->ext_bawah,
                'status_lokalis' => $request->status_lokalis ?? $existingAsesmen->status_lokalis ?? null,
                'ket_status_lokalis' => $request->ket_status_lokalis,
            ] + $odontogramFields
        );
    }



    private function storeAsesmenPenunjang(Request $request)
    {
        // Rawat inap / rujuk details belong to that choice only (the form hides them otherwise)
        $ranap = $request->rtl === 'Rawat Inap';
        $rujuk = $request->rtl === 'Rujuk';
        $edukasi = (array) $request->input('edukasi', []);
        // A name / reason typed without ticking its box still counts, so it is never dropped
        $keluarga = in_array('keluarga', $edukasi, true) || $request->filled('nama_keluarga') || $request->filled('hubungan_keluarga');
        $tidakDiedukasi = in_array('tidak_diberikan', $edukasi, true) || $request->filled('alasan_tidak_edukasi');

        // Column added 25/12/2026: skipped until that migration has run
        $namaKeluarga = \Illuminate\Support\Facades\Schema::hasColumn('erm_asesmen_penunjang', 'nama_keluarga')
            ? ['nama_keluarga' => $request->nama_keluarga]
            : [];

        AsesmenPenunjang::updateOrCreate(
            ['visitation_id' => $request->visitation_id],
            [
                'diagnosakerja_1' => $request->diagnosakerja_1,
                'diagnosakerja_2' => $request->diagnosakerja_2,
                'diagnosakerja_3' => $request->diagnosakerja_3,
                'diagnosakerja_4' => $request->diagnosakerja_4,
                'diagnosakerja_5' => $request->diagnosakerja_5,
                'diagnosakerja_6' => $request->diagnosakerja_6,
                'diagnosa_banding' => $request->diagnosa_banding,
                'masalah_medis' => $request->masalah_medis,
                'masalah_keperawatan' => $request->masalah_keperawatan,
                'sasaran' => $request->sasaran,
                'standing_order' => $request->standing_order,
                'rtl' => $request->rtl,
                'ruang' => $ranap ? $request->ruang : null,
                'dpip' => $ranap ? $request->dpip : null,
                'pengantar' => $ranap ? $request->pengantar : null,
                'rujuk_ke' => $rujuk && $request->filled('rujuk') ? json_encode(array_values((array) $request->rujuk)) : null,
                'homecare' => $rujuk ? $request->kontrol_homecare : null,
                'tanggal_homecare' => $rujuk ? $request->tanggal_kontrol : null,
                'edukasi_1' => in_array('pasien', $edukasi, true) ? '1' : null,
                'edukasi_2' => $keluarga ? '1' : null,
                'edukasi_3' => $tidakDiedukasi ? '1' : null,
                'hubungan_pasien' => $request->hubungan_keluarga,
                'alasan' => $request->alasan_tidak_edukasi,
            ] + $namaKeluarga
        );
    }

    private function saveLokalisImage(Request $request)
    {
        $base64Image = $request->status_lokalis_image;

        if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
            $data = substr($base64Image, strpos($base64Image, ',') + 1);
            $type = strtolower($type[1]);

            if (!in_array($type, ['jpg', 'jpeg', 'png'])) {
                throw new \Exception('Invalid image type');
            }

            $data = base64_decode($data);
            if ($data === false) {
                throw new \Exception('Base64 decode failed');
            }

            $filename = 'lokalis_' . $request->visitation_id . '_' . time() . '.' . $type;
            $storagePath = 'hasilasesmen/' . $filename;

            // Save to storage/app/public/hasilasesmen
            Storage::disk('public')->put($storagePath, $data);

            // Store the public path (accessible via /storage/hasilasesmen/filename)
            $request->merge([
                'status_lokalis' => "storage/{$storagePath}"
            ]);
        }
    }

    private function storeJenisKonsultasi(Request $request)
    {
        // Validasi
        $request->validate([
            'visitation_id' => 'required',
            'jenis_konsultasi' => 'required|exists:erm_konsultasi,id',
        ]);

        $visitationId = $request->visitation_id;
        $jenis_konsultasi = $request->jenis_konsultasi;

        // Ambil data jasa medis
        $jasa = Konsultasi::findOrFail($jenis_konsultasi);
        $spesialisasiId = optional(Visitation::find($visitationId))->resolvedSpesialisasiId();
        if (!$jasa->berlakuUntuk($spesialisasiId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'jenis_konsultasi' => 'Jenis konsultasi "' . $jasa->nama . '" bukan untuk spesialisasi kunjungan ini.',
            ]);
        }

        // Radiologi ticked as tambahan in the same popup (only the ones offered to this visit); not sent = unchanged
        $tambahan = null;
        if ($request->boolean('radiologi_tambahan_kirim')) {
            [$offered, $terpilih] = \App\Services\ERM\KonsultasiBillingService::tambahanUntuk(Visitation::findOrFail($visitationId));
            $offeredIds = array_map(fn ($o) => (int) $o['id'], $offered);
            // Ticked ones the popup offers, plus tambahan no longer offered (setting changed): those are not touched
            $tambahan = array_values(array_unique(array_merge(
                array_intersect(array_map('intval', (array) $request->input('radiologi_tambahan', [])), $offeredIds),
                array_diff(array_map('intval', $terpilih), $offeredIds)
            )));
        }

        return app(\App\Services\ERM\KonsultasiBillingService::class)->apply((string) $visitationId, $jasa, $tambahan);
    }
}
