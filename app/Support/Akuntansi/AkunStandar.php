<?php

namespace App\Support\Akuntansi;

/** Standard chart of accounts for a clinic; installed once into an empty chart, freely editable afterwards. */
class AkunStandar
{
    /** Group code => [name, category, [code => name]] */
    public const DAFTAR = [
        '1100' => ['Kas & Bank', 'kas_bank', []], // filled by the Kas & Bank tab
        '1200' => ['Piutang', 'piutang', [
            '1201' => 'Piutang Pasien', '1202' => 'Piutang Asuransi', '1203' => 'Piutang Marketplace',
            '1204' => 'Piutang Karyawan', '1205' => 'Piutang Antar Perusahaan', '1206' => 'EDC & QRIS Belum Cair',
        ]],
        '1300' => ['Persediaan', 'persediaan', ['1301' => 'Persediaan Obat & Produk']],
        '1400' => ['Aset Lancar Lain', 'aset_lancar_lain', [
            '1401' => 'Uang Muka Pembelian', '1402' => 'Biaya Dibayar di Muka', '1403' => 'PPN Masukan', '1404' => 'Uang Muka Pengajuan Dana',
        ]],
        '1500' => ['Aset Tetap', 'aset_tetap', [
            '1501' => 'Tanah', '1502' => 'Bangunan & Renovasi', '1503' => 'Alat Medis', '1504' => 'Peralatan & Furnitur', '1505' => 'Kendaraan',
        ]],
        '1600' => ['Akumulasi Penyusutan', 'akumulasi_penyusutan', [
            '1602' => 'Akum. Penyusutan Bangunan & Renovasi', '1603' => 'Akum. Penyusutan Alat Medis',
            '1604' => 'Akum. Penyusutan Peralatan & Furnitur', '1605' => 'Akum. Penyusutan Kendaraan',
        ]],
        '2100' => ['Hutang Usaha', 'hutang_usaha', ['2101' => 'Hutang Pemasok']],
        '2200' => ['Kewajiban Lancar', 'kewajiban_lancar', [
            '2201' => 'Hutang Gaji', '2202' => 'Hutang Jasa Medis', '2203' => 'Hutang Pajak', '2204' => 'PPN Keluaran', '2205' => 'Uang Muka Pasien',
            '2206' => 'Sewa Kos Diterima di Muka', '2207' => 'Deposit Kos', '2208' => 'Hutang Antar Perusahaan', '2209' => 'Biaya Masih Harus Dibayar',
            '2210' => 'Pendapatan Paket Diterima di Muka',
        ]],
        '2300' => ['Kewajiban Jangka Panjang', 'kewajiban_panjang', ['2301' => 'Hutang Bank']],
        '3100' => ['Ekuitas', 'ekuitas', ['3101' => 'Modal', '3102' => 'Prive / Dividen', '3103' => 'Laba Ditahan', '3104' => 'Ekuitas Saldo Awal']],
        '4100' => ['Pendapatan', 'pendapatan', [
            '4101' => 'Pendapatan Tindakan', '4102' => 'Pendapatan Obat & Produk', '4103' => 'Pendapatan Konsultasi', '4104' => 'Pendapatan Laboratorium',
            '4105' => 'Pendapatan Lain dari Invoice', '4106' => 'Pendapatan Sewa Kos', '4108' => 'Potongan Penjualan', '4109' => 'Retur Penjualan',
        ]],
        '5100' => ['Harga Pokok Penjualan', 'hpp', ['5101' => 'HPP Obat & Produk', '5102' => 'HPP Bahan Tindakan', '5103' => 'HPP Bahan Laboratorium']],
        '6100' => ['Beban', 'beban', [
            '6101' => 'Beban Gaji', '6102' => 'Beban Jasa Medis', '6103' => 'Beban BPJS & Tunjangan', '6104' => 'Beban Sewa',
            '6105' => 'Beban Listrik, Air & Internet', '6106' => 'Beban Iklan & Promosi', '6107' => 'Beban ATK & Perlengkapan',
            '6108' => 'Beban Perawatan & Perbaikan', '6109' => 'Beban Transportasi & Ongkir', '6110' => 'Beban Pajak & Perizinan',
            '6111' => 'Beban Penyusutan', '6112' => 'Potongan EDC & Marketplace', '6113' => 'Selisih Stok', '6114' => 'Obat Expired & Rusak',
            '6115' => 'Selisih Kas',
            '6199' => 'Beban Umum Lain',
        ]],
        '7100' => ['Pendapatan Lain', 'pendapatan_lain', ['7101' => 'Bunga Bank', '7102' => 'Hibah Barang', '7199' => 'Pendapatan Lain-lain']],
        '8100' => ['Beban Lain', 'beban_lain', ['8101' => 'Administrasi Bank', '8102' => 'Bunga Pinjaman', '8199' => 'Beban Lain-lain']],
    ];

    /** Contra accounts: their normal balance is the opposite of their category. */
    public const KONTRA = ['3102', '4108', '4109'];
}
