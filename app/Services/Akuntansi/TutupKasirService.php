<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\KasBank;
use App\Models\Akuntansi\Riwayat;
use App\Models\Akuntansi\TutupKasir;
use App\Models\Akuntansi\Unit;
use App\Models\User;
use App\Services\Akuntansi\Otomatis\Pemicu;
use App\Support\Dashboard\Revenue;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Daily count of the tills: what is in the drawer against what the books say. */
class TutupKasirService
{
    public const PECAHAN = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500, 200, 100];

    /** Clinic picked at login => part of the clinic's name */
    private const PILIHAN = ['premiere' => 'premiere', 'skin' => 'skin', 'dental' => 'dental'];

    public function __construct(private JurnalService $jurnal, private KasService $kas, private PemetaanService $pemetaan)
    {
    }

    /** Tills: the kas accounts that clinics take cash in, optionally only of one clinic. @return Collection<int, KasBank> with unit_id set */
    public function laci(?int $klinikId = null): Collection
    {
        $hasil = collect();
        $unit = Unit::whereNotNull('klinik_id')->where('is_active', true)->when($klinikId, fn ($q) => $q->where('klinik_id', $klinikId))->orderBy('id')->get();
        foreach ($unit as $u) {
            $kas = $this->pemetaan->cari('metode_bayar', 'cash', $u->badan_usaha_id, $u->id)?->kasBank;
            if (!$kas || $kas->jenis !== 'kas' || !$kas->is_active) {
                continue;
            }
            if ($ada = $hasil->get($kas->id)) { // one drawer for several clinics
                $ada->unit_id = null;
                $ada->klinik = array_merge($ada->klinik, [$u->klinik_id]);
            } else {
                $kas->unit_id = $u->badan_usaha_id === $kas->badan_usaha_id ? $u->id : null;
                $kas->klinik = [$u->klinik_id];
                $hasil->put($kas->id, $kas);
            }
        }

        return $hasil;
    }

    /** Clinic of the current login. */
    public function klinikLogin(): ?int
    {
        $nama = self::PILIHAN[session('clinic_choice')] ?? null;

        return $nama ? DB::table('erm_klinik')->where('nama', 'like', "%{$nama}%")->value('id') : null;
    }

    /** The business day it is now for a till: after midnight it is still yesterday until the clinic's cut off. */
    public function hariIni(KasBank $kas): string
    {
        $batas = DB::table('erm_klinik')->whereIn('id', $kas->klinik ?? [])->max('report_cutoff_time') ?: '00:00:00';
        [$jam, $menit] = array_map('intval', explode(':', $batas));

        return now()->subHours($jam)->subMinutes($menit)->toDateString();
    }

    /** @param array<int|string, mixed> $pecahan denomination => count */
    public function hitung(KasBank $kas, string $tanggal, array $pecahan, ?string $catatan, User $user): TutupKasir
    {
        $isi = [];
        $fisik = 0;
        foreach (self::PECAHAN as $nominal) {
            $n = $pecahan[$nominal] ?? 0;
            Tolak::jika($n !== null && $n !== '' && (!ctype_digit((string) $n) || (int) $n > 100000), 'Jumlah lembar ' . number_format($nominal, 0, ',', '.') . ' tidak valid.', 'pecahan');
            if ((int) $n > 0) {
                $isi[$nominal] = (int) $n;
                $fisik += $nominal * (int) $n * 100;
            }
        }
        Tolak::jika($tanggal > $this->hariIni($kas), 'Tanggalnya belum tiba.', 'tanggal');
        Tolak::jika($tanggal < $kas->badanUsaha->tanggal_mulai->toDateString(), 'Pembukuan belum dimulai pada tanggal itu.', 'tanggal');
        $this->susulkan($kas, $tanggal);

        return DB::transaction(function () use ($kas, $tanggal, $isi, $fisik, $catatan, $user) {
            KasBank::whereKey($kas->id)->lockForUpdate()->first();
            $tutup = TutupKasir::where(['kas_bank_id' => $kas->id])->whereDate('tanggal', $tanggal)->lockForUpdate()->first() ?? new TutupKasir(['kas_bank_id' => $kas->id, 'tanggal' => $tanggal]);
            Tolak::jika($tutup->status === TutupKasir::DISETUJUI, 'Hitungan hari ini sudah disetujui, jadi tidak bisa diulang.');
            $buku = $this->saldoBuku($kas, $tanggal);
            $catatan = trim((string) $catatan) ?: ($fisik === $buku ? null : $tutup->catatan); // counting again keeps the explanation
            $lama = $tutup->exists ? ['uang_fisik' => $tutup->uang_fisik, 'saldo_buku' => $tutup->saldo_buku] : null;
            $tutup->fill([
                'pecahan' => $isi, 'uang_fisik' => Uang::desimal($fisik), 'saldo_buku' => Uang::desimal($buku), 'catatan' => $catatan,
                'status' => $fisik === $buku ? TutupKasir::COCOK : TutupKasir::MENUNGGU, 'dihitung_oleh' => $user->id, 'dihitung_at' => now(),
            ])->save();
            Riwayat::catat($tutup, 'dihitung', $user, $kas->nama, $lama, ['uang_fisik' => $tutup->uang_fisik, 'saldo_buku' => $tutup->saldo_buku]);

            return $tutup;
        }, 3);
    }

    /** Why the count differs, written once the difference is known. */
    public function jelaskan(TutupKasir $tutup, string $catatan, User $user): void
    {
        Tolak::jika($tutup->status !== TutupKasir::MENUNGGU, 'Hitungan ini tidak sedang menunggu.');
        Tolak::jika(trim($catatan) === '', 'Penjelasan wajib diisi.', 'catatan');
        $tutup->update(['catatan' => trim($catatan)]);
        Riwayat::catat($tutup, 'dijelaskan', $user, trim($catatan));
    }

    /** Approve the difference as it stands now: transactions corrected after the count may have closed the gap. */
    public function setujui(TutupKasir $tutup, User $user): TutupKasir
    {
        return DB::transaction(function () use ($tutup, $user) {
            $tutup = TutupKasir::with('kasBank.badanUsaha')->lockForUpdate()->findOrFail($tutup->id);
            Tolak::jika($tutup->status !== TutupKasir::MENUNGGU, 'Hitungan ini tidak sedang menunggu.');
            $kas = $this->laci()->get($tutup->kas_bank_id) ?? $tutup->kasBank;
            $buku = $this->saldoBuku($kas, $tutup->tanggal->toDateString());
            $selisih = Uang::sen($tutup->uang_fisik) - $buku;
            $tutup->saldo_buku = Uang::desimal($buku);
            if ($selisih === 0) {
                $tutup->fill(['status' => TutupKasir::COCOK])->save();

                return $tutup;
            }
            Tolak::jika(!$tutup->catatan, 'Penjelasan selisihnya belum diisi.', 'catatan');
            $akun = $this->pemetaan->cari('selisih_kas', '', $kas->badan_usaha_id, (int) $kas->unit_id);
            Tolak::jika(!$akun, 'Pilih dulu akun "Selisih hitung kas" di Pengaturan > Pemetaan Akun.');
            $unit = $kas->unit_id ?: Unit::where(['badan_usaha_id' => $kas->badan_usaha_id, 'jenis' => 'umum'])->value('id');
            $jumlah = Uang::desimal(abs($selisih));
            $jurnal = $this->jurnal->simpan([
                'badan_usaha_id' => $kas->badan_usaha_id, 'tanggal' => $tutup->tanggal->toDateString(), 'jenis' => 'penyesuaian',
                'keterangan' => mb_substr("Selisih kas {$kas->nama} " . $tutup->tanggal->format('d/m/Y') . ": {$tutup->catatan}", 0, 500),
                'baris' => $selisih < 0
                    ? [['akun_id' => $akun->id, 'unit_id' => $unit, 'debit' => $jumlah], ['akun_id' => $kas->akun_id, 'kredit' => $jumlah]]
                    : [['akun_id' => $kas->akun_id, 'debit' => $jumlah], ['akun_id' => $akun->id, 'unit_id' => $unit, 'kredit' => $jumlah]],
            ], $user);
            $this->jurnal->setujui($this->jurnal->ajukan($jurnal, $user), $user);
            $tutup->fill(['status' => TutupKasir::DISETUJUI, 'disetujui_oleh' => $user->id, 'disetujui_at' => now(), 'jurnal_id' => $jurnal->id])->save();
            Riwayat::catat($tutup, 'disetujui', $user, $kas->nama);

            return $tutup;
        }, 3);
    }

    /** Balance of the till at the end of a day, in cents. */
    public function saldoBuku(KasBank $kas, string $tanggal): int
    {
        return (int) ($this->kas->saldo($tanggal)[$kas->akun_id] ?? 0);
    }

    /** Days with cash taken that nobody counted yet, up to yesterday. @return string[] */
    public function belumDihitung(KasBank $kas): array
    {
        return DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->where('b.akun_id', $kas->akun_id)
            ->whereNotNull('j.sumber_aktif')->where('j.tanggal', '<', $this->hariIni($kas))
            ->whereNotExists(fn ($q) => $q->from('akuntansi_tutup_kasir as t')->whereColumn('t.tanggal', 'j.tanggal')->where('t.kas_bank_id', $kas->id))
            ->distinct()->orderBy('j.tanggal')->pluck('j.tanggal')->all();
    }

    /** Kas keluar still waiting for approval: the money may already be out of the drawer. */
    public function kasMenunggu(KasBank $kas, string $tanggal): int
    {
        return (int) DB::table('akuntansi_jurnal_baris as b')->join('akuntansi_jurnal as j', 'j.id', '=', 'b.jurnal_id')->where('b.akun_id', $kas->akun_id)
            ->where('j.status', Jurnal::MENUNGGU)->where('j.tanggal', '<=', $tanggal)->selectRaw('CAST(ROUND(COALESCE(SUM(b.debit - b.kredit), 0) * 100) AS SIGNED) as sen')->value('sen');
    }

    /** Cash of the day whose journal was missed gets one now, so the comparison is fair. */
    private function susulkan(KasBank $kas, string $tanggal): void
    {
        DB::table('finance_transactions as ft')->join('erm_visitations as v', 'v.id', '=', 'ft.visitation_id')->whereIn('v.klinik_id', $kas->klinik ?? [])
            ->where('ft.metode_bayar', 'cash')->whereNotNull('ft.invoice_id')->whereBetween('ft.tanggal', [$tanggal . ' 00:00:00', Carbon::parse($tanggal)->addDays(2)->toDateTimeString()])
            ->whereRaw(Revenue::cutoffDateSql('ft.tanggal', 'ft.visitation_id') . ' = ?', [$tanggal])
            ->whereNotExists(fn ($q) => $q->from('akuntansi_jurnal as j')->where('j.sumber_type', 'invoice')->whereColumn('j.sumber_id', 'ft.invoice_id')->whereNotNull('j.sumber_aktif'))
            ->distinct()->pluck('ft.invoice_id')->each(fn ($id) => Pemicu::invoice($id));
    }
}
