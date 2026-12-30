<?php

namespace App\Support\Akuntansi;

/** The fixed account categories, in report order. They decide the normal balance and the place in the reports. */
class KategoriAkun
{
    /** key => [label, normal balance, on the balance sheet] */
    public const DAFTAR = [
        'kas_bank' => ['Kas & Bank', 'D', true],
        'piutang' => ['Piutang', 'D', true],
        'persediaan' => ['Persediaan', 'D', true],
        'aset_lancar_lain' => ['Aset Lancar Lain', 'D', true],
        'aset_tetap' => ['Aset Tetap', 'D', true],
        'akumulasi_penyusutan' => ['Akumulasi Penyusutan', 'K', true],
        'aset_lain' => ['Aset Lain', 'D', true],
        'hutang_usaha' => ['Hutang Usaha', 'K', true],
        'kewajiban_lancar' => ['Kewajiban Lancar', 'K', true],
        'kewajiban_panjang' => ['Kewajiban Jangka Panjang', 'K', true],
        'ekuitas' => ['Ekuitas', 'K', true],
        'pendapatan' => ['Pendapatan', 'K', false],
        'hpp' => ['Harga Pokok Penjualan', 'D', false],
        'beban' => ['Beban', 'D', false],
        'pendapatan_lain' => ['Pendapatan Lain', 'K', false],
        'beban_lain' => ['Beban Lain', 'D', false],
    ];

    public static function label(string $kategori): string
    {
        return self::DAFTAR[$kategori][0] ?? $kategori;
    }

    public static function saldoNormal(string $kategori): string
    {
        return self::DAFTAR[$kategori][1];
    }

    public static function isNeraca(string $kategori): bool
    {
        return self::DAFTAR[$kategori][2] ?? false;
    }

    /** @return string[] */
    public static function neraca(): array
    {
        return array_keys(array_filter(self::DAFTAR, fn ($k) => $k[2]));
    }
}
