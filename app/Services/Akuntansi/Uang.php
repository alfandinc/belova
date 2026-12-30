<?php

namespace App\Services\Akuntansi;

/** Money as whole cents, so debits and credits are compared exactly. */
class Uang
{
    private const MAKS_SEN = 99_999_999_999_999; // Rp 999.999.999.999,99 per line

    public static function sen(mixed $nilai): int
    {
        if ($nilai === null || $nilai === '') {
            return 0;
        }
        $teks = trim((string) $nilai);
        Tolak::jika(!preg_match('/^\d{1,15}(\.\d{1,2})?$/', $teks), "Nominal \"{$teks}\" tidak valid. Isi angka positif, paling banyak 2 angka di belakang koma.", 'baris');
        [$rupiah, $sen] = array_pad(explode('.', $teks), 2, '');
        $total = (int) $rupiah * 100 + (int) str_pad($sen, 2, '0');
        Tolak::jika($total > self::MAKS_SEN, 'Nominal terlalu besar.', 'baris');

        return $total;
    }

    /** Cents as a decimal string for the database. */
    public static function desimal(int $sen): string
    {
        return sprintf('%s%d.%02d', $sen < 0 ? '-' : '', intdiv(abs($sen), 100), abs($sen) % 100);
    }

    public static function rupiah(int $sen): string
    {
        return 'Rp ' . number_format($sen / 100, $sen % 100 ? 2 : 0, ',', '.');
    }
}
