<p class="mb-3"><strong>Sejak update 12/10 sistem berubah cukup banyak. Mohon dibaca bagian yang sesuai dengan pekerjaan Anda.</strong></p>
<ul>
  <li><b>Umum &amp; Tampilan :</b>
    <ul>
      <li><b>Riwayat Update</b>: semua update tercatat di tombol <b>ⓘ</b> di topbar, update lama bisa dibuka kembali</li>
      <li>Muncul pemberitahuan jika Anda sudah ter-logout (sesi habis, logout di tab / perangkat lain, akun dinonaktifkan), sehingga data tidak hilang saat disimpan</li>
      <li><b>Profil Saya</b>: data diri, dokumen dan kontrak dalam satu halaman; ganti password lewat pop-up di topbar</li>
      <li>Pesan kesalahan isian form sekarang berbahasa Indonesia</li>
      <li>Dashboard: widget <b>Kepuasan Pasien</b>, <b>Omset Marketing</b>, dan hari praktek / libur dokter &amp; klinik (klik untuk melihat tanggalnya)</li>
      <li>Widget Kasir "Uang masuk hari ini" dihitung dari kas yang benar-benar diterima, dengan rincian cara bayar</li>
    </ul>
  </li>
  <li><b>Pendaftaran &amp; Pasien :</b>
    <ul>
      <li><b>Pasien cepat</b> untuk beli produk: cukup nama + jenis kelamin. Untuk konsultasi, slimming, vaksin, MCU dan lab, data tanggal lahir / alamat / No HP wajib dilengkapi dulu</li>
      <li>Dokter bisa praktek dengan lebih dari satu spesialisasi per klinik; spesialisasi dipilih saat mendaftar</li>
      <li>Jenis kunjungan dibatasi sesuai layanan tiap klinik (<i>Admin &gt; Klinik Setting &gt; Layanan</i>)</li>
      <li>Halaman kunjungan baru: <b>Vaksin</b> (hasil skrining vaksin) dan <b>MCU</b></li>
      <li>Data wilayah (provinsi s/d kelurahan) diperbarui ke data Kemendagri 2025</li>
    </ul>
  </li>
  <li><b>Rawat Jalan &amp; Alur Pelayanan :</b>
    <ul>
      <li><b>Tahap Pelayanan</b> tampil sama di Rawat Jalan, Billing dan E-Resep: Terdaftar → Menunggu Dokter → Diperiksa Dokter → Menjalani Tindakan → Menunggu Farmasi → Menunggu Kasir → Menunggu Hasil Lab → Selesai</li>
      <li>Tahap yang menunggu lebih dari 30 menit ditandai merah; klik pasien untuk melihat timeline dan tagihannya</li>
      <li>Tombol <b>Masuk</b> mencatat jam pasien masuk ruang dokter; jam mulai dilayani tercatat otomatis saat perawat membuka asesmen</li>
      <li>Lab dan surat tampil sebagai chip di kolom Status; tampilan Rawat Jalan lebih ringan dan cepat</li>
      <li>Popup suara notifikasi hanya muncul jika browser memblokir suara</li>
    </ul>
  </li>
  <li><b>Dokter, Asesmen &amp; Tindakan :</b>
    <ul>
      <li><b>Odontogram</b> standar di asesmen gigi, lengkap dengan riwayatnya; diagnosa ICD-10 wajib kode yang valid (untuk SatuSehat)</li>
      <li>Biaya konsultasi dipilih sesuai spesialisasi; pemeriksaan <b>radiologi tambahan</b> (mis. USG) cukup dicentang di pop-up konsultasi dan langsung masuk tagihan</li>
      <li>Halaman baru <b>Master Radiologi</b></li>
      <li><b>Inform consent</b> diambil dari master Tindakan (teks paket, lalu teks kategori, lalu teks umum)</li>
      <li><b>SPK Tindakan</b> diisi di akhir shift: siapa dokter / petugas yang mengerjakan tiap tindakan, per kunjungan</li>
      <li><b>Slimming</b>: perhitungan sama dengan sheet klinik, target BB, progress &amp; grafik, kuota RF / inject per paket, tab Suplemen &amp; Edukasi, Laporan Slimming dan cetak Rapor</li>
    </ul>
  </li>
  <li><b>E-Resep &amp; Farmasi :</b>
    <ul>
      <li>Definisi harga diubah: <b>HNA</b> = harga beli + ongkir (tanpa PPN), <b>HPP</b> = HNA + PPN. HPP dipakai sebagai modal untuk margin. Faktur pembelian punya kolom <b>ongkir</b></li>
      <li>E-Resep menampilkan "<b>+N gudang lain</b>" jika stok apotek kosong tapi ada di gudang lain; dokter bisa klik <b>Minta Farmasi Transfer</b></li>
      <li>Halaman baru <b>Saran Isi Ulang Apotek</b>: kebutuhan obat dari pasien yang sudah terdaftar beberapa hari ke depan, langsung dibuat transfer</li>
      <li><b>Update Harga Pemasok</b>: naik massal (% / Rp) atau upload Excel, dengan riwayat harga beli dan riwayat HNA / HPP; obat yang margin-nya turun bisa langsung diajukan harga jual baru</li>
      <li><b>Hak akses Mutasi Stok</b> per role dan gudang (siapa boleh minta / menyetujui)</li>
      <li><b>Stok Opname</b>: item yang belum dihitung tidak lagi otomatis jadi 0, satu opname aktif per gudang, opname bisa <b>Dibatalkan</b>, upload hasil hitung dari Excel, dan penjualan selama opname tidak tertimpa</li>
      <li><b>Pembayaran Inkaso</b>: retur yang sudah disetujui otomatis memotong tagihan</li>
    </ul>
  </li>
  <li><b>Kasir &amp; Billing :</b>
    <ul>
      <li>Satu kunjungan = satu invoice. Setelah dibayar (lunas / piutang) tagihan terkunci: resep tidak bisa diubah, kunjungan tidak bisa dibatalkan / dihapus</li>
      <li>Total tagihan selalu dihitung ulang oleh sistem, pembayaran tidak bisa dobel</li>
      <li>Admin: <b>Edit Invoice</b> (harga / diskon, dengan alasan dan riwayat), <b>Batal Bayar</b>, <b>Batal Retur</b>, <b>Tambah Item Setelah Lunas</b> (menu "Lainnya")</li>
      <li><b>Layar Pelanggan</b>: tablet di kasir menampilkan tagihan ke pasien + survei kepuasan emoji; ada switch "Bagikan ke pasien". Laporan <b>Kepuasan Pasien</b> di menu CRM</li>
      <li>Omset dihitung dari tanggal transaksi invoice; kontak dan rekening bank per klinik tampil di footer invoice</li>
      <li>Tampilan Billing lebih rapi dan responsif</li>
      <li>Nota dan invoice menampilkan <b>kode promo</b> yang dipakai pasien beserta jumlah hematnya</li>
      <li>Perbaikan <b>hapus item di Billing</b>: obat dan racikan yang dihapus sekarang benar-benar hilang dari tagihan; <b>Restore</b> hanya mengembalikan item dari penghapusan terakhir; menghapus pembelian paket juga menghapus sisa sesinya</li>
      <li><b>Terima Pembayaran</b> piutang: jumlah otomatis memakai titik ribuan. Pesan stok kurang menyebutkan obat, gudang, jumlah yang dibutuhkan dan yang tersedia, termasuk racikan</li>
    </ul>
  </li>
  <li><b>Paket Tindakan :</b>
    <ul>
      <li>Halaman <b>Hitung Harga Paket</b>: modal bahan, alat dan jasa menjadi harga saran</li>
      <li><b>Jasa Medis</b>: tarif per tindakan untuk dokter &amp; petugas, rekap per periode + export Excel (Admin / Finance / HRD)</li>
    </ul>
  </li>
  <li><b>Marketing :</b>
    <ul>
      <li><b>Content Plan</b> baru: papan kartu, alur Terjadwal → Produksi → Review → Siap Publish → Published, Tugas Saya, konten rutin, pencarian (Ctrl+K)</li>
      <li><b>Request Desain</b>: siapa pun bisa mengajukan desain / cetak, Marketing menyetujui, ada versi dan riwayat</li>
      <li><b>Analisa Konten</b> dari insight Instagram: views, reach, followers per klinik, jam posting terbaik</li>
      <li><b>Hari Penting</b>: kategori, brand, berulang tiap tahun, pengingat H-x; tampil di Content Plan</li>
      <li>Menu baru <b>Marketing</b> berisi <b>Timeline &amp; Program</b>, <b>Campaign</b>, <b>Event</b> dan <b>Promo</b> (Promo sebelumnya di Penjualan, Events sebelumnya menu sendiri). Semuanya sekarang <b>tab dalam satu halaman</b>: pindah tab tanpa memuat ulang, tahun dan unit yang dipilih ikut terbawa. Semua tab memakai susunan yang sama: filter tahun, unit dan status di atas, lalu tabel dengan kolom unit, nama, periode dan status. Daftar tampil per tahun, klik panah untuk tahun lain. Tab <b>Campaign</b> menampilkan campaign dari semua program, dan <b>+ Campaign</b> bisa langsung dari sana (pilih programnya). Menu <b>Belova Mengaji</b> dan <b>Lebaran</b> dihapus karena tidak dipakai lagi</li>
      <li><b>Timeline</b> (dulu Rencana Tahunan) dan <b>Program Kerja</b> jadi satu halaman di <b>Marketing › Timeline &amp; Program</b>, pindah tab tanpa memuat ulang. Timeline 12 bulan berisi hari penting, musim, promo, event dan program</li>
      <li>Tampilan <b>Timeline</b> lebih bersih: nama baris cukup di kolom kiri dengan jumlah itemnya, keterangan warna unit di bawah timeline, dan pilihan baris yang ditampilkan ada di tombol <b>Semua baris</b></li>
      <li><b>Program Kerja</b> per klinik dengan <b>periode bulan</b> (mis. Jan – Des 2026 atau Nov 2026 – Feb 2027) dan tabel <b>Tujuan &amp; Target / KPI</b>: tiap baris pilih tujuan, lalu KPI yang sesuai tujuan itu (mis. Akuisisi → pasien baru, leads; Awareness → followers, reach) dan angka targetnya; KPI <b>Omset</b> (tujuan Penjualan / omset) bisa dihitung dari semua item invoice atau satu kategori item saja (Konsultasi, Tindakan medis, Vaksin, Slimming, Laboratorium, Obat &amp; produk, Obat, Produk), dikurangi retur; Tujuan &amp; KPI baru bisa diisi setelah unit dipilih; capaian dihitung selama periode program; ada <b>plafon anggaran</b> (opsional, peringatan kalau terlewati); disetujui Manager</li>
      <li><b>Campaign</b> di dalam program: periode sendiri di dalam tahun program. Event, promo dan konten ditambahkan dari <b>halaman campaign</b> lewat tombol <b>+ Event</b>, <b>+ Promo</b>, <b>+ Konten</b> (pilih yang sudah ada atau buat baru), lengkap dengan biaya dan ukuran kegiatan (opsional, mis. pasien event, item promo terjual, reach konten); tombol Ubah / Lepas per baris; tidak perlu approval ulang</li>
      <li><b>Target hanya ada di program</b>. Campaign bisa mencatat <b>Rencana kontribusi</b> (opsional), yaitu bagian target program yang diharapkan dari campaign itu. Ukuran kegiatan event, promo dan konten tidak dijumlahkan ke target program</li>
      <li>Content Plan bisa dipilihkan <b>Campaign</b> dari klinik konten itu (kosongkan kalau bukan bagian dari campaign); campaign tampil sebagai baris sendiri di Timeline</li>
      <li>Halaman campaign dirapikan jadi tab <b>Event, promo &amp; konten</b>, <b>Biaya</b> (semua biaya dalam satu tabel dengan total) dan <b>Info</b> (proposal, rencana kontribusi, riwayat)</li>
      <li>Tombol, tab dan jendela di Program Kerja, Timeline, Promo, Content Plan, Request Desain dan Hari Penting memakai <b>gaya yang sama</b> dengan halaman lain di aplikasi</li>
      <li>Tampilan Program Kerja dirapikan: daftar program berupa <b>tabel</b> (logo unit, tujuan utama, periode &amp; sisa hari, status berupa badge, capaian program yang berjalan dengan garis penanda waktu berjalan, nama campaign dengan ikon status yang bisa diklik, tombol Detail / Edit; klik angka Anggaran untuk langsung ke rinciannya) dengan filter tahun, status &amp; unit di satu bagian; rincian program dan tiap campaign di <b>halaman sendiri</b> selebar layar</li>
      <li>Form program dan campaign kini <b>satu halaman</b> yang ringkas (unit dipilih lewat logo, pilihan bisa dicari). <b>Proposal</b> sekarang diunggah per <b>campaign</b> (di form campaign atau halaman campaign), bukan di program</li>
      <li><b>Menambah campaign, event dan promo</b> cukup dari halaman program (tab Campaign): <b>+ Campaign</b> dibuka sebagai jendela kecil, dan tiap baris campaign punya tombol <b>+ Event</b> dan <b>+ Promo</b>. Ada <b>Simpan &amp; tambah lagi</b>, kode referral event terisi otomatis dari namanya</li>
      <li>Halaman <b>Events</b> dan <b>Promo</b> menampilkan <b>campaign</b> tiap event / promo, dan memberi peringatan sebelum menghapus yang masih dipakai campaign. Promo yang belum punya item diskon ditandai di campaign dengan link <b>Isi item diskon</b></li>
      <li>Pencatatan dipisah jadi tombol yang jelas: <b>Catat capaian</b> (target yang diisi manual), <b>Catat biaya terpakai</b>, dan <b>Tulis evaluasi</b>. <b>Selesaikan</b> program / campaign wajib menulis catatan evaluasi; ringkasan target vs capaian dan anggaran vs terpakai ikut tersimpan otomatis. Campaign yang belum selesai ikut ditutup bersama programnya setelah dikonfirmasi</li>
      <li>Alur Program Kerja lebih singkat: tombol <b>Kembali &amp; ajukan program</b> di halaman campaign, campaign yang tanggalnya sudah tiba <b>ikut dimulai</b> bersama program, dan <b>Catat biaya terpakai</b> untuk semua campaign cukup dari satu form di tab Anggaran</li>
      <li>Program / campaign yang menunggu Anda tampil di <b>lonceng</b> topbar, langsung membuka daftar dengan filter <b>Perlu tindakan</b>; Manager melihat target, campaign dan anggaran <b>dalam satu tampilan</b> sebelum menyetujui</li>
      <li><b>Kode promo &amp; e-voucher</b>: di menu Promo pilih <b>Pakai kode</b>, tentukan jumlah kode, unggah gambar voucher, lalu <b>Cetak semua</b> atau unduh per kode. Kasir memasukkan kodenya di billing (<b>Kode Promo</b>): hanya item yang ada di daftar promo yang terpotong, dan muncul peringatan bila itemnya tidak ada di billing. Kode ditolak bila lewat masa berlaku. Ada dua jenis kode: <b>Sekali pakai</b> (satu kode untuk satu kunjungan, cocok untuk voucher cetak) dan <b>Bersama</b> (satu kode mis. GLOW50 untuk banyak pasien dengan kuota, 1 kali per pasien, cocok untuk Instagram / WA)</li>
      <li><b>Hasil per kode</b>: tombol <b>Kode</b> di menu Promo menampilkan pemakaian, pasien baru, total potongan dan omset tiap kode, sehingga hasil kode Instagram dan WhatsApp bisa dibandingkan. Omset promo sekarang sudah dikurangi retur</li>
      <li>Promo dan kode promo hanya bisa dibuat, diubah, dihapus dan dicetak oleh <b>Marketing</b> dan <b>Admin</b>. Role lain hanya melihat; <b>Manager</b> sekarang punya menu Promo</li>
      <li>Perbaikan <b>diskon promo di billing</b>: promo obat sekarang benar-benar memotong harga (dari harga jual), diskon tidak lagi dobel saat beberapa tindakan yang sama diedit, dan promo khusus event hanya berlaku untuk pasien event</li>
      <li>Halaman campaign menampilkan <b>omset event &amp; promo</b>, program punya tab <b>Hasil campaign</b> untuk membandingkan biaya dan omset, dan campaign bisa di-<b>Salin</b> ke tanggal lain</li>
      <li>Form lebih jelas: hanya isian yang salah yang ditandai, dan angka rupiah otomatis memakai titik ribuan saat diketik. Tabel tidak lagi melewati layar laptop, dan di HP tampil sebagai kartu</li>
      <li><b>Follow Up</b> per klinik; tab baru <b>Perlu Follow Up</b> (saran pasien yang perlu dihubungi) dan omset dari follow up yang berhasil</li>
      <li>Admin memetakan referral ke Marketing &amp; Sales</li>
      <li><b>Merchandise</b>: kode barang, Stok Masuk (pembelian / hibah) dengan pemasok, stok opname, foto, klinik pemilik, batal dengan alasan dan riwayat</li>
    </ul>
  </li>
  <li><b>HRD :</b>
    <ul>
      <li><b>Kontrak</b>: perpanjangan, koreksi, angkat tetap, cetak PKWT, peringatan batas 5 tahun PKWT, nonaktif terjadwal; <b>Kontrak Saya</b> di profil</li>
      <li>Pengajuan Libur / Tidak Masuk / Lembur dengan 2 atasan atau lebih: perlu persetujuan semua atasan, satu tolak = ditolak</li>
      <li>Slip gaji dokter per klinik; omset di slip gaji bisa ditarik langsung dari sistem. Cetak slip tidak lagi gagal kalau lampiran PDF-nya terkunci: slip tetap tercetak dengan catatan bahwa lampiran perlu dibuka terpisah</li>
      <li>Daily Journal: catatan lebih panjang dan tugas berulang (harian / hari kerja / mingguan / bulanan)</li>
    </ul>
  </li>
  <li><b>Kos BCL :</b>
    <ul>
      <li>Metode &amp; bukti bayar per transaksi, booking batal, pemeriksaan kamar saat check-in / check-out, catatan koreksi</li>
      <li><b>Router WiFi</b> di Pengaturan: akun hotspot penghuni terhubung ke MikroTik</li>
      <li>Nota sewa dicetak <b>landscape</b> (1 lembar A4), bisa disimpan sebagai <b>gambar</b> (tombol hijau di Transaksi Sewa), dan nota yang sudah lunas diberi cap <b>PAID</b></li>
    </ul>
  </li>
  <li><b>Admin :</b>
    <ul>
      <li><b>Kop &amp; logo surat</b> bisa diatur per klinik (<i>Klinik Setting</i>)</li>
      <li>Layanan, kontak &amp; rekening invoice per klinik di Klinik Setting</li>
      <li><b>Keamanan data</b>: semua alamat data pasien, obat dan absensi sekarang wajib login</li>
    </ul>
  </li>
</ul>
<strong>*Jika ada menu yang tidak ditemukan atau error, segera hubungi tim IT.</strong>
