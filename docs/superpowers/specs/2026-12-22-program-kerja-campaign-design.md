# Program Kerja → Campaign → Event / Promo / Konten — Desain

Tanggal: 2026-12-22 · Status: disetujui user (konsep), menunggu review dokumen

## Maksud & alasan

Manajemen ingin melihat, per klinik, **berapa biaya yang keluar dan seberapa jauh hasilnya terhadap target**, dari tingkat program sampai tiap event, promo dan konten. Modul "Program Marketing" yang ada sekarang datar (program → promo/event langsung) dan hanya 1 tujuan. Diubah menjadi susunan bertingkat:

```
PROGRAM KERJA (1 klinik, 1+ tujuan, target besar)
  └─ CAMPAIGN (periode sendiri di dalam periode program, target, anggaran)
       ├─ Event   (target + baris biaya)
       ├─ Promo   (target + baris biaya)
       └─ Konten  (target + baris biaya)
```

## Keputusan user

- Program **per klinik**, **bisa lebih dari 1 tujuan**.
- **Target besar** dipasang di program.
- Campaign punya target; **target campaign = akumulasi target event/promo/konten** di dalamnya; **total target campaign diakumulasi ke program**.
- Anggaran/biaya per item (event, promo, konten), naik ke campaign lalu program.
- Konten (Content Plan) terhubung ke campaign.
- Yang sudah terjadwal (campaign, dan item di dalamnya) **muncul di kalender timeline** (Rencana Tahunan).
- Target baru yang diminta: **retensi** dan **pembelian produk/obat** (selain omset, jumlah pasien yang sudah ada).
- Pendekatan A (kembangkan modul yang ada) dipilih.
- Usulan saya #1–#6 di bawah disetujui ("ok good, sementara begitu dulu").

## Tujuan / bukan tujuan

Tujuan
- Satu halaman per program: pohon Program → Campaign → item, tiap baris target vs realisasi dan anggaran vs realisasi biaya.
- Program menunjukkan seberapa jauh rencana campaign menutup target besar ("80% tertutup").
- Kalender menampilkan campaign.

Bukan tujuan (sekarang)
- Mencatat promo mana yang dipakai per invoice (keputusan user masih tertunda; omset promo tetap **perkiraan**).
- Program lintas klinik.
- Jurnal akuntansi untuk anggaran (modul Akuntansi ON HOLD).
- Kerjasama/kemitraan (masih ditunda).

Anti-tujuan
- Angka dobel: satu item terhitung di dua campaign, atau campaign tumpang tindih membuat realisasi program membengkak.
- Persentase (retensi) dijumlahkan.

## Pendekatan yang dipertimbangkan

| | Pendekatan | Untung / rugi |
|---|---|---|
| **A (dipilih)** | Kembangkan Program Marketing: ganti nama → Program Kerja, tujuan jamak, tambah tabel Campaign, link & target & kebutuhan diberi `campaign_id` | Approval, riwayat status, realisasi otomatis, lane Rencana Tahunan tetap terpakai. Data program lokal masih 0 → aman dirombak. |
| B | Kolom anggaran langsung di tabel event & promo | Biaya non-item (ads umum, cetak) tak punya tempat; promo di 2 campaign mencampur anggaran. |
| C | Modul baru terpisah | Dua menu mirip, semua dibangun ulang. |

## Desain

### 1. Program Kerja (ubah `marketing_programs`)
- Nama menu & judul: **Program Kerja** (route tetap `/marketing/program`, ikon & badge `program_action` tetap).
- `brand` tetap = 1 klinik.
- `tujuan` menjadi **daftar** (akuisisi / retensi / awareness / penjualan / lainnya). Nilai lama tunggal dibungkus jadi daftar 1 elemen.
- Target besar = baris target tanpa campaign (lihat §4).
- Anggaran program = jumlah semua baris biaya (campaign + biaya umum program).
- Approval & status sama seperti sekarang (draft → diajukan → disetujui/ditolak → berjalan → selesai/batal; edit field kunci setelah disetujui → kembali diajukan). Approver: Manager / Head Manager / Ceo. Viewer: role `VIEWER_ROLES` seperti sekarang.

### 2. Campaign (tabel baru `marketing_campaigns`)
- Kolom: program, nama, deskripsi singkat, tanggal mulai/selesai, PIC, status, approved_by/at, evaluasi, created/updated_by, timestamps, soft delete.
- Periode **wajib di dalam** periode program (validasi).
- Status sama dengan program. Riwayat ke `marketing_status_logs` (polymorphic, sudah ada).
- **Approval** (usulan #6): campaign yang dibuat sebelum program disetujui ikut disetujui bersama program. Campaign yang ditambahkan setelah program disetujui harus diajukan sendiri (karena menambah anggaran).
- Campaign batal: targetnya keluar dari akumulasi, biayanya keluar dari total anggaran.

### 3. Item campaign: Event, Promo, Konten
- Pakai `marketing_program_links`, tambah `campaign_id`; `linkable_type` jadi `event` / `promo` / `konten` (konten = `marketing_content_plans.id`).
- **Satu item hanya di satu campaign** (usulan #3) → unique (`linkable_type`, `linkable_id`). UI menolak/menunjukkan "sudah dipakai di campaign X".
- Content Plan: select "Program" di form diganti **"Campaign"** (dikelompokkan per program); menyimpan lewat tabel link. Kolom `marketing_content_plans.program_id` tidak dipakai lagi (dibiarkan; isi lama dipindah bila ada).
- Event & promo tetap dibuat di modulnya masing-masing; di campaign dipilih (dan tombol cepat "buat baru").
- Pilihan event dibatasi ke event klinik program itu (atau event tanpa klinik); konten ke konten yang brand-nya memuat klinik itu. *(keputusan saya)*

### 4. Target & akumulasi
Satu tabel `marketing_program_targets`, ditambah `campaign_id` (null = target besar program), `linkable_type/linkable_id` (null = target campaign sendiri), dan `tujuan` (label tujuan, opsional).

Aturan:
- **Akumulasi per metrik yang sama.** Target campaign untuk metrik M = target campaign sendiri untuk M + jumlah target item untuk M. Program menampilkan untuk tiap metrik: **target besar**, **total dari campaign**, **% tertutup**.
- Metrik persentase (retensi) **tidak dijumlahkan**: di baris akumulasi tampil "—".
- Pilihan metrik dibatasi per tingkat (usulan #4):
  - Event: pasien dari event, pasien baru (dari event).
  - Promo: item promo terjual, omset promo (perkiraan).
  - Konten: reach, views, likes (data insight IG yang sudah ada); konten terbit.
  - Campaign / program: semua metrik, termasuk omset klinik, pasien baru, kunjungan, retensi, pembelian produk/obat, metrik manual.
- **Realisasi** (usulan #2):
  - Item: dihitung untuk item itu saja (event → pasien event tsb; promo → invoice item promo selama periode promo ∩ campaign; konten → jumlah insight konten tsb).
  - Campaign: jumlah realisasi item untuk metrik item; metrik klinik (omset, pasien baru, kunjungan, retensi, produk) dihitung atas periode campaign.
  - Program: **dihitung langsung atas seluruh periode program** (bukan penjumlahan campaign) agar campaign tumpang tindih tidak dobel dan hasil di luar campaign ikut terhitung.

Metrik baru (otomatis, `ProgramRealisasi`):
- **Retensi (%)**: dari pasien yang berkunjung ke klinik ini dalam 12 bulan sebelum periode mulai, berapa % yang berkunjung lagi selama periode. *(definisi = keputusan saya; mudah diubah)*
- **Omset produk/obat (Rp)** dan **Jumlah produk/obat terjual**: invoice lunas klinik pada periode, item bertipe Obat / ResepFarmasi, dikurangi retur bila datanya ada.

### 5. Anggaran / biaya
`marketing_program_kebutuhan` ditambah `campaign_id` dan `linkable_type/linkable_id` (opsional).
- Baris dengan item → biaya item itu. Baris campaign tanpa item → biaya umum campaign (mis. ads). Baris tanpa campaign → biaya umum program.
- Tiap baris: rencana (qty × harga) dan realisasi (seperti sekarang).
- Total naik: item → campaign → program. Tampil rencana, realisasi, selisih.

### 6. Halaman Program Kerja
- Daftar program seperti sekarang (filter klinik, status, tahun).
- Detail program: kepala (klinik, tujuan, periode, status, tombol approval), kartu target (target besar / dari campaign / realisasi), lalu **pohon campaign** yang bisa dibuka-tutup; tiap campaign menampilkan item-itemnya dengan target, realisasi, anggaran, realisasi biaya.
- Mengikuti gaya halaman program yang sudah ada (modal melebar ke kanan, SweetAlert v9 di layout marketing, token dark mode).

### 7. Kalender (Rencana Tahunan)
- Lane baru **Campaign** di bawah lane Program: kotak per campaign sepanjang periodenya, warna = warna klinik (aturan warna yang sudah diputuskan: warna hanya untuk unit bisnis), status batal tidak tampil, klik → buka program dengan campaign terbuka.
- Event, promo, konten tetap di lane masing-masing; detail/tooltip menyebut nama campaign-nya.
- Hanya role viewer program yang melihat lane Program & Campaign (sama seperti sekarang).

## Batasan

- **Migration butuh izin user** sebelum dibuat/dijalankan. Prod mungkin belum menjalankan 2026_12_03_000003/000004; migration baru harus aman di kedua kondisi (pakai `hasTable`/`hasColumn`).
- Setelah edit `routes/web.php`: `php artisan route:cache`.
- Jangan matikan server :8000 milik user.
- Catat di Riwayat Informasi Update (SystemUpdates::RILIS).

## Diserahkan ke builder

- Bentuk penyimpanan `tujuan` jamak (JSON atau tabel kecil).
- Detail UI pemilihan item dan "buat baru" dari campaign.
- Caching hasil realisasi bila halaman lambat.
- Pemindahan data `content_plans.program_id` lama (bila ada) ke link.
