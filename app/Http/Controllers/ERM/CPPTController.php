<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use App\Models\ERM\Konsultasi;
use App\Models\ERM\Visitation;
use Illuminate\Http\Request;
use App\Models\ERM\Cppt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CPPTController extends Controller
{
    private const ISI_WAJIB = ['s' => 'required|string', 'o' => 'required|string', 'a' => 'required|string', 'p' => 'required|string'];
    private const ISI_PESAN = [
        's.required' => 'Kolom S wajib diisi.',
        'o.required' => 'Kolom O / B wajib diisi.',
        'a.required' => 'Kolom A wajib diisi.',
        'p.required' => 'Kolom P / R wajib diisi.',
    ];

    // Update CPPT entry
    public function update(Request $request, $id)
    {
        $cppt = Cppt::findOrFail($id);
        // A CPPT is signed by its writer: only they (or Admin) may change it
        if ((int) $cppt->user_id !== (int) Auth::id() && !Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'CPPT hanya bisa diubah oleh penulisnya.'], 403);
        }

        $cppt->update($request->validate(self::ISI_WAJIB, self::ISI_PESAN));

        return response()->json(['message' => 'CPPT berhasil diupdate.', 'data' => $cppt]);
    }

    /** Mark the CPPT of the visit's patient (all visits) nobody has read yet as read by the current user; returns how many. */
    private function markAllReadFor(Visitation $visitation): int
    {
        $visitationIds = Visitation::where('pasien_id', $visitation->pasien_id)->pluck('id');

        // Already read ones keep their first reader and time
        return Cppt::whereIn('visitation_id', $visitationIds)
            ->where(fn ($q) => $q->whereNull('dibaca')->orWhere('dibaca', ''))
            ->update(['dibaca' => Auth::id(), 'waktu_baca' => now()]);
    }

    // Mark all CPPTs for a visitation/patient as read
    public function markAllAsRead($visitationId)
    {
        $count = $this->markAllReadFor(Visitation::findOrFail($visitationId));
        return response()->json([
            'message' => "Ditandai sudah dibaca: $count catatan.",
            'count' => $count
        ]);
    }
    public function create($visitationId)
    {
        $visitation = Visitation::with('dokter.spesialisasi')->findOrFail($visitationId);
        $visitation->catatMulaiDilayani(); // Alur Pelayanan: perawat filling a CPPT instead of the asesmen

        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        // Step 1: Get pasien_id
        $visitationIds = Visitation::where('pasien_id', $visitation->pasien_id)->pluck('id');

        // 2) Eager‑load the user AND their roles, plus reader
        $cpptList = Cppt::with(['user.roles', 'reader'])
            ->whereIn('visitation_id', $visitationIds)
            ->orderBy('created_at', 'desc')
            ->get();

        // 3) Format the date for JS
            $cpptList->each(function ($cppt) {
                $cppt->formatted_date = $cppt->created_at
                    ? $cppt->created_at->translatedFormat('d M Y H:i')
                    : '';
        });

        // Get konsultasi list for select
        $jenisKonsultasi = Konsultasi::untukSpesialisasi($visitation->resolvedSpesialisasiId())->get();

        return view('erm.cppt.create', array_merge([
            'visitation' => $visitation,
            'cpptList' => $cpptList,
            'jenisKonsultasi' => $jenisKonsultasi,
            'konsultasiTerpilih' => \App\Services\ERM\KonsultasiBillingService::terpilihUntuk($visitation),
            'bolehPilihKonsultasi' => $visitation->bolehPilihKonsultasi(Auth::user()),
            'radiologiTambahan' => \App\Services\ERM\KonsultasiBillingService::tambahanUntuk($visitation),
        ], $pasienData, $createKunjunganData));
    }

    public function store(Request $request)
    {
        $visitation = Visitation::findOrFail($request->visitation_id);
        $visitation->pastikanBolehDiisi(['Dokter', 'Perawat', 'Farmasi', 'Beautician', 'Lab', 'Admin'], 'CPPT');
        $isi = $request->validate(self::ISI_WAJIB + [
            'jenis_dokumen' => 'required|in:1,2',
            'instruksi' => 'nullable|string|max:191',
        ], self::ISI_PESAN);
        if (Auth::user()->hasRole('Dokter') && !Auth::user()->hasRole('Perawat')) {
            $visitation->pastikanSudahHarinya('CPPT');
        }
        // Checked before this CPPT is written: a dokter's CPPT is itself a rekam medis
        $bolehPilihKonsultasi = $visitation->bolehPilihKonsultasi(Auth::user());

        // One transaction: a refused jenis konsultasi (other spesialisasi) must not leave the CPPT saved half way
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $visitation, $isi, $bolehPilihKonsultasi) {
            // Update status_dokumen & progress berdasarkan role
            if (Auth::check()) {
                $user = Auth::user();

                if ($user->hasRole('Perawat')) {
                    // Only forward: a perawat CPPT after the dokter finished keeps the visit done
                    $visitation->status_kunjungan = Visitation::advanceStatus($visitation->status_kunjungan, 1);
                    // The dokter's button follows the first dokumen: an asesmen already made stays "Asesmen"
                    $visitation->status_dokumen = $visitation->status_dokumen ?: 'cppt';
                } elseif ($user->hasRole('Dokter')) {
                    $visitation->status_kunjungan = 2;
                    $visitation->status_dokumen = 'cppt';
                }

                $visitation->save();
            }

            // Every save is a new entry (a correction goes through Edit in the riwayat)
            $cppt = Cppt::create($isi + [
                'visitation_id' => $visitation->id,
                'user_id' => Auth::id(),
                'jenis_kunjungan' => $request->jenis_kunjungan,
                'icd_10' => $request->icd_10,
                'handover' => $request->handover,
                'perawat_handover' => $request->perawat_handover,
            ]);

            // Store konsultasi billing if selected. Not allowed (old tab, or the dokter decided meanwhile): the bill stays
            $notes = $request->filled('jenis_konsultasi') && $bolehPilihKonsultasi ? $this->storeJenisKonsultasi($request) : [];
            if ($request->filled('jenis_konsultasi') && !$bolehPilihKonsultasi) {
                $notes[] = 'Biaya konsultasi di tagihan tidak berubah karena ditentukan dokter.';
            }

            // "Lanjut simpan" in the biaya konsultasi popup also marks every CPPT of the patient read
            $markedRead = $request->boolean('mark_all_read') ? $this->markAllReadFor($visitation) : 0;

            return response()->json([
                'message' => trim('CPPT berhasil disimpan. ' . implode(' ', $notes)),
                'notes' => $notes,
                'data'    => $cppt,
                'marked_read' => $markedRead,
            ]);
        });
    }

    // Copy-paste from AsesmenController, but simplified
    private function storeJenisKonsultasi(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required',
            'jenis_konsultasi' => 'required|exists:erm_konsultasi,id',
        ]);

        $visitationId = $request->visitation_id;
        $jenis_konsultasi = $request->jenis_konsultasi;

        $jasa = \App\Models\ERM\Konsultasi::findOrFail($jenis_konsultasi);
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


    public function historyJson($visitationId)
    {
        $visitation = Visitation::findOrFail($visitationId);
        $pasienId = $visitation->pasien_id;

        // get all visitation ids for the same patient
        $visitationIds = Visitation::where('pasien_id', $pasienId)->pluck('id');

        $cpptList = Cppt::with(['user.roles', 'reader'])
            ->whereIn('visitation_id', $visitationIds)
            ->orderBy('created_at', 'desc')
            ->get();

        $cpptList->each(function ($cppt) {
            $cppt->formatted_date = \Carbon\Carbon::parse($cppt->created_at)->translatedFormat('d M Y H:i');
        });

        return response()->json($cpptList);
    }

    public function markAsRead($id)
    {
        $cppt = Cppt::findOrFail($id);
        
        $cppt->update([
            'dibaca' => Auth::id(),
            'waktu_baca' => now()
        ]);

        return response()->json([
            'message' => 'CPPT berhasil ditandai sudah dibaca.',
            'reader_name' => Auth::user()->name,
            'waktu_baca' => now()->translatedFormat('d M Y H:i')
        ]);
    }
}
