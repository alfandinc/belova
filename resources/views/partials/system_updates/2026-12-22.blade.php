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
      <li><b>Rencana Tahunan</b> (menu Utama): timeline 12 bulan berisi hari penting, musim, promo, event, kegiatan klinik dan program</li>
      <li><b>Program Marketing</b> dengan target, kebutuhan dan proposal; disetujui Manager</li>
      <li><b>Follow Up</b> per klinik; tab baru <b>Perlu Follow Up</b> (saran pasien yang perlu dihubungi) dan omset dari follow up yang berhasil</li>
      <li>Admin memetakan referral ke Marketing &amp; Sales</li>
      <li><b>Merchandise</b>: kode barang, Stok Masuk (pembelian / hibah) dengan pemasok, stok opname, foto, klinik pemilik, batal dengan alasan dan riwayat</li>
    </ul>
  </li>
  <li><b>HRD :</b>
    <ul>
      <li><b>Kontrak</b>: perpanjangan, koreksi, angkat tetap, cetak PKWT, peringatan batas 5 tahun PKWT, nonaktif terjadwal; <b>Kontrak Saya</b> di profil</li>
      <li>Pengajuan Libur / Tidak Masuk / Lembur dengan 2 atasan atau lebih: perlu persetujuan semua atasan, satu tolak = ditolak</li>
      <li>Slip gaji dokter per klinik; omset di slip gaji bisa ditarik langsung dari sistem</li>
      <li>Daily Journal: catatan lebih panjang dan tugas berulang (harian / hari kerja / mingguan / bulanan)</li>
    </ul>
  </li>
  <li><b>Kos BCL :</b>
    <ul>
      <li>Metode &amp; bukti bayar per transaksi, booking batal, pemeriksaan kamar saat check-in / check-out, catatan koreksi</li>
      <li><b>Router WiFi</b> di Pengaturan: akun hotspot penghuni terhubung ke MikroTik</li>
    </ul>
  </li>
  <li><b>Admin :</b>
    <ul>
      <li><b>Kop &amp; logo surat</b> bisa diatur per klinik (<i>Klinik Setting</i>)</li>
      <li>Layanan, kontak &amp; rekening invoice per klinik di Klinik Setting</li>
    </ul>
  </li>
</ul>
<strong>*Jika ada menu yang tidak ditemukan atau error, segera hubungi tim IT.</strong>
