<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Periode;
use App\Models\Akuntansi\Proses;
use App\Models\Akuntansi\Riwayat;
use App\Models\Akuntansi\TutupKasir;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Months of the books. The row of a month is also the lock for writing journals in it: everything that posts
 * takes it first (then the journal), so numbers are unique and a month cannot close halfway a posting.
 */
class PeriodeService
{
    /** The open month a date falls in, locked until the end of the transaction. */
    public function terbuka(BadanUsaha $bu, Carbon $tanggal): Periode
    {
        Tolak::jika(!$bu->is_active, "{$bu->nama} tidak aktif.", 'badan_usaha_id');
        Tolak::jika($tanggal->lt($bu->tanggal_mulai), "Pembukuan {$bu->nama} dimulai " . $bu->tanggal_mulai->format('d/m/Y') . ', jadi tidak bisa ada jurnal sebelum tanggal itu.', 'tanggal');
        Tolak::jika($tanggal->year > now()->year + 1, 'Tanggal jurnal terlalu jauh ke depan.', 'tanggal');

        $this->siapkanTahun($bu, $tanggal->year);
        $periode = Periode::where(['badan_usaha_id' => $bu->id, 'tahun' => $tanggal->year, 'bulan' => $tanggal->month])->lockForUpdate()->first();
        Tolak::jika($periode->isTutup(), "Bulan {$periode->label()} sudah ditutup.", 'tanggal');

        return $periode;
    }

    /** The twelve months of a year; months before the start of the books do not exist. */
    public function tahun(BadanUsaha $bu, int $tahun): Collection
    {
        if ($tahun >= $bu->tanggal_mulai->year && $tahun <= now()->year + 1) {
            $this->siapkanTahun($bu, $tahun);
        }

        return $bu->periode()->with('penutup:id,name')->where('tahun', $tahun)->orderBy('bulan')->get();
    }

    public function tutup(Periode $periode, User $user): Periode
    {
        return DB::transaction(function () use ($periode, $user) {
            $periode = Periode::lockForUpdate()->findOrFail($periode->id);
            Tolak::jika($periode->isTutup(), "Bulan {$periode->label()} sudah ditutup.");
            Tolak::jika($periode->awal()->endOfMonth()->isFuture(), "Bulan {$periode->label()} belum selesai, jadi belum bisa ditutup.");

            $sebelumnya = $this->urut($periode)->whereNull('ditutup_at')->whereRaw('tahun * 100 + bulan < ?', [$periode->tahun * 100 + $periode->bulan])->first();
            Tolak::jika((bool) $sebelumnya, "Tutup dulu bulan {$sebelumnya?->label()}.");

            $sisa = $periode->jurnal()->where('status', '!=', Jurnal::DISETUJUI)->lockForUpdate()->orderBy('tanggal')->get();
            Tolak::jika($sisa->isNotEmpty(), $sisa->count() . " jurnal di {$periode->label()} belum selesai: "
                . $sisa->take(5)->map(fn ($j) => $j->tanggal->format('d/m') . ' ' . $j->keterangan . ' (' . Jurnal::STATUS[$j->status] . ')')->implode('; ')
                . ($sisa->count() > 5 ? '; dan lainnya' : '') . '. Setujui atau hapus dulu.');
            $this->transaksiSelesai($periode);

            $periode->update(['ditutup_at' => now(), 'ditutup_oleh' => $user->id]);
            Riwayat::catat($periode, 'ditutup', $user, $periode->label());

            return $periode;
        }, 3);
    }

    public function buka(Periode $periode, User $user, string $alasan): Periode
    {
        return DB::transaction(function () use ($periode, $user, $alasan) {
            $periode = Periode::lockForUpdate()->findOrFail($periode->id);
            Tolak::jika(!$periode->isTutup(), "Bulan {$periode->label()} masih terbuka.");
            Tolak::jika(trim($alasan) === '', 'Alasan membuka kembali wajib diisi.', 'alasan');

            $sesudahnya = $this->urut($periode)->whereNotNull('ditutup_at')->whereRaw('tahun * 100 + bulan > ?', [$periode->tahun * 100 + $periode->bulan])->get()->last();
            Tolak::jika((bool) $sesudahnya, "Buka dulu bulan {$sesudahnya?->label()}.");

            $periode->update(['ditutup_at' => null, 'ditutup_oleh' => null]);
            Riwayat::catat($periode, 'dibuka', $user, $periode->label() . ': ' . trim($alasan));

            return $periode;
        }, 3);
    }

    /** The transactions of the month are in the books: nothing held back, tills settled, and a full run after its last day. */
    private function transaksiSelesai(Periode $periode): void
    {
        if (!Cek::siap()) {
            return;
        }
        $akhir = $periode->awal()->endOfMonth();
        $tahan = Cek::terbuka()->where('menahan', true)->where(fn ($q) => $q->whereNull('badan_usaha_id')->orWhere('badan_usaha_id', $periode->badan_usaha_id))
            ->where(fn ($q) => $q->whereNull('tanggal')->orWhere('tanggal', '<=', $akhir->toDateString()))->count();
        Tolak::jika($tahan > 0, "Masih ada {$tahan} transaksi yang belum bisa dijurnal. Selesaikan dulu di Perlu Dicek.");

        $kas = TutupKasir::with('kasBank:id,nama')->where('status', TutupKasir::MENUNGGU)->whereBetween('tanggal', [$periode->awal()->toDateString(), $akhir->toDateString()])
            ->whereHas('kasBank', fn ($q) => $q->where('badan_usaha_id', $periode->badan_usaha_id))->orderBy('tanggal')->first();
        Tolak::jika((bool) $kas, "Selisih kas {$kas?->kasBank->nama} tanggal {$kas?->tanggal->format('d/m/Y')} belum disetujui (Tutup Kasir).");

        $klinik = $periode->badanUsaha->unit()->whereNotNull('klinik_id')->exists();
        Tolak::jika($klinik && !Proses::whereNotNull('selesai')->where('mulai', '>', $akhir)->exists(), "Transaksi {$periode->label()} belum diperiksa lengkap. Tekan Proses sekarang di Kas & Bank, lalu tutup lagi.");
    }

    private function urut(Periode $periode)
    {
        return Periode::where('badan_usaha_id', $periode->badan_usaha_id)->orderBy('tahun')->orderBy('bulan')->lockForUpdate();
    }

    /** Fill every year up to the asked one, so "close in order" never skips a month that has no row yet. */
    private function siapkanTahun(BadanUsaha $bu, int $sampai): void
    {
        $mulai = $bu->tanggal_mulai;
        $harus = ($sampai - $mulai->year + 1) * 12 - ($mulai->month - 1);
        if ($bu->periode()->where('tahun', '<=', $sampai)->count() >= $harus) {
            return;
        }
        $rows = [];
        for ($tahun = $mulai->year; $tahun <= $sampai; $tahun++) {
            for ($bulan = $tahun === $mulai->year ? $mulai->month : 1; $bulan <= 12; $bulan++) {
                $rows[] = ['badan_usaha_id' => $bu->id, 'tahun' => $tahun, 'bulan' => $bulan, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        DB::table('akuntansi_periode')->insertOrIgnore($rows);
    }
}
