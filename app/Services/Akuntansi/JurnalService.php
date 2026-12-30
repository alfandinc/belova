<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\JurnalBaris;
use App\Models\Akuntansi\Riwayat;
use App\Models\Akuntansi\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of journals: Draf -> Menunggu -> Disetujui / Ditolak. An approved journal never changes;
 * it is corrected with balik(). Journals of transactions come in through otomatis() / balikOtomatis(), without a person.
 * Roles are checked by the routes.
 */
class JurnalService
{
    public function __construct(private PeriodeService $periode)
    {
    }

    /**
     * Create or change a draft. It may still be out of balance; ajukan() asks for a complete one.
     *
     * @param array{badan_usaha_id: int, tanggal: string, jenis: string, keterangan: string, referensi?: ?string,
     *     baris: array<int, array{akun_id: mixed, unit_id?: mixed, debit?: mixed, kredit?: mixed, keterangan?: ?string}>} $data
     */
    public function simpan(array $data, User $user, ?Jurnal $jurnal = null): Jurnal
    {
        return DB::transaction(function () use ($data, $user, $jurnal) {
            $bu = BadanUsaha::findOrFail($data['badan_usaha_id']);
            $tanggal = Carbon::parse($data['tanggal'])->startOfDay();
            $this->periode->terbuka($bu, $tanggal);

            $baru = $jurnal === null;
            if ($baru) {
                $jurnal = new Jurnal(['dibuat_oleh' => $user->id]);
            } else {
                $jurnal = $this->kunci($jurnal);
                Tolak::jika(!$jurnal->bisaDiubah(), "Jurnal {$jurnal->sebutan()} tidak bisa diubah.");
            }

            $baris = $this->bacaBaris($data['baris']);
            $jurnal->fill([
                'badan_usaha_id' => $bu->id, 'tanggal' => $tanggal, 'jenis' => $data['jenis'], 'status' => Jurnal::DRAF,
                'keterangan' => trim($data['keterangan']), 'referensi' => trim((string) ($data['referensi'] ?? '')) ?: null,
                'total' => Uang::desimal(array_sum(array_column($baris, 'debit'))),
            ])->save();
            $this->tulisBaris($jurnal, $baris);
            $this->periksa($jurnal, false);
            Riwayat::catat($jurnal, $baru ? 'dibuat' : 'diubah', $user, $jurnal->keterangan);

            return $jurnal;
        }, 3);
    }

    public function ajukan(Jurnal $jurnal, User $user): Jurnal
    {
        return DB::transaction(function () use ($jurnal, $user) {
            $this->periode->terbuka($jurnal->badanUsaha, $jurnal->tanggal);
            $jurnal = $this->kunci($jurnal);
            Tolak::jika(!$jurnal->bisaDiubah(), "Jurnal {$jurnal->sebutan()} sudah diajukan.");
            $this->periksa($jurnal, true);
            $jurnal->update(['status' => Jurnal::MENUNGGU, 'alasan_tolak' => null, 'diputuskan_oleh' => null, 'diputuskan_at' => null]);
            Riwayat::catat($jurnal, 'diajukan', $user);

            return $jurnal;
        }, 3);
    }

    public function setujui(Jurnal $jurnal, User $user): Jurnal
    {
        return DB::transaction(function () use ($jurnal, $user) {
            $this->periode->terbuka($jurnal->badanUsaha, $jurnal->tanggal);
            $jurnal = $this->kunci($jurnal);
            Tolak::jika($jurnal->status !== Jurnal::MENUNGGU, "Jurnal {$jurnal->sebutan()} tidak sedang menunggu persetujuan.");
            $this->periksa($jurnal, true);
            $this->sahkan($jurnal, $user);
            Riwayat::catat($jurnal, 'disetujui', $user, $jurnal->nomor);

            return $jurnal;
        }, 3);
    }

    public function tolak(Jurnal $jurnal, User $user, string $alasan): Jurnal
    {
        return DB::transaction(function () use ($jurnal, $user, $alasan) {
            $jurnal = $this->kunci($jurnal);
            Tolak::jika($jurnal->status !== Jurnal::MENUNGGU, "Jurnal {$jurnal->sebutan()} tidak sedang menunggu persetujuan.");
            Tolak::jika(trim($alasan) === '', 'Alasan penolakan wajib diisi.', 'alasan');
            $jurnal->update(['status' => Jurnal::DITOLAK, 'alasan_tolak' => trim($alasan), 'diputuskan_oleh' => $user->id, 'diputuskan_at' => now()]);
            Riwayat::catat($jurnal, 'ditolak', $user, trim($alasan));

            return $jurnal;
        }, 3);
    }

    public function hapus(Jurnal $jurnal, User $user): void
    {
        DB::transaction(function () use ($jurnal, $user) {
            $jurnal = $this->kunci($jurnal);
            Tolak::jika($jurnal->status === Jurnal::DISETUJUI, 'Jurnal yang sudah disetujui tidak bisa dihapus. Pakai Balik.');
            Tolak::jika(!$jurnal->bisaDiubah(), 'Jurnal ini sedang menunggu persetujuan.');
            Riwayat::catat($jurnal, 'dihapus', $user, $jurnal->keterangan, $jurnal->getRawOriginal() + ['baris' => $jurnal->baris()->get()->toArray()]);
            $jurnal->delete();
        }, 3);
    }

    /** Undo an approved journal with its mirror image on an open date. Accounts that are inactive by now are fine here. */
    public function balik(Jurnal $asal, string $tanggal, User $user, string $alasan): Jurnal
    {
        return DB::transaction(function () use ($asal, $tanggal, $user, $alasan) {
            $tanggal = Carbon::parse($tanggal)->startOfDay();
            $this->periode->terbuka($asal->badanUsaha, $tanggal);
            $asal = $this->kunci($asal);
            Tolak::jika($asal->isOtomatis(), 'Jurnal otomatis mengikuti transaksinya. Koreksi transaksinya, jurnalnya menyesuaikan sendiri.');
            Tolak::jika($asal->status !== Jurnal::DISETUJUI, 'Hanya jurnal yang sudah disetujui yang bisa dibalik.');
            Tolak::jika($asal->jenis === 'pembalik', 'Jurnal pembalik tidak bisa dibalik lagi. Buat jurnal baru.');
            Tolak::jika(Jurnal::where('pembalik_dari_id', $asal->id)->lockForUpdate()->exists(), "Jurnal {$asal->nomor} sudah pernah dibalik.");
            Tolak::jika($tanggal->lt($asal->tanggal), 'Tanggal pembalik tidak boleh sebelum tanggal jurnal asalnya (' . $asal->tanggal->format('d/m/Y') . ').', 'tanggal');
            Tolak::jika(trim($alasan) === '', 'Alasan pembalikan wajib diisi.', 'alasan');

            $jurnal = $this->cermin($asal, $tanggal, $user, $alasan);

            // Money moved between two companies is one event in two books: undo both halves
            if ($asal->sumber_type === 'transfer') {
                $lain = Jurnal::where(['sumber_type' => 'transfer', 'sumber_id' => $asal->sumber_id, 'status' => Jurnal::DISETUJUI])
                    ->whereNull('pembalik_dari_id')->whereKeyNot($asal->id)->belumDibalik()->first();
                if ($lain) {
                    $this->periode->terbuka($lain->badanUsaha, $tanggal);
                    $this->cermin($this->kunci($lain), $tanggal, $user, $alasan);
                }
            }

            return $jurnal;
        }, 3);
    }

    /**
     * An approved journal made by the system for one event of a transaction ($kunci). Call it inside the caller's transaction.
     *
     * @param array{badan_usaha_id: int, tanggal: string, keterangan: string, referensi?: ?string, baris: array<int, array{akun_id: int, unit_id: ?int, sen: int, keterangan?: ?string}>} $data
     *     sen: positive = debit, negative = credit
     */
    public function otomatis(array $data, string $sumberType, int $sumberId, string $kunci, string $sidik): Jurnal
    {
        $bu = BadanUsaha::findOrFail($data['badan_usaha_id']);
        $tanggal = Carbon::parse($data['tanggal'])->startOfDay();
        $this->periode->terbuka($bu, $tanggal);
        $baris = array_map(fn ($b) => [
            'akun_id' => $b['akun_id'], 'unit_id' => $b['unit_id'] ?? null, 'debit' => max(0, $b['sen']), 'kredit' => max(0, -$b['sen']), 'keterangan' => $b['keterangan'] ?? null,
        ], array_values(array_filter($data['baris'], fn ($b) => $b['sen'] !== 0)));

        $jurnal = Jurnal::create([
            'badan_usaha_id' => $bu->id, 'tanggal' => $tanggal, 'jenis' => 'otomatis', 'status' => Jurnal::DRAF,
            'keterangan' => mb_substr($data['keterangan'], 0, 500), 'referensi' => mb_substr((string) ($data['referensi'] ?? ''), 0, 100) ?: null,
            'total' => Uang::desimal(array_sum(array_column($baris, 'debit'))),
            'sumber_type' => $sumberType, 'sumber_id' => $sumberId, 'sumber_aktif' => $kunci, 'sidik' => $sidik,
        ]);
        $this->tulisBaris($jurnal, $baris);
        $this->periksa($jurnal, true);
        $this->sahkan($jurnal, null);
        Riwayat::catat($jurnal, 'otomatis', null, $jurnal->nomor);

        return $jurnal;
    }

    /** Undo an automatic journal: its transaction changed or is gone. Call it inside the caller's transaction. */
    public function balikOtomatis(Jurnal $asal, Carbon $tanggal, string $alasan): Jurnal
    {
        $this->periode->terbuka($asal->badanUsaha, $tanggal);
        $asal = $this->kunci($asal);
        Tolak::jika(!$asal->isOtomatis(), "Jurnal {$asal->sebutan()} sudah tidak berlaku.");
        $asal->update(['sumber_aktif' => null]);

        return $this->cermin($asal, $tanggal, null, $alasan);
    }

    /** The mirror image of a journal, approved right away. */
    private function cermin(Jurnal $asal, Carbon $tanggal, ?User $user, string $alasan): Jurnal
    {
        $jurnal = Jurnal::create([
            'badan_usaha_id' => $asal->badan_usaha_id, 'tanggal' => $tanggal, 'jenis' => 'pembalik', 'status' => Jurnal::DRAF,
            'keterangan' => mb_substr("Pembalik {$asal->nomor}: " . trim($alasan), 0, 500), 'referensi' => $asal->referensi,
            'total' => $asal->total, 'pembalik_dari_id' => $asal->id, 'dibuat_oleh' => $user?->id,
            'sumber_type' => $asal->sumber_type, 'sumber_id' => $asal->sumber_id,
        ]);
        $this->tulisBaris($jurnal, $asal->baris()->get()->map(fn (JurnalBaris $b) => [
            'akun_id' => $b->akun_id, 'unit_id' => $b->unit_id, 'debit' => Uang::sen($b->kredit), 'kredit' => Uang::sen($b->debit), 'keterangan' => $b->keterangan,
        ])->all());
        $this->sahkan($jurnal, $user);
        Riwayat::catat($asal, 'dibalik', $user, "{$jurnal->nomor}: " . trim($alasan));

        return $jurnal;
    }

    private function kunci(Jurnal $jurnal): Jurnal
    {
        return Jurnal::lockForUpdate()->findOrFail($jurnal->id);
    }

    /** Mark approved and give the number: gapless per company, kind and month. The month row must be locked. */
    private function sahkan(Jurnal $jurnal, ?User $user): void
    {
        $tanggal = $jurnal->tanggal;
        $urut = 1 + (int) Jurnal::where('badan_usaha_id', $jurnal->badan_usaha_id)->where('jenis', $jurnal->jenis)
            ->whereBetween('tanggal', [$tanggal->copy()->startOfMonth()->toDateString(), $tanggal->copy()->endOfMonth()->toDateString()])
            ->lockForUpdate()->max('urut');

        $jurnal->update([
            'status' => Jurnal::DISETUJUI, 'urut' => $urut,
            'nomor' => sprintf('%s/%s/%s/%04d', Jurnal::JENIS[$jurnal->jenis][1], $jurnal->badanUsaha->kode, $tanggal->format('Y/m'), $urut),
            'diputuskan_oleh' => $user?->id, 'diputuskan_at' => now(),
        ]);
    }

    /** @return array<int, array{akun_id: int, unit_id: ?int, debit: int, kredit: int, keterangan: ?string}> amounts in cents */
    private function bacaBaris(array $baris): array
    {
        Tolak::jika(!$baris, 'Isi paling sedikit satu baris jurnal.', 'baris');
        $hasil = [];
        foreach (array_values($baris) as $i => $b) {
            $debit = Uang::sen($b['debit'] ?? null);
            $kredit = Uang::sen($b['kredit'] ?? null);
            $no = $i + 1;
            Tolak::jika(empty($b['akun_id']), "Baris {$no}: akun belum dipilih.", 'baris');
            Tolak::jika($debit > 0 && $kredit > 0, "Baris {$no}: isi debit atau kredit saja.", 'baris');
            Tolak::jika($debit === 0 && $kredit === 0, "Baris {$no}: nominal belum diisi.", 'baris');
            $hasil[] = [
                'akun_id' => (int) $b['akun_id'], 'unit_id' => ((int) ($b['unit_id'] ?? 0)) ?: null,
                'debit' => $debit, 'kredit' => $kredit, 'keterangan' => trim((string) ($b['keterangan'] ?? '')) ?: null,
            ];
        }
        Tolak::jika(Akun::whereIn('id', array_column($hasil, 'akun_id'))->count() !== count(array_unique(array_column($hasil, 'akun_id'))), 'Ada akun yang tidak ditemukan. Muat ulang halaman.', 'baris');
        $unit = array_unique(array_filter(array_column($hasil, 'unit_id')));
        Tolak::jika(Unit::whereIn('id', $unit)->count() !== count($unit), 'Ada unit yang tidak ditemukan. Muat ulang halaman.', 'baris');

        return $hasil;
    }

    private function tulisBaris(Jurnal $jurnal, array $baris): void
    {
        $jurnal->baris()->delete();
        foreach (array_values($baris) as $i => $b) {
            $jurnal->baris()->create([
                'urutan' => $i + 1, 'akun_id' => $b['akun_id'], 'unit_id' => $b['unit_id'],
                'debit' => Uang::desimal($b['debit']), 'kredit' => Uang::desimal($b['kredit']), 'keterangan' => $b['keterangan'],
            ]);
        }
    }

    /** Rules of the lines, read back from the database. $lengkap: also balanced and with a unit where the reports need one. */
    private function periksa(Jurnal $jurnal, bool $lengkap): void
    {
        $debit = $kredit = 0;
        $baris = $jurnal->baris()->with(['akun.kasBank', 'unit'])->get();
        foreach ($baris as $b) {
            $akun = $b->akun;
            $no = "Baris {$b->urutan}: ";
            Tolak::jika($akun->is_induk, "{$no}{$akun->label()} adalah akun induk. Pilih akun di bawahnya.", 'baris');
            Tolak::jika(!$akun->is_active, "{$no}akun {$akun->label()} tidak aktif.", 'baris');
            Tolak::jika($akun->kasBank && $akun->kasBank->badan_usaha_id !== $jurnal->badan_usaha_id, "{$no}{$akun->label()} milik badan usaha lain.", 'baris');
            Tolak::jika($b->unit && $b->unit->badan_usaha_id !== $jurnal->badan_usaha_id, "{$no}unit {$b->unit?->nama} milik badan usaha lain.", 'baris');
            Tolak::jika($b->unit && !$b->unit->is_active, "{$no}unit {$b->unit?->nama} tidak aktif.", 'baris');
            Tolak::jika($jurnal->jenis === 'saldo_awal' && !$akun->isNeraca(), "{$no}saldo awal hanya untuk akun neraca.", 'baris');
            Tolak::jika($lengkap && !$akun->isNeraca() && !$b->unit_id, "{$no}pilih unit untuk {$akun->label()}, supaya masuk Laba Rugi unit yang benar.", 'baris');
            $debit += Uang::sen($b->debit);
            $kredit += Uang::sen($b->kredit);
        }
        if ($lengkap) {
            Tolak::jika($baris->count() < 2, 'Jurnal perlu paling sedikit dua baris.', 'baris');
            Tolak::jika($debit !== $kredit, 'Debit ' . Uang::rupiah($debit) . ' dan kredit ' . Uang::rupiah($kredit) . ' belum sama (selisih ' . Uang::rupiah(abs($debit - $kredit)) . ').', 'baris');
        }
    }
}
