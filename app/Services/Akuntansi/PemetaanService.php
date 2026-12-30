<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Pemetaan;
use App\Models\Akuntansi\Riwayat;
use App\Models\Akuntansi\Unit;
use App\Models\User;
use App\Support\Akuntansi\KunciPemetaan;
use Illuminate\Support\Facades\DB;

/** Which account a transaction goes to. The most specific setting wins: unit, then company, then the default (0). */
class PemetaanService
{
    public function cari(string $kunci, string $rujukan = '', int $badanUsahaId = 0, int $unitId = 0): ?Akun
    {
        return Pemetaan::with('akun')
            ->where(['kunci' => $kunci, 'rujukan' => $rujukan])
            ->whereIn('badan_usaha_id', [0, $badanUsahaId])->whereIn('unit_id', [0, $unitId])
            ->orderByDesc('unit_id')->orderByDesc('badan_usaha_id')
            ->first()?->akun;
    }

    /** @param array<int, array{kunci: string, rujukan: ?string, akun_id: ?int}> $isi empty akun_id = follow the wider setting */
    public function simpan(int $badanUsahaId, int $unitId, array $isi, User $user): void
    {
        DB::transaction(function () use ($badanUsahaId, $unitId, $isi, $user) {
            if ($unitId) {
                $unit = Unit::findOrFail($unitId);
                Tolak::jika($unit->badan_usaha_id !== $badanUsahaId, "Unit {$unit->nama} bukan milik badan usaha ini.");
            }
            foreach ($isi as $row) {
                $kunci = KunciPemetaan::cari($row['kunci'], (string) ($row['rujukan'] ?? ''));
                Tolak::jika(!$kunci, 'Baris pemetaan tidak dikenal. Muat ulang halaman.');
                $cakupan = ['kunci' => $kunci['kunci'], 'rujukan' => $kunci['rujukan'], 'badan_usaha_id' => $badanUsahaId, 'unit_id' => $unitId];
                $lama = Pemetaan::with('akun')->where($cakupan)->first();
                $akunId = (int) ($row['akun_id'] ?? 0);
                if ($akunId === ($lama->akun_id ?? 0)) {
                    continue;
                }

                if (!$akunId) {
                    Riwayat::catat($lama, 'dihapus', $user, $kunci['label'], ['akun' => $lama->akun->label()] + $cakupan);
                    $lama->delete();
                    continue;
                }

                $akun = Akun::with('kasBank')->lockForUpdate()->find($akunId);
                Tolak::jika(!$akun || $akun->is_induk || !$akun->is_active, "{$kunci['label']}: akunnya tidak ditemukan, tidak aktif, atau akun induk.");
                Tolak::jika(!in_array($akun->kategori, $kunci['kategori'], true), "{$kunci['label']}: {$akun->label()} tidak cocok untuk ini.");
                // Another company's account is allowed: the money is then booked between the two companies
                Tolak::jika($akun->kasBank && !$badanUsahaId, "{$kunci['label']}: kas/bank dipilih per badan usaha, bukan untuk semua.");

                $baru = Pemetaan::updateOrCreate($cakupan, ['akun_id' => $akun->id]);
                Riwayat::catat($baru, $lama ? 'diubah' : 'dibuat', $user, $kunci['label'], $lama ? ['akun' => $lama->akun->label()] : null, ['akun' => $akun->label()] + $cakupan);
            }
        });
    }
}
