# Akuntansi Tahap 2: Penjualan & Kas (disetujui dan dibuat 2026-12-30)

**Tujuan:** penjualan, pembayaran, piutang, asuransi, dan retur masuk ke pembukuan tanpa diketik ulang, dan saldo tiap
kas/rekening di buku bisa dicocokkan dengan uang sebenarnya.
**Pemakai:** Kasir bekerja seperti biasa (tampilan Billing tidak berubah). Finance memeriksa dan mencatat gerak kas.
Admin menyetujui dan menutup bulan.
**Dasar:** `2026-12-30-akuntansi-tahap-1-fondasi-design.md`.

## Keadaan sekarang yang menentukan rancangan
- Omset tercatat di invoice pada `transaction_date`, uang di `finance_transactions`, sisa tagihan di `finance_piutangs`.
- Data yang sudah diproses masih bisa berubah: Edit Invoice, pindah tanggal transaksi/retur, Tambah Item, Batal Retur,
  dan Batal Bayar (yang menghapus baris kas dan piutangnya). Sebagian ditulis langsung ke tabel tanpa event model.
- Saat piutang/asuransi lunas, metode bayar di invoice diganti metode pelunasannya. Jenis piutang asalnya hilang.
- Pembayaran piutang yang tidak punya invoice tidak tercatat di `finance_transactions`.
- Paket beberapa kunjungan: ditagih penuh di sesi pertama. Tiap sesi tercatat dengan tanggalnya (`erm_riwayat_tindakan`), dan
  paket tidak punya masa berlaku.
- Belum ada hitung kas saat kasir tutup.
- Belum ada catatan setoran kas ke bank, pencairan EDC/QRIS/marketplace, dan potongannya.

## Pendekatan
1. **Langsung setelah pembayaran + pemeriksaan malam (dipilih; permintaan pemakai 2026-12-30: jurnal harus langsung ada).**
   Begitu pembayaran tersimpan, sistem menghitung jurnal yang seharusnya ada untuk invoice itu, membuat yang kurang, dan
   membalik yang sudah berbeda. Tiap malam hitungan yang sama dijalankan untuk semua transaksi, supaya yang terlewat atau
   gagal tetap tertangkap. Konsekuensi: koreksi di hari yang sama ikut meninggalkan jurnal pembalik.
2. Hanya proses malam. Lebih sedikit jurnal pembalik, tetapi jurnal hari ini baru ada besok.
3. Hanya saat pembayaran, menjadi satu dengan penyimpanannya. Satu tempat terlewat berarti buku salah tanpa ketahuan, dan
   pemetaan yang belum lengkap bisa menggagalkan pembayaran.
4. Satu jurnal rekap per klinik per hari. Satu koreksi mengubah rekap sehari dan piutang tidak bisa ditelusuri per invoice.

## Alur
```
Kasir: bayar / piutang / asuransi / retur (seperti biasa); sesi paket dijalani
        │  pembayaran tersimpan dulu
        ▼
Langsung dijurnal
        ├─ lengkap      → jurnal otomatis (JO), langsung sah
        ├─ berubah      → jurnal lama dibalik (JB), jurnal baru dibuat
        └─ bermasalah   → masuk Perlu Dicek; pembayaran tetap berhasil
        │
        ▼
Kasir: Tutup Kasir, hitung uang fisik
        │
        ▼
Pemeriksaan malam 04.30 (atau tombol "Proses sekarang"): cocokkan semua transaksi, susulkan yang terlewat
        │
        ▼
Finance: selesaikan Perlu Dicek; catat setoran, pencairan, kas masuk/keluar
        │
        ▼
Admin: setujui kas masuk/keluar dan selisih kas → Tutup Bulan
```
Pemicu langsung: pembayaran di Billing, pelunasan di Piutang, Tambah Item, Edit Invoice, konfirmasi pengembalian, retur
disetujui, Batal Retur, Batal Bayar, dan pindah tanggal transaksi/retur.
Sesi paket dijurnal saat kunjungannya diproses di Billing; yang tidak lewat Billing diambil pemeriksaan malam.

Pembayaran selalu lebih penting dari jurnal: jurnal dibuat setelah pembayaran tersimpan, dan kegagalannya tidak pernah
membatalkan pembayaran atau tampil ke kasir.

## Jurnal yang dibuat
Setiap penjualan masuk ke piutang dulu, lalu pembayaran menguranginya. Dengan begitu sisa piutang tiap invoice selalu
bisa dihitung dari buku.

| Kejadian | Debit | Kredit |
|---|---|---|
| Penjualan | Piutang Pasien, atau Piutang Asuransi bila metodenya asuransi; Potongan Penjualan | Pendapatan per jenis (harga sebelum diskon); PPN Keluaran bila ada |
| Paket terjual, sesi belum dijalani | Pendapatan Tindakan (bagian sesi yang belum dijalani) | Pendapatan Paket Diterima di Muka |
| Sesi paket dijalani | Pendapatan Paket Diterima di Muka | Pendapatan Tindakan (seharga satu sesi) |
| Pembayaran tunai/transfer | Kas/bank sesuai pemetaan | Piutang invoice itu |
| Pembayaran EDC, QRIS, marketplace | Dana belum cair | Piutang invoice itu |
| Pelunasan piutang/asuransi | Kas/bank tujuan | Piutang asal (pasien atau asuransi) |
| Retur disetujui | Retur Penjualan; untuk paket, sisa Diterima di Muka dihabiskan dulu | Piutang invoice itu |
| Uang retur/kelebihan bayar dikembalikan | Piutang invoice itu | Kas/bank |
| Selisih hitung kas | Kurang: Selisih Kas. Lebih: Kas | Kurang: Kas. Lebih: Selisih Kas |
| Uang masuk ke rekening badan usaha lain | Di penjual: Piutang Antar Perusahaan. Di pemilik rekening: Kas/bank | Di penjual: Piutang pasien. Di pemilik rekening: Hutang Antar Perusahaan |

Aturan:
- **Tanggal** sama dengan Laporan Omset dan laporan kas, termasuk batas jam klinik (Skin & Beauty 03.00). Omset laporan =
  pendapatan − potongan + PPN + paket yang ditangguhkan di buku.
- **Unit** dari klinik kunjungan; badan usaha dari unitnya.
- **Jenis pendapatan** sama dengan Laporan Omset: tindakan, obat & produk, konsultasi, laboratorium, lain (administrasi,
  ongkir). Pembulatan ke atas (paling banyak Rp 1) masuk pendapatan lain.
- **Paket beberapa kunjungan** diakui per sesi, pada tanggal sesi dijalani (keputusan 2026-12-30, menggantikan "diakui saat
  dibeli"). Harga satu sesi = harga paket setelah semua diskon ÷ jumlah sesi; sesi terakhir menerima sisa pembulatan.
  Sesi pertama biasanya di hari pembelian, jadi langsung diakui. Sesi yang dibatalkan dikembalikan ke Diterima di Muka.
  Unitnya klinik yang menjual paket. Laporan Omset tidak berubah: tetap mencatat paket penuh saat dibeli.
- **Kembalian** digabung dengan pembayarannya; yang dicatat uang bersihnya.
- **Akun piutang** diambil dari jurnal penjualannya, bukan dari metode bayar invoice yang bisa berganti.
- **PPN** yang tertagih selalu ke PPN Keluaran. Bila badan usahanya non-PKP, invoice itu juga ditandai di Perlu Dicek.
- Jurnal otomatis tidak lewat persetujuan, karena transaksinya sudah melewati kasir/Finance/Admin. Pembuatnya "Sistem", tidak
  bisa diubah atau dibalik tangan; koreksinya di transaksi asal.
- **HPP** belum dijurnal (Tahap 3), jadi laba belum lengkap.

## Kalau transaksi berubah
- Bulan masih terbuka: jurnal lama dibalik pada tanggalnya, jurnal baru dibuat pada tanggal transaksi.
- Bulan sudah ditutup: bulan itu tidak berubah. Pembalik dan jurnal barunya bertanggal hari proses, dan tampil di Perlu Dicek.
- Jurnal dan pembaliknya menyebut nomor invoice, dan nama pengubah serta alasannya bila ada di riwayat invoice.

## Transaksi sebelum tanggal mulai
- Penjualan lama tidak dijurnal. Pelunasan dan retur yang terjadi setelah tanggal mulai tetap dijurnal.
- **Paket Awal:** sesi paket yang belum dijalani pada tanggal mulai, dihitung sistem dan dibandingkan dengan Saldo Awal 2210.
- **Piutang Awal:** daftar invoice yang belum lunas pada tanggal mulai, dihitung sistem. Finance memeriksa dan bisa
  mengganti pasien/asuransi; totalnya dibandingkan dengan Saldo Awal 1201 dan 1202.
- Invoice lama yang di-Batal Bayar lalu dibayar ulang akan tampak sebagai penjualan baru, jadi masuk Perlu Dicek.

## Halaman
**1. Kas & Bank** (`/akuntansi/kas`, Admin + Finance)
```
[Badan usaha ▾]                        Terakhir diperiksa 04.30  [Proses sekarang]
Kas Kasir Premiere    5.250.000    BCA PCM   245.300.000    EDC & QRIS belum cair   8.400.000

[Kas Masuk] [Kas Keluar] [Setor / Transfer] [Pencairan]

Tanggal   Nomor                Keterangan                     Masuk       Keluar        Saldo
05 Jan    JO/PCM/2027/01/0012  Bayar INV-20270105-…         450.000                 5.250.000
05 Jan    KT/PCM/2027/01/0002  Setor ke BCA PCM                        3.000.000    2.250.000
```
- *Kas Masuk / Kas Keluar*: akun lawan, unit, keterangan, foto bukti. Finance mengajukan, Admin menyetujui (bisa
  beberapa sekaligus). Nomor KM / KK.
- *Setor / Transfer*: antar kas/rekening, juga antar badan usaha. Langsung sah, nomor KT.
- *Pencairan*: centang hari/metode yang cair, isi uang yang diterima; selisihnya menjadi Potongan EDC & Marketplace.
  Langsung sah.
- Setor/Transfer dan Pencairan yang salah dibalik oleh Admin.
- Saldo minus tidak dicegah, tetapi ditandai.

**2. Tutup Kasir** (`/akuntansi/tutup-kasir`, Kasir + Finance + Admin)
```
Tutup Kasir Premiere, 5 Januari 2027
100.000 × [ 42 ]   50.000 × [ 17 ]   20.000 × [ 6 ] …        Jumlah uang fisik  5.215.000
Catatan [                                              ]     [Simpan]
        setelah disimpan → Menurut buku 5.250.000, selisih −35.000 → Menunggu
```
- Kasir mengisi uang fisik **sebelum** melihat saldo buku, supaya hitungannya jujur. Saldo buku diambil saat disimpan.
- Cocok: langsung selesai. Selisih: kasir menulis penjelasan, Admin menyetujui, lalu dijurnal ke Selisih Kas.
- Bisa dihitung ulang sampai disetujui. Kas Keluar yang masih menunggu ditampilkan, karena itu penyebab selisih yang umum.
- Kasir hanya melihat laci kliniknya; tidak ada akses ke halaman akuntansi lain.
- Hari dengan penerimaan tunai tanpa Tutup Kasir muncul di Perlu Dicek.

**3. Perlu Dicek** (`/akuntansi/perlu-dicek`, jumlahnya tampil di menu)
- Di atas: per hari dan klinik, omset serta uang masuk menurut laporan dibanding menurut buku. Harus sama.
- Di bawah: daftar masalah dengan penjelasan dan tombol ke tempat memperbaikinya. Hilang sendiri setelah beres.
- Yang menahan jurnal: klinik tanpa unit, metode bayar belum dipetakan, total invoice tidak cocok dengan itemnya, baris
  kas tanpa invoice, invoice lama dibayar ulang.
- Yang hanya diingatkan: piutang di buku beda dengan halaman Piutang, uang di invoice beda dengan baris kasnya, pembayaran
  piutang tanpa invoice, kelebihan bayar belum dikembalikan, perubahan di bulan tertutup, PPN pada non-PKP, dana belum
  cair lebih dari 7 hari, hari tanpa Tutup Kasir, paket yang tidak dipakai lebih dari 12 bulan.
- Admin bisa menandai peringatan "Diterima" dengan alasan. Yang menahan jurnal tidak bisa dilewati.

**4. Perubahan halaman Tahap 1**
- Jurnal: jurnal otomatis punya tautan ke invoice/returnya. Pasangan jurnal otomatis yang batal dan pembaliknya
  disembunyikan, dengan pilihan untuk menampilkannya.
- Pengaturan: Pemetaan boleh memilih rekening badan usaha lain, dengan penanda. Tab baru *Piutang & Paket Awal*.
  Akun baru: 1206 EDC & QRIS Belum Cair, 2210 Pendapatan Paket Diterima di Muka, 6115 Selisih Kas.
- Tutup Bulan ditolak bila bulan itu belum selesai diproses atau masih ada masalah yang menahan jurnal.

## Uang yang belum otomatis
Pembayaran pemasok dan pengajuan dana (Tahap 3), gaji dan kos (Tahap 5) belum dijurnal. Sampai saat itu Finance
mencatatnya lewat Kas Keluar/Masuk supaya saldo bank benar. Tahap berikutnya memakai tanggal "otomatis sejak", supaya yang
sudah dicatat tangan tidak terhitung dua kali.

## Perubahan database (perlu izin)
Satu migration. Tidak ada tabel klinik atau billing yang diubah.

| Tabel | Perubahan |
|---|---|
| `akuntansi_jurnal` | + `sumber_aktif` (unik, boleh kosong: satu transaksi hanya punya satu jurnal berlaku), + `sidik` (penanda isi, untuk tahu transaksinya berubah), + `lampiran` (foto bukti) |
| `akuntansi_cek` (baru) | daftar Perlu Dicek: badan usaha, jenis, sumber, pesan, menahan/tidak, selesai pada, diterima oleh + alasan |
| `akuntansi_rincian_awal` (baru) | rincian saldo awal: badan usaha, jenis (piutang/paket), invoice atau paket, akun, nilai |
| `akuntansi_tutup_kasir` (baru) | kas, tanggal, pecahan, uang fisik, saldo buku, catatan, dihitung oleh, status, disetujui oleh, jurnal |
| `akuntansi_proses` (baru) | tiap kali proses jalan: mulai, selesai, jumlah jurnal, galat |

## Catatan teknis (keputusan pembuat)
- Perintah `akuntansi:proses` (satu proses pada satu waktu) dan `akuntansi:proses --coba` yang hanya melaporkan tanpa
  menulis. `--coba` dijalankan di production dulu untuk melihat masalah data sebelum dipakai.
- Pemicu langsung dan proses malam memakai satu perhitungan yang sama. Pemicu hanya menyebut invoice mana yang berubah dan
  dipanggil setelah transaksi database pembayaran selesai (after commit), dengan galat ditangkap dan dicatat.
- Tiap invoice diproses dalam transaksi database sendiri; satu yang gagal tidak menghentikan lainnya.
- Tambahan waktu saat menekan Bayar diukur sebelum dan sesudah; hasilnya dilaporkan.
- Semua jurnal tetap lewat `JurnalService`. Aturan omset, kategori, dan batas jam memakai `App\Support\Dashboard\Revenue`.
- Production perlu satu tugas Windows Task Scheduler (`php artisan schedule:run`). Tanpa itu, tombol "Proses sekarang" tetap bisa.
- Tes: paket (sesi pertama, sesi lanjutan, batal sesi, diskon, retur sebagian terpakai, paket lama), tutup kasir (cocok,
  kurang, lebih, hitung ulang), tunai + kembalian, bayar sebagian, asuransi lalu lunas, retur sebelum/sesudah lunas, batal retur, batal bayar lalu
  bayar ulang, edit invoice, tambah item, pindah tanggal, bulan tertutup, lintas badan usaha, batas jam 03.00, jurnal gagal
  tetapi pembayaran tetap tersimpan, dua kasir membayar bersamaan, proses malam setelah jurnal langsung (tidak ada jurnal
  kembar), dan total harian sama dengan Laporan Omset.

## Selesai bila
Di lokal, semua kejadian di atas dicoba lewat halaman aslinya dan jurnalnya langsung ada; omset, uang masuk, dan sisa
piutang di buku sama dengan laporannya; dan menjalankan proses malam setelahnya tidak mengubah apa pun.

## Tidak termasuk
HPP dan stok, pemasok, pengajuan dana, gaji, kos, laporan keuangan, rekonsiliasi mutasi bank,
penghapusan piutang tak tertagih, deposit pasien.

Paket hangus (sisa sesi diakui sebagai pendapatan) menunggu aturan masa berlaku paket; sampai ada, sisanya tetap kewajiban.

## Evaluasi terhadap praktik umum
| Praktik | Keadaan setelah Tahap 2 |
|---|---|
| Akrual, pendapatan diakui saat jasa diberikan | Terpenuhi, termasuk paket per sesi |
| Jurnal sah tidak diubah, koreksi lewat pembalik, ada riwayat | Terpenuhi |
| Rincian cocok dengan buku besar | Terpenuhi untuk piutang, paket, kas; hutang dan stok di Tahap 3 |
| Akun perantara untuk uang belum cair | Terpenuhi |
| Hitung kas harian | Terpenuhi lewat Tutup Kasir |
| Pembuat dan penyetuju orang berbeda | Sebagian: Admin masih bisa menyetujui buatannya sendiri |
| HPP dicatat bersama penjualannya | Belum, Tahap 3 |
| Rekonsiliasi dengan mutasi bank, cadangan piutang tak tertagih | Belum, Tahap 6 |
