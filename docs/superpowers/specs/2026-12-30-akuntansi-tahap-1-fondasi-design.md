# Akuntansi Tahap 1: Fondasi (disetujui 2026-12-30)

**Tujuan:** pembukuan resmi per badan usaha yang siap diisi mulai 1 Januari 2027: daftar akun, pemetaan, jurnal
bernomor otomatis, saldo awal, dan periode yang bisa dikunci. Jurnal otomatis dari transaksi menyusul di Tahap 2–3
dan memakai fondasi ini.
**Pemakai:** Finance mengisi, Admin menyetujui dan menutup buku.

## Sudah diputuskan
- Basis akrual, satu akun persediaan, transaksi sebelum tanggal mulai tidak dijurnal.
- Satu pembukuan per badan usaha. Tanggal mulai 1 Januari 2027. Dianggap belum PKP (bisa diubah per badan usaha).
- Satu akun per kas/rekening.
- Finance membuat jurnal manual; Admin menyetujui dan membuka kembali bulan yang ditutup.
- Daftar akun standar klinik dibuatkan; bisa diubah, atau disesuaikan dengan milik akuntan.

Klinik mana milik badan usaha mana belum disebutkan. Itu diisi di halaman Pengaturan, bukan ditulis di kode, jadi
tidak menahan pembangunan. Unit tidak bisa pindah badan usaha setelah punya jurnal.

## Pendekatan
1. **Tabel baru `akuntansi_*` (dipilih).** Tidak ada tabel lama yang diubah, bisa dibatalkan bersih, dan jurnal punya
   kepala + baris yang benar. Konsekuensi: isi halaman Akun/Jurnal lama tidak ikut pindah.
2. Memperluas `finance_akun` + `finance_jurnal`. Lebih sedikit tabel, tetapi jurnal lama tidak punya kepala, badan usaha,
   atau status, dan isinya (setidaknya di lokal) data contoh yang akan tercampur ke buku resmi.
3. Laporan langsung dari transaksi tanpa jurnal. Paling cepat, tetapi tidak ada jejak audit, penyesuaian, atau tutup buku.

## Halaman
Grup menu baru **Akuntansi** (Admin, Finance), terpisah dari menu Keuangan:

**1. Pengaturan** (`/akuntansi/pengaturan`), tab:
- *Badan Usaha*: nama, kode singkat untuk nomor jurnal (mis. `BIA`), NPWP, PKP, tanggal mulai. Di bawahnya unit:
  klinik, Kos, dan "Umum" (dibuat otomatis, untuk biaya bersama). Hanya Admin yang mengubah.
- *Kas & Bank*: kas/rekening milik sendiri per badan usaha. Menyimpan satu baris otomatis membuat akunnya.
- *Pemetaan Akun*: transaksi apa masuk ke akun mana.
- *Saldo Awal*: satu formulir per badan usaha.
- *Periode*: 12 bulan per tahun, Terbuka/Ditutup.

Di atas tab ada daftar persiapan singkat (badan usaha → unit → daftar akun → kas & bank → pemetaan → saldo awal);
hilang setelah semuanya lengkap.

**2. Daftar Akun** (`/akuntansi/akun`): pohon akun, cari, tambah, ubah, nonaktifkan. Saat kosong ada tombol
"Pasang daftar akun standar".

**3. Jurnal** (`/akuntansi/jurnal`): satu baris per jurnal, filter badan usaha, tanggal, jenis, status, akun.
Tombol aksi terlihat langsung sesuai status: Lihat, Ubah, Hapus, Ajukan, Setujui, Tolak, Balik.

```
Tanggal     Nomor                Keterangan             Total        Status     Aksi
05 Jan 27   JU/BIA/2027/01/0003  Sewa gedung Januari    15.000.000   Disetujui  [Lihat] [Balik]
06 Jan 27   –                    Koreksi biaya listrik     875.000   Menunggu   [Lihat] [Setujui] [Tolak]
```

Alamat lama `/finance/akun` dan `/finance/jurnal` dialihkan ke halaman baru. Tabel lamanya dibiarkan utuh.

## Aturan
**Akun**
- Satu daftar akun dipakai semua badan usaha, supaya laporan bisa digabung. Akun kas/bank terikat ke satu badan usaha.
- 16 kategori tetap (Kas & Bank, Piutang, Persediaan, … Beban Lain). Kategori menentukan saldo normal dan letak di
  laporan; akumulasi penyusutan bersaldo normal kredit, dan akun kontra (potongan, retur, prive) bisa dibalik per akun.
- Akun induk tidak bisa dijurnal. Akun yang sudah dipakai tidak bisa dihapus, diganti kategorinya, atau dijadikan
  induk; hanya dinonaktifkan.

**Jurnal**
- Status: Draf → Menunggu → Disetujui, atau Ditolak (dengan alasan; bisa diubah lalu diajukan lagi).
- Hanya jurnal Disetujui yang masuk saldo dan laporan.
- Wajib: minimal dua baris, tiap baris debit atau kredit saja, total sama persis, semua akun aktif dan bukan induk,
  akun kas/bank dan unit milik badan usaha jurnal itu.
- Unit wajib di baris pendapatan, HPP, dan beban (untuk Laba Rugi per klinik); opsional di baris neraca.
- Nomor `JENIS/KODE/TAHUN/BULAN/URUT` diberikan saat disetujui, urut per badan usaha, jenis, dan bulan, tanpa lompat.
  Jenis: JU umum, JP penyesuaian, SA saldo awal, JB pembalik. JO (otomatis) disiapkan untuk Tahap 2.
- Jurnal Disetujui tidak bisa diubah atau dihapus. Koreksi lewat **Balik**: Admin membuat jurnal lawannya pada tanggal
  yang dipilih di bulan yang masih terbuka, langsung Disetujui. Satu jurnal hanya bisa dibalik sekali.
- Admin boleh menyetujui jurnal buatannya sendiri; pembuat dan penyetuju selalu tercatat.

**Periode**
- Periode dibuat otomatis per bulan, mulai dari bulan tanggal mulai; tahun berikutnya muncul saat pertama dipakai. Tidak ada
  jurnal sebelum tanggal mulai badan usaha. Tanggal mulai dan kode badan usaha terkunci setelah ada jurnal (termasuk Draf).
- Bulan yang ditutup menolak jurnal baru, persetujuan, dan pembalikan.
- Menutup harus berurutan dan ditolak bila masih ada Draf, Menunggu, atau Ditolak di bulan itu; daftarnya ditampilkan.
- Membuka kembali: Admin, wajib alasan, hanya bulan tertutup yang terakhir.
- Tutup buku tahunan (pindah laba ke Laba Ditahan) masuk Tahap 4.

**Saldo awal**
- Bertanggal sama dengan tanggal mulai. Hanya akun neraca. Selisih debit/kredit tampil jelas dan masuk ke akun
  "Ekuitas Saldo Awal", supaya terlihat kalau ada yang belum lengkap.
- Bisa disimpan bertahap sebagai Draf, lalu Admin menyetujui. Satu saldo awal aktif per badan usaha; koreksi setelah
  disetujui: Balik, lalu isi ulang (terisi dari yang lama).
- Tahap 1 mencatat total per akun. Pencocokan dengan rincian piutang, hutang, dan stok dibuat di Tahap 2–3.

**Pemetaan**
- Dicari dari yang paling khusus: unit → badan usaha → bawaan. Finance cukup mengisi yang berbeda dari bawaan.
- Isi awal: pendapatan (tindakan, obat, konsultasi, lab, lain: sama dengan Laporan Omset), potongan, retur, PPN keluaran,
  piutang pasien, piutang asuransi, tiap metode bayar invoice, persediaan, HPP, hutang pemasok, PPN masukan, selisih stok,
  obat expired, hibah, laba ditahan, ekuitas saldo awal.
- Bawaan terisi saat daftar akun standar dipasang. Metode bayar selain piutang/asuransi tetap kosong sampai Finance memilih kas/bank, dan
  tampil "Belum diisi".
- Kas/bank tujuan harus milik badan usaha yang sama. Uang yang masuk ke rekening badan usaha lain ditangani di Tahap 2
  (hutang-piutang antar perusahaan).

**Riwayat:** persetujuan, penolakan, pembalikan, tutup/buka bulan, serta perubahan akun, pemetaan, dan badan usaha dicatat:
siapa, kapan, isi sebelum dan sesudahnya.

## Daftar akun standar
| Kode | Kelompok | Akun |
|---|---|---|
| 1100 | Kas & Bank | dibuat dari tab Kas & Bank (1101, 1102, …) |
| 1200 | Piutang | 1201 Pasien, 1202 Asuransi, 1203 Marketplace, 1204 Karyawan, 1205 Antar Perusahaan |
| 1300 | Persediaan | 1301 Persediaan Obat & Produk |
| 1400 | Aset lancar lain | 1401 Uang Muka Pembelian, 1402 Biaya Dibayar di Muka, 1403 PPN Masukan, 1404 Uang Muka Pengajuan Dana |
| 1500 | Aset tetap | 1501 Tanah, 1502 Bangunan & Renovasi, 1503 Alat Medis, 1504 Peralatan & Furnitur, 1505 Kendaraan |
| 1600 | Akumulasi penyusutan | 1602–1605, berpasangan dengan 1502–1505 |
| 2100 | Hutang usaha | 2101 Hutang Pemasok |
| 2200 | Kewajiban lancar | 2201 Gaji, 2202 Jasa Medis, 2203 Pajak, 2204 PPN Keluaran, 2205 Uang Muka Pasien, 2206 Sewa Kos Diterima di Muka, 2207 Deposit Kos, 2208 Antar Perusahaan, 2209 Biaya Masih Harus Dibayar |
| 2300 | Kewajiban panjang | 2301 Hutang Bank |
| 3100 | Ekuitas | 3101 Modal, 3102 Prive/Dividen, 3103 Laba Ditahan, 3104 Ekuitas Saldo Awal |
| 4100 | Pendapatan | 4101 Tindakan, 4102 Obat & Produk, 4103 Konsultasi, 4104 Laboratorium, 4105 Lain dari Invoice, 4106 Sewa Kos, 4108 Potongan Penjualan, 4109 Retur Penjualan |
| 5100 | HPP | 5101 Obat & Produk, 5102 Bahan Tindakan, 5103 Bahan Laboratorium |
| 6100 | Beban | 6101 Gaji, 6102 Jasa Medis, 6103 BPJS & Tunjangan, 6104 Sewa, 6105 Listrik, Air & Internet, 6106 Iklan & Promosi, 6107 ATK & Perlengkapan, 6108 Perawatan & Perbaikan, 6109 Transportasi & Ongkir, 6110 Pajak & Perizinan, 6111 Penyusutan, 6112 Potongan EDC & Marketplace, 6113 Selisih Stok, 6114 Obat Expired & Rusak, 6199 Umum Lain |
| 7100 | Pendapatan lain | 7101 Bunga Bank, 7102 Hibah Barang, 7199 Lain-lain |
| 8100 | Beban lain | 8101 Administrasi Bank, 8102 Bunga Pinjaman, 8199 Lain-lain |

## Perubahan database (diizinkan 2026-12-30: buat + jalankan di lokal)
Satu migration, **9 tabel baru, tidak ada tabel atau data lama yang diubah**. Membatalkannya = menghapus 9 tabel itu.

| Tabel | Isi utama |
|---|---|
| `akuntansi_badan_usaha` | nama, kode (unik), npwp, is_pkp, tanggal_mulai, is_active |
| `akuntansi_unit` | badan_usaha_id, nama, jenis (klinik/kos/umum), klinik_id (boleh kosong, unik), is_active |
| `akuntansi_akun` | parent_id, kode (unik), nama, kategori, saldo_normal, is_induk, is_active |
| `akuntansi_kas_bank` | badan_usaha_id, akun_id (unik), jenis, nama, nama_bank, no_rekening, atas_nama, is_active |
| `akuntansi_pemetaan` | kunci, rujukan, badan_usaha_id dan unit_id (0 = semua), akun_id; unik per kunci + rujukan + cakupan |
| `akuntansi_periode` | badan_usaha_id, tahun, bulan (unik bertiga), ditutup_at, ditutup_oleh |
| `akuntansi_jurnal` + `akuntansi_jurnal_baris` | kepala: badan_usaha_id, nomor (unik), urut, tanggal, jenis, status, keterangan, referensi, sumber_type/sumber_id, pembalik_dari_id (unik), dibuat/disetujui oleh + waktu, alasan_tolak. Baris: jurnal_id, urutan, akun_id, unit_id, debit, kredit (18,2), keterangan |
| `akuntansi_riwayat` | objek_type, objek_id, aksi, user_id, catatan, data sebelum/sesudah |


## Catatan teknis (keputusan pembuat)
- Semua penulisan jurnal lewat satu layanan (`App\Services\Akuntansi\JurnalService`), termasuk jurnal otomatis nanti.
  Persetujuan mengunci baris `akuntansi_periode` dulu, sehingga nomor tidak kembar dan bulan tidak tertutup di tengah jalan.
- Uang dihitung dalam sen (integer) saat membandingkan debit dan kredit, tanpa toleransi.
- Kunci pemetaan didaftarkan di satu kelas kode; tahap berikutnya hanya menambah kunci.
- Rute di `routes/web/akuntansi.php`; pengecekan peran juga di server untuk setiap aksi Admin.
- Kode halaman lama dihapus setelah pengalihan jalan. `finance_rekening` tetap untuk rekening penerima pengajuan dana,
  bukan kas/bank sendiri.
- Tes otomatis untuk: jurnal tidak seimbang, akun induk/nonaktif, bulan tertutup, urutan nomor, balik dua kali, saldo awal,
  urutan pencarian pemetaan, dan hak akses Finance vs Admin. Dijalankan dalam transaksi database yang dibatalkan.

## Selesai bila
Di lokal: badan usaha, unit, kas/bank, dan akun standar terpasang; saldo awal disetujui; jurnal dibuat Finance, disetujui
Admin, dan dibalik; bulan ditutup lalu menolak jurnal; saldo di Daftar Akun cocok dengan jumlah jurnal Disetujui.

## Tidak termasuk
Jurnal otomatis, setoran dan transfer kas, laporan keuangan, tutup buku tahunan, saldo awal per pasien/pemasok/obat,
impor Excel.
