# Akuntansi Tahap 1 Implementation Plan

> Dikerjakan langsung di sesi ini (superpowers:executing-plans). Tidak ada commit: pemilik yang commit.

**Goal:** pembukuan per badan usaha: akun, pemetaan, jurnal bernomor, saldo awal, periode.
**Architecture:** 9 tabel `akuntansi_*`; aturan ada di `App\Services\Akuntansi\*`, controller tipis; semua penolakan = `ValidationException` (422).
**Tech Stack:** Laravel 11, Yajra DataTables, Blade + Dastone, PHPUnit.
**Spec:** docs/superpowers/specs/2026-12-30-akuntansi-tahap-1-fondasi-design.md

## Global Constraints
- Tidak mengubah tabel lama. Migration hanya dijalankan di lokal.
- Uang dibandingkan dalam sen (int), tanpa toleransi. Nomor `JENIS/KODE/TAHUN/BULAN/0001`.
- Tes: `XDEBUG_MODE=off`, tanpa cache config/route, dalam transaksi yang dibatalkan.
- Tanpa CDN, tombol standar Dastone, aksi terlihat langsung.

## Review Focus
1. Akun dinonaktifkan setelah jurnal diajukan → persetujuan ditolak dengan nama akunnya.
2. Jurnal lama dibalik padahal akunnya sudah nonaktif → tetap bisa dibalik.
3. Nominal dengan sen / lebih dari 2 desimal → sen dihitung tepat, 3 desimal ditolak.
4. Kas/bank yang masih dipakai pemetaan dinonaktifkan atau dihapus → ditolak.
5. Tanggal mulai / kode badan usaha diubah saat sudah ada jurnal (termasuk draf) → ditolak.

## Tasks
- [x] **1. Skema, model, daftar tetap.** Migration `2026_12_30_000001_create_akuntansi_tables`; model `App\Models\Akuntansi\{BadanUsaha,Unit,Akun,KasBank,Pemetaan,Periode,Jurnal,JurnalBaris,Riwayat}`; `App\Support\Akuntansi\{KategoriAkun,KunciPemetaan,AkunStandar}`.
- [x] **2. Akun & pengaturan.** `AkunService::{pasangStandar,simpan,hapus}`, `PengaturanService::{simpanBadanUsaha,hapusBadanUsaha,simpanUnit,hapusUnit,simpanKasBank,hapusKasBank,persiapan}`. Tes: PengaturanTest.
- [x] **3. Periode & jurnal.** `PeriodeService::{untuk,tutup,buka}`, `JurnalService::{simpan,ajukan,setujui,tolak,hapus,balik}`. Tes: JurnalTest, PeriodeTest.
- [x] **4. Pemetaan & saldo awal.** `PemetaanService::{cari,simpan}`, `SaldoAwalService::{isi,simpan}`. Tes: PemetaanTest, SaldoAwalTest.
- [x] **5. Rute, controller, hak akses.** `routes/web/akuntansi.php`, pengalihan `/finance/akun` dan `/finance/jurnal`. Tes: AksesTest.
- [x] **6. Halaman & menu.** Pengaturan (5 tab), Daftar Akun, Jurnal; grup menu Akuntansi; kode lama dihapus.
- [x] **7. Cek di browser, Informasi Update, memori.**
