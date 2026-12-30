<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Jurnal;
use App\Models\User;
use App\Support\Akuntansi\KategoriAkun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Opening balances: one journal per company, dated on the start of its books. */
class SaldoAwalService
{
    public function __construct(private JurnalService $jurnal, private PemetaanService $pemetaan)
    {
    }

    /** The opening journal that counts (or will count once approved); a reversed one does not. */
    public function aktif(BadanUsaha $bu): ?Jurnal
    {
        return $bu->jurnal()->where('jenis', 'saldo_awal')->belumDibalik()->latest('id')->first();
    }

    /** Accounts of the form, in chart order: active balance sheet accounts, without another company's kas/bank. */
    public function akun(BadanUsaha $bu): Collection
    {
        $selisih = $this->akunSelisih($bu)?->id;

        return Akun::with('kasBank')->whereIn('kategori', KategoriAkun::neraca())->where('is_induk', false)->where('is_active', true)
            ->orderBy('kode')->get()
            ->reject(fn (Akun $a) => $a->id === $selisih || ($a->kasBank && $a->kasBank->badan_usaha_id !== $bu->id))
            ->values();
    }

    /** Amounts to start the form with, per account: the current journal, else the one that was reversed. */
    public function isi(BadanUsaha $bu): Collection
    {
        $sumber = $this->aktif($bu) ?? $bu->jurnal()->where('jenis', 'saldo_awal')->latest('id')->first();

        return $sumber ? $sumber->baris()->get()->keyBy('akun_id') : collect();
    }

    public function akunSelisih(BadanUsaha $bu): ?Akun
    {
        return $this->pemetaan->cari('ekuitas_saldo_awal', '', $bu->id);
    }

    /** @param array<int, array{akun_id: mixed, debit?: mixed, kredit?: mixed}> $baris rows without an amount are skipped */
    public function simpan(BadanUsaha $bu, array $baris, User $user): Jurnal
    {
        return DB::transaction(function () use ($bu, $baris, $user) {
            $bu = BadanUsaha::lockForUpdate()->findOrFail($bu->id);
            $aktif = $this->aktif($bu);
            Tolak::jika($aktif && !$aktif->bisaDiubah(), $aktif?->status === Jurnal::MENUNGGU
                ? 'Saldo awal sedang menunggu persetujuan.'
                : 'Saldo awal sudah disetujui. Balik dulu jurnalnya, lalu isi ulang.');

            $penyeimbang = $this->akunSelisih($bu);
            Tolak::jika(!$penyeimbang, 'Pilih dulu akun "Selisih saldo awal" di tab Pemetaan Akun.');

            $selisih = 0;
            $isi = [];
            foreach ($baris as $b) {
                $debit = Uang::sen($b['debit'] ?? null);
                $kredit = Uang::sen($b['kredit'] ?? null);
                if ($debit === 0 && $kredit === 0) {
                    continue;
                }
                Tolak::jika((int) $b['akun_id'] === $penyeimbang->id, "{$penyeimbang->label()} terisi otomatis dari selisihnya.");
                $selisih += $debit - $kredit;
                $isi[] = $b;
            }
            Tolak::jika(!$isi, 'Belum ada saldo yang diisi.');
            if ($selisih !== 0) {
                $isi[] = ['akun_id' => $penyeimbang->id, $selisih > 0 ? 'kredit' : 'debit' => Uang::desimal(abs($selisih))];
            }

            return $this->jurnal->simpan([
                'badan_usaha_id' => $bu->id, 'tanggal' => $bu->tanggal_mulai->toDateString(), 'jenis' => 'saldo_awal',
                'keterangan' => 'Saldo awal per ' . $bu->tanggal_mulai->format('d/m/Y'), 'baris' => $isi,
            ], $user, $aktif);
        }, 3);
    }
}
