# Report Live TikTok / Shopee / Instagram (disetujui 2026-12-26)

**Tujuan:** tim sosmed mencatat hasil tiap sesi live dan melihat laporannya per bulan, per host dan per jam tayang.
**Tempat:** Sosmed & Desain › Live (`/marketing/live`). Marketing & Admin mengisi; Finance & Manager hanya melihat.

## Pendekatan
1. **Isi manual, isian = layar laporan TikTok (dipilih).** Berlaku untuk tiga platform, tanpa izin API.
2. Tarik lewat API: Instagram hanya membuka data selama siaran; TikTok Shop / Shopee perlu daftar aplikasi. Bisa ditambah nanti ke tabel yang sama.
3. Upload Excel dari TikTok: format unduhannya belum diketahui.

## Aturan
- Satu sesi (unit, host, topik, jam mulai–selesai, campaign opsional) punya satu hasil per platform.
- 14 angka diketik, urut seperti di TikTok; 4 dihitung: rasio ketuk tayang, GMV per jam, impresi per jam, GPM. Persentase lain diketik
  karena angka dasarnya tidak tampil di TikTok (penyebutnya bukan "tayangan" di layar).
- TikTok wajib: GMV, produk terjual, penonton, impresi, tayangan. Shopee & Instagram wajib: penonton. Kosong ≠ 0.
- Instagram tidak punya isian penjualan.
- Panah pembanding: rata-rata 10 live sebelumnya, unit dan platform yang sama.
- Jam live yang tayang di dua platform dihitung sekali. Bulan berjalan dibandingkan dengan tanggal yang sama bulan lalu.
- GMV hanya angka laporan: termasuk pesanan batal / refund dan tidak masuk Laporan Omset maupun capaian program.
- Campaign: tautan `marketing_program_links` jenis `live` (tanpa ukuran dan biaya sendiri), dipilih di form Live, tampil di halaman campaign.

## Database (diizinkan)
`marketing_live_sessions`, `marketing_live_results`. Tidak ada tabel lama yang diubah.

## Tidak termasuk
Tarik data otomatis, baris Live di Timeline, target live di program.
