# Program Kerja: alur pengisian (target besar saja, item dari halaman campaign, closing + evaluasi)

Tanggal: 2026-12-22 · Disetujui user di percakapan ("oke coba seperti itu").

## Intent

Tim Marketing tidak paham alur pengisian sekarang. Mereka tidak tahu di mana menambah promo atau event ke campaign, apa arti tombol "Isi hasil", dan target yang dipecah per campaign atau per item tidak bisa diukur dengan jujur. Alur baru mengikuti urutan cara orang bekerja: buat program → tambah campaign dari program → tambah event / promo / konten dari campaign → catat yang terjadi → tutup dengan evaluasi.

## Keputusan user

1. **Hanya target besar di program**, tanpa pecahan ke campaign atau item. Item menampilkan hasil kegiatannya sendiri yang bisa diukur sistem (event: pasien dari event; promo: item terjual dan omset promo; konten: reach dan views). Target kegiatan per item tetap opsional, karena sudah ada.
2. Capaian program dihitung dari **periode program** (sudah begitu lewat `RealisasiScope::forProgram`), bukan jumlah capaian campaign. Layar menulis "dihitung dari periode program".
3. **Biaya naik dari bawah** (item → campaign → program). Program punya **plafon anggaran**, dan layar memberi peringatan kalau total melewati plafon.
4. Alur sampai **closing**: Catat capaian (target manual), Catat biaya terpakai, Tulis evaluasi. Campaign dan program ditutup dengan evaluasi.
5. Persetujuan: program di-ACC Manager. Campaign yang ditambahkan setelah program disetujui diajukan sendiri. Menambah atau mengubah event / promo / konten di campaign **tidak** perlu ACC ulang.

## Goals

- Halaman campaign: tombol **+ Event**, **+ Promo**, **+ Konten**. Jendelanya punya pilihan *Pilih yang sudah ada* atau *Buat baru* (event: kode, nama, tanggal, lokasi; promo: nama, periode). Di jendela yang sama diisi target kegiatan (opsional) dan biaya. Tiap baris punya tombol Ubah dan Lepas. "+ Konten → Buat baru" tetap membuka Content Plan dengan campaign terpilih.
- Form campaign hanya: Info → Biaya umum & ringkasan. Tidak ada lagi target campaign dan langkah pilih item.
- Tombol "Isi hasil" diganti tiga tombol di tempatnya masing-masing: **Catat capaian** (tab Target, hanya kalau ada target manual), **Catat biaya terpakai** (tab Anggaran / tabel biaya campaign), **Tulis evaluasi** (bagian Evaluasi).
- **Selesaikan** campaign atau program membuka jendela evaluasi. Ringkasan target vs capaian dan anggaran vs terpakai sudah terisi otomatis, dan evaluasi wajib diisi untuk menutup.
- Plafon anggaran: diisi di form program (langkah 3), ditampilkan di KPI Anggaran detail dan di kolom Anggaran daftar, merah kalau anggaran melewati plafon.

## Non-goals / anti-goals

- Tidak membuat pecahan target, atribusi baru, atau perhitungan otomatis baru.
- Tidak menghapus data lama. Target campaign lama tetap di tabel, hanya tidak ditampilkan atau dihitung lagi.
- Tidak membuat form promo lengkap (item diskon) di jendela campaign. Item promo tetap diatur di halaman Promo.

## Constraints

- Migration baru (`plafon_anggaran`) hanya dibuat setelah user mengizinkan.
- Layout marketing memakai Swal v9 (`r.isConfirmed || r.value`). Token tema gelap `--wf-*` / `--st-*` wajib dipakai.
- Setelah mengubah routes/web.php jalankan `php artisan route:cache`. Catat perubahan di topbar ⓘ (partials/system_updates/2026-12-22).
- User melakukan commit sendiri: tidak ada commit, dan kerja tetap di main.

## Approaches

- **Dipilih: target besar saja + item dari halaman campaign.** Pengisian paling ringan dan semua angka jujur.
- Ditolak: pecah target turun (A). Pecahan ke promo atau event tidak bisa diukur otomatis, jadi angkanya manual lalu tidak diisi.
- Ditolak: kontribusi per metrik (B). Rumit dijelaskan, dan promo tidak bisa diberi target pasien.

## Yang diserahkan ke builder

Bentuk detail jendela, teks bantuan, dan urutan kolom. Endpoint item baru berada di CampaignController, mengikuti aturan validasi item yang sudah ada (milik unit program, satu item untuk satu campaign aktif).

## Revisi (user, 2026-12-22)

- **Program cukup pakai tahun.** Form memakai pilihan Tahun; `tanggal_mulai`/`tanggal_selesai` diisi otomatis dengan 1 Jan – 31 Des (tanpa migration). Program lama yang disimpan ulang ikut jadi setahun penuh (tahun dari tanggal mulainya); disetujui user. Kalau ada campaign di luar tahun itu, simpan ditolak dengan pesan jelas. Kolom Periode di daftar program dihapus.
- **Tanpa stepper.** Form program dan form campaign masing-masing satu halaman dengan bagian-bagian. Stepper dihapus.
- Migration `plafon_anggaran` disetujui user.
