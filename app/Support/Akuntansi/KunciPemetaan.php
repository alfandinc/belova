<?php

namespace App\Support\Akuntansi;

use App\Models\Finance\Invoice;

/**
 * What can be mapped to an account. Later stages add their own keys here.
 * A key with references (metode_bayar) has one account per reference.
 */
class KunciPemetaan
{
    public const METODE_BAYAR = 'metode_bayar';

    /** group => [key => [label, code in the standard chart, allowed categories]] */
    private const KUNCI = [
        'Penjualan' => [
            'pendapatan_tindakan' => ['Pendapatan tindakan', '4101', ['pendapatan', 'pendapatan_lain']],
            'pendapatan_obat' => ['Pendapatan obat & produk', '4102', ['pendapatan', 'pendapatan_lain']],
            'pendapatan_konsultasi' => ['Pendapatan konsultasi', '4103', ['pendapatan', 'pendapatan_lain']],
            'pendapatan_lab' => ['Pendapatan laboratorium', '4104', ['pendapatan', 'pendapatan_lain']],
            'pendapatan_lain' => ['Pendapatan lain dari invoice', '4105', ['pendapatan', 'pendapatan_lain']],
            'potongan_penjualan' => ['Potongan penjualan', '4108', ['pendapatan', 'beban']],
            'retur_penjualan' => ['Retur penjualan', '4109', ['pendapatan', 'beban']],
            'ppn_keluaran' => ['PPN keluaran', '2204', ['kewajiban_lancar']],
            'paket_dimuka' => ['Paket: sesi yang belum dijalani', '2210', ['kewajiban_lancar']],
        ],
        'Kas & bank' => [
            'selisih_kas' => ['Selisih hitung kas', '6115', ['beban', 'beban_lain', 'pendapatan_lain']],
            'potongan_edc' => ['Potongan EDC & marketplace', '6112', ['beban', 'beban_lain']],
            'piutang_antar' => ['Piutang antar perusahaan', '1205', ['piutang']],
            'hutang_antar' => ['Hutang antar perusahaan', '2208', ['kewajiban_lancar', 'hutang_usaha']],
        ],
        'Pembelian & stok' => [
            'persediaan' => ['Persediaan', '1301', ['persediaan']],
            'hutang_pemasok' => ['Hutang pemasok', '2101', ['hutang_usaha', 'kewajiban_lancar']],
            'ppn_masukan' => ['PPN masukan', '1403', ['aset_lancar_lain']],
            'hpp_obat' => ['HPP obat & produk', '5101', ['hpp']],
            'hpp_tindakan' => ['HPP bahan tindakan', '5102', ['hpp']],
            'hpp_lab' => ['HPP bahan laboratorium', '5103', ['hpp']],
            'selisih_stok' => ['Selisih stok', '6113', ['beban', 'beban_lain', 'hpp']],
            'stok_expired' => ['Obat expired & rusak', '6114', ['beban', 'beban_lain', 'hpp']],
            'hibah_barang' => ['Hibah barang', '7102', ['pendapatan_lain', 'ekuitas']],
        ],
        'Ekuitas' => [
            'laba_ditahan' => ['Laba ditahan', '3103', ['ekuitas']],
            'ekuitas_saldo_awal' => ['Selisih saldo awal', '3104', ['ekuitas']],
        ],
    ];

    /**
     * Every row of the mapping page.
     * @return array<int, array{grup: string, kunci: string, rujukan: string, label: string, bawaan: ?string, kategori: string[]}>
     */
    public static function semua(): array
    {
        $rows = [];
        foreach (Invoice::PAYMENT_METHODS as $metode => $label) {
            $bawaan = match (true) {
                $metode === 'piutang' => '1201',
                str_starts_with($metode, 'asuransi_') => '1202',
                str_starts_with($metode, 'edc_'), $metode === 'qris' => '1206', // waits there until the bank pays it out
                in_array($metode, ['shopee', 'tiktokshop', 'tokopedia'], true) => '1203',
                default => null, // a kas/bank of one company: Finance picks it
            };
            $rows[] = ['grup' => 'Metode bayar', 'kunci' => self::METODE_BAYAR, 'rujukan' => $metode, 'label' => $label, 'bawaan' => $bawaan, 'kategori' => ['kas_bank', 'piutang']];
        }
        foreach (self::KUNCI as $grup => $kunci) {
            foreach ($kunci as $key => [$label, $bawaan, $kategori]) {
                $rows[] = ['grup' => $grup, 'kunci' => $key, 'rujukan' => '', 'label' => $label, 'bawaan' => $bawaan, 'kategori' => $kategori];
            }
        }

        return $rows;
    }

    public static function cari(string $kunci, string $rujukan = ''): ?array
    {
        foreach (self::semua() as $row) {
            if ($row['kunci'] === $kunci && $row['rujukan'] === $rujukan) {
                return $row;
            }
        }

        return null;
    }
}
