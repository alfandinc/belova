<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use App\Models\ERM\AsesmenPerawat;
use Illuminate\Http\Request;
use App\Models\ERM\Visitation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\SaveErrorMessage;
use App\Support\TandaVital;

class AsesmenPerawatController extends Controller
{
    public function create($visitationId)
    {
        $visitation = Visitation::findOrFail($visitationId);
        $visitation->catatMulaiDilayani(); // Alur Pelayanan: first open by a perawat on the visit day
        $dataperawat = AsesmenPerawat::where('visitation_id', $visitationId)->first();
        $asesmenAsal = $dataperawat ? null : $this->asesmenKunjunganAsal($visitation);

        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        return view('erm.asesmenperawat.create', array_merge([
            'visitation' => $visitation,
            'dataperawat' => $dataperawat ?? $asesmenAsal,
            'asesmenAsal' => $asesmenAsal,
            'dokterDilewati' => $visitation->dokterDilewati(),
            'tandaVitalNormal' => TandaVital::normalUntukUsia(
                $visitation->pasien?->tanggal_lahir ? Carbon::parse($visitation->pasien->tanggal_lahir)->age : null
            ),
        ], $pasienData, $createKunjunganData));
    }

    /**
     * Asesmen perawat to start from on a rujukan of the same day: the one of the visit the patient was referred from
     * (that dokter's visit first). The perawat checks it and saves it as the asesmen of this visit.
     */
    private function asesmenKunjunganAsal(Visitation $visitation): ?AsesmenPerawat
    {
        $rujuk = \App\Models\ERM\Rujuk::where('visitation_id', $visitation->id)->first();
        if (!$rujuk) {
            return null;
        }

        return AsesmenPerawat::with('visitation.dokter.user')
            ->join('erm_visitations as v', 'v.id', '=', 'erm_asesmen_perawats.visitation_id')
            ->where('v.pasien_id', $visitation->pasien_id)
            ->where('v.id', '!=', $visitation->id)
            ->whereDate('v.tanggal_visitation', Carbon::parse($visitation->tanggal_visitation)->toDateString())
            ->where('v.status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
            ->orderByRaw('v.dokter_id = ? DESC', [(int) $rujuk->dokter_pengirim_id])
            ->orderByDesc('erm_asesmen_perawats.updated_at')
            ->first(['erm_asesmen_perawats.*']);
    }

    public function store(Request $request)
    {
        // Ambil visitation & pasien untuk cek umur
        $visitation = Visitation::findOrFail($request->visitation_id);
        $visitation->pastikanBolehDiisi(['Perawat', 'Dokter', 'Beautician', 'Admin'], 'asesmen perawat');
        $pasien = $visitation->pasien;

        // "36,5" is a normal way to write a suhu
        if (is_string($request->suhu)) {
            $request->merge(['suhu' => str_replace(',', '.', trim($request->suhu))]);
        }

        // Hitung umur pasien (tahun). Jika tanggal_lahir tidak tersedia, anggap dewasa false (umur 0)
        $age = 0;
        if ($pasien && $pasien->tanggal_lahir) {
            try {
                $age = Carbon::parse($pasien->tanggal_lahir)->age;
            } catch (\Exception $e) {
                $age = 0;
            }
        }

        // Validasi input wajib umum
        $rules = [
            'keluhan_utama' => 'required',
            'alasan_kunjungan' => 'required',
            'kesadaran' => 'required',
        ];

        // Tanda vital wajib untuk pasien > 17 tahun. Hanya nilai yang tidak mungkin yang ditolak (TandaVital::BATAS)
        $request->validate(array_merge($rules, TandaVital::rules($age > 17)), TandaVital::messages());

    $user = Auth::id();

        // Tangani masalah keperawatan
        $masalah = $request->input('masalah_keperawatan', []); // checkbox array

        // Teks tanpa centang tetap dihitung sebagai "Lain-lain"
        if ($request->filled('lain_lain_text') && !in_array('Lain-lain', $masalah)) {
            $masalah[] = 'Lain-lain';
        }

        // Jika "Lain-lain" dipilih, dan ada teksnya, ubah dari "Lain-lain" jadi "Lain-lain: teks"
        if (in_array('Lain-lain', $masalah) && $request->lain_lain_text) {
            $masalah = array_map(function ($item) use ($request) {
                return $item === 'Lain-lain' ? 'Lain-lain: ' . $request->lain_lain_text : $item;
            }, $masalah);
        }

        // gunakan $visitation yang sudah diambil di atas
        // Progress only moves forward: editing the asesmen after the dokter finished (status 2 / CPPT)
        // must not send the visit back (it would drop out of Billing).
        $visitation->status_kunjungan = Visitation::advanceStatus($visitation->status_kunjungan, 1);
        // A CPPT written first (wrong form) does not lock the dokter to CPPT, as long as the dokter wrote nothing yet
        if (empty($visitation->status_dokumen) || !$visitation->rekamMedisDokterAda()) {
            $visitation->status_dokumen = 'asesmen';
        }

        // "Tindakan saja" (Konsultasi, Slimming, Vaksin): the perawat skips the dokter's asesmen, so the visit is done
        // here and reaches Billing. The dokter can still fill the asesmen of a skipped visit.
        $statusAwal = (int) $visitation->getOriginal('status_kunjungan');
        $sudahDilewati = $visitation->dokterDilewati();
        $lewatiDokter = Visitation::bolehTanpaDokter($visitation->jenis_kunjungan)
            && $request->boolean('lewati_asesmen_dokter')
            && ($statusAwal !== 2 || $sudahDilewati);
        $catatan = '';
        if ($lewatiDokter) {
            $visitation->status_kunjungan = Visitation::advanceStatus($visitation->status_kunjungan, 2);
            // Pressed Masuk before: the patient did not see the dokter after all (this also marks the visit as skipped)
            if (Visitation::tracksMasukRuangan()) {
                $visitation->masuk_ruangan_at = null;
            }
        } elseif ($sudahDilewati) {
            // Ticked by mistake: saved again without it, the patient waits for the dokter again
            if ($visitation->riwayatTindakan()->exists() || $visitation->resepFarmasi()->exists() || \App\Models\Finance\Invoice::isLockedForVisitation($visitation->id)) {
                $catatan = ' Kunjungan tetap selesai tanpa dokter karena sudah ada tindakan, obat atau pembayaran.';
            } else {
                $visitation->status_kunjungan = 1;
                $catatan = ' Pasien kembali menunggu dokter.';
            }
        }
        // Column added 25/12/2026: skipped until that migration has run
        $hubunganKeluarga = \Illuminate\Support\Facades\Schema::hasColumn('erm_asesmen_perawats', 'hubungan_keluarga')
            ? ['hubungan_keluarga' => $request->hubungan_keluarga]
            : [];

        // Visit status + asesmen together; a failure returns a readable message for the Swal
        try {
            $asesmenperawat = DB::transaction(function () use ($request, $visitation, $user, $masalah, $hubunganKeluarga) {
                $visitation->save(); // Save the updated visitation

                return AsesmenPerawat::updateOrCreate(
                    ['visitation_id' => $request->visitation_id],
                    [
                        'user_id' => $user,
                        'keluhan_utama' => $request->keluhan_utama,
                        'alasan_kunjungan' => $request->alasan_kunjungan,
                        'kesadaran' => $request->kesadaran,
                        'td' => $request->td,
                        'nadi' => $request->nadi,
                        'rr' => $request->rr,
                        'suhu' => $request->suhu,
                        'riwayat_psikososial' => $request->riwayat_psikososial,
                        'tb' => $request->tb,
                        'bb' => $request->bb,
                        'lla' => $request->lla,
                        'diet' => $request->diet,
                        'porsi' => $request->porsi,
                        'imt' => $request->imt,
                        'presentase' => $request->presentase,
                        'efek' => $request->efek,
                        'nyeri' => $request->nyeri,
                        'p' => $request->p,
                        'q' => $request->q,
                        'r' => $request->r,
                        't' => $request->t,
                        'onset' => $request->onset,
                        'skor' => $request->skor,
                        'kategori' => $request->kategori,
                        'kategori_risja' => $request->kategori_risja,
                        'status_fungsional' => $request->status_fungsional,
        
                        'masalah_keperawatan' => $masalah,
                    ] + $hubunganKeluarga
                );
            });
        } catch (\Throwable $e) {
            Log::error('Simpan asesmen perawat gagal: ' . $e->getMessage(), ['visitation_id' => $request->visitation_id]);
            return response()->json(['status' => 'error', 'message' => SaveErrorMessage::from($e)], 500);
        }

        $message = ($asesmenperawat->wasRecentlyCreated)
            ? 'Asesmen Perawat berhasil dibuat.'
            : 'Asesmen Perawat berhasil diperbarui.';

        return response()->json([
            'status' => 'success',
            'message' => $message . $catatan,
            'tindakan_url' => $lewatiDokter ? route('erm.tindakan.create', $visitation->id) : null,
        ]);
    }
}
