<?php

namespace App\Models\Akuntansi;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Something in the transactions that Finance has to look at. "Menahan": the source has no journal until it is solved.
 * Solved ones close themselves at the next run; an accepted one stays quiet as long as its message is the same.
 */
class Cek extends Model
{
    /** code => [label, holds the journal, Admin may accept it] */
    public const JENIS = [
        'unit' => ['Klinik belum punya unit', true, false],
        'pemetaan' => ['Akun belum dipetakan', true, false],
        'total' => ['Total invoice tidak cocok dengan itemnya', true, false],
        'galat' => ['Jurnal gagal dibuat', true, false],
        'jual_ulang' => ['Penjualan lama masuk pembukuan', true, true],
        'transaksi_lepas' => ['Uang tanpa invoice', true, true],
        'uang_beda' => ['Uang di invoice beda dengan catatan kas', false, true],
        'piutang_beda' => ['Sisa piutang beda', false, true],
        'piutang_lepas' => ['Pembayaran piutang tanpa invoice', false, true],
        'kelebihan' => ['Kelebihan bayar belum dikembalikan', false, true],
        'asuransi_lunas' => ['Asuransi ditandai lunas, uangnya belum tercatat', false, true],
        'bulan_tertutup' => ['Perubahan di bulan yang sudah ditutup', false, true],
        'ppn' => ['PPN pada badan usaha non-PKP', false, true],
        'belum_cair' => ['Dana belum cair lebih dari 7 hari', false, true],
        'tutup_kasir' => ['Belum Tutup Kasir', false, true],
        'paket_lama' => ['Paket tidak dipakai lebih dari 12 bulan', false, true],
    ];

    protected $table = 'akuntansi_cek';

    protected $guarded = ['id'];

    protected $casts = [
        'badan_usaha_id' => 'integer', 'menahan' => 'boolean', 'sumber_id' => 'integer', 'tanggal' => 'date',
        'selesai_at' => 'datetime', 'diterima_at' => 'datetime',
    ];

    /** Stage 2 comes with its own migration. */
    public static function siap(): bool
    {
        static $siap;

        return $siap ??= BadanUsaha::siap() && Schema::hasTable('akuntansi_cek');
    }

    public function badanUsaha()
    {
        return $this->belongsTo(BadanUsaha::class, 'badan_usaha_id');
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->whereNull('selesai_at')->whereNull('diterima_at');
    }

    /** Add or refresh one issue. A changed message opens an accepted issue again. */
    public static function catat(string $kode, string $sumberType, int $sumberId, string $pesan, ?int $badanUsahaId = null, ?string $tanggal = null): void
    {
        $cek = self::firstOrNew(['kode' => $kode, 'sumber_type' => $sumberType, 'sumber_id' => $sumberId]);
        $pesan = mb_substr($pesan, 0, 500);
        $cek->fill(['badan_usaha_id' => $badanUsahaId, 'menahan' => self::JENIS[$kode][1], 'tanggal' => $tanggal]);
        if ($cek->pesan !== $pesan || $cek->selesai_at) {
            $cek->fill(['pesan' => $pesan, 'selesai_at' => null, 'diterima_oleh' => null, 'diterima_at' => null, 'alasan' => null]);
        }
        $cek->save();
    }

    /** Close the open issues of a source, except the given codes. */
    public static function bereskan(string $sumberType, int $sumberId, array $kecuali = [], ?array $hanya = null): void
    {
        self::where(['sumber_type' => $sumberType, 'sumber_id' => $sumberId])->whereNull('selesai_at')
            ->when($kecuali, fn ($q) => $q->whereNotIn('kode', $kecuali))
            ->when($hanya, fn ($q) => $q->whereIn('kode', $hanya))
            ->update(['selesai_at' => now()]);
    }
}
