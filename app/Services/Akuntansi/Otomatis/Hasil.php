<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\Akuntansi\Cek;

/** What the books should hold for one source: the journals it needs, and what is wrong with it. */
class Hasil
{
    /**
     * @var array<string, array{kunci: string, bu: int, tanggal: string, keterangan: string, referensi: ?string, sidik: string,
     *     baris: array<int, array{akun_id: int, unit_id: ?int, sen: int, keterangan: ?string}>, lawan: ?array{bu: int, baris: array}}>
     */
    public array $rencana = [];

    /** @var array<string, array{pesan: string, bu: ?int, tanggal: ?string}> issue code => details */
    public array $masalah = [];

    /** Issue codes that hold a journal but were accepted by Admin. */
    public array $diterima = [];

    /**
     * @param array $fakta source amounts only, never accounts: a changed mapping must not touch journals that are already made
     * @param ?array $lawan the same money in the books of the company that owns the account
     */
    public function tambah(string $kunci, int $bu, string $tanggal, string $keterangan, ?string $referensi, array $fakta, array $baris, ?array $lawan = null): void
    {
        $this->rencana[$kunci] = [
            'kunci' => $kunci, 'bu' => $bu, 'tanggal' => $tanggal, 'keterangan' => $keterangan, 'referensi' => $referensi,
            'sidik' => sha1(json_encode([$bu, $tanggal, $fakta])),
            'baris' => array_values(array_filter($baris, fn ($b) => $b['sen'] !== 0)), 'lawan' => $lawan,
        ];
    }

    public function masalah(string $kode, string $pesan, ?int $bu = null, ?string $tanggal = null): void
    {
        if (isset($this->masalah[$kode])) {
            $pesan = $this->masalah[$kode]['pesan'] === $pesan ? $pesan : $this->masalah[$kode]['pesan'] . ' ' . $pesan;
        }
        $this->masalah[$kode] = ['pesan' => mb_substr($pesan, 0, 500), 'bu' => $bu, 'tanggal' => $tanggal];
    }

    /** Something has to be solved first: no journal is made or changed until then. */
    public function menahan(): bool
    {
        foreach ($this->masalah as $kode => $m) {
            if (Cek::JENIS[$kode][1] && !in_array($kode, $this->diterima, true)) {
                return true;
            }
        }

        return false;
    }

    public static function baris(int $akunId, ?int $unitId, int $sen, ?string $keterangan = null): array
    {
        return ['akun_id' => $akunId, 'unit_id' => $unitId, 'sen' => $sen, 'keterangan' => $keterangan];
    }
}
