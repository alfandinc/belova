# Program Kerja — detail bersih + form stepper Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Detail Program Kerja full width dengan DataTables + ikon/logo, halaman campaign sendiri, dan form Program / Campaign sebagai halaman stepper.

**Architecture:** Semua halaman tetap Blade + jQuery yang mengambil JSON dari endpoint yang sudah ada. Halaman baru hanya route GET yang mengembalikan view (pola yang sama dengan `ProgramController::show`: request biasa → view, ajax/JSON → data). Stepper adalah satu komponen kecil bersama (partial CSS + JS) yang dipakai dua form.

**Tech Stack:** Laravel, Blade, jQuery, DataTables (sudah dimuat di `layouts.marketing.app`), Font Awesome, SweetAlert2, moment.

**Spec:** `docs/superpowers/specs/2026-12-22-program-kerja-stepper-design.md`

## Global Constraints
- Tanpa migration; payload POST/PUT ke endpoint JSON yang ada tidak berubah bentuknya.
- Teks UI berbahasa Indonesia, gaya sama dengan modul Marketing (`marketing.partials.workflow_styles`, `window.MkWf`).
- Dark theme: pakai token warna yang sudah ada (`var(--wf-*)`, `var(--st-*)`), jangan hex baru untuk teks/latar.
- Setelah mengubah `routes/web.php`: `php artisan route:cache`.
- Jangan matikan dev server user di :8000.

## Review Focus
1. Pindah langkah (Kembali/Lanjut) tidak menghapus isian langkah lain — termasuk item campaign yang sudah dicentang dan biaya per item.
2. Error validasi server (422) setelah Simpan membawa user ke langkah berisi field itu, bukan hanya toast.
3. Program/campaign yang sudah disetujui: catatan "akan dikirim ulang ke Manager" tetap tampil di form edit.
4. User tanpa hak kelola (`canManage=false`) membuka URL `/baru` atau `/edit` → 403, dan tidak melihat tombol yang menuju ke sana.
5. Program dengan 0 campaign / campaign dengan 0 item: tabel menampilkan pesan kosong yang jelas (DataTables `language.emptyTable`), bukan tabel rusak.

Tiap poin diuji di langkah verifikasi browser task pemiliknya.

---

### Task 1: Route + controller untuk halaman baru

**Files:**
- Modify: `routes/web.php` (grup `marketing.program.` dan `marketing.campaign.`)
- Modify: `app/Http/Controllers/Marketing/ProgramController.php`
- Modify: `app/Http/Controllers/Marketing/CampaignController.php`

**Interfaces:**
- Produces:
  - `ProgramController::viewData(): array` menjadi `public` (dipakai CampaignController).
  - `ProgramController::create()` → view `marketing.program.form` dengan `viewData() + ['programId' => null]`; 403 bila `!canManage()`.
  - `ProgramController::edit($id)` → view `marketing.program.form` dengan `programId = (int) $id`; 403 bila `!canManage()`; 404 bila tidak ada.
  - `CampaignController::show($program, $id)`: request non-ajax & non-JSON → view `marketing.program.campaign_show` dengan `viewData() + ['programId', 'campaignId']`; ajax tetap JSON seperti sekarang.
  - `CampaignController::create($program)` / `edit($program, $id)` → view `marketing.program.campaign_form` dengan `programId`, `campaignId` (null saat baru); 403 bila tidak boleh kelola.
  - Route names: `marketing.program.create` (GET `/baru`), `marketing.program.edit` (GET `/{id}/edit`), `marketing.campaign.create` (GET `/baru`), `marketing.campaign.edit` (GET `/{id}/edit`). `/baru` didaftarkan sebelum `/{id}`.

- [ ] **Step 1:** Tambahkan route & method di atas.
- [ ] **Step 2:** Buat view kosong sementara (`@extends('layouts.marketing.app')` + judul) untuk ketiga view agar route bisa dicek.
- [ ] **Step 3:** Verifikasi: `php artisan route:cache && php artisan route:list --name=marketing.program` dan `--name=marketing.campaign` → keempat route baru muncul; buka di browser (login lokal) → 200; user non-Marketing → 403.

### Task 2: Komponen stepper bersama

**Files:**
- Create: `resources/views/marketing/program/partials/stepper.blade.php` (CSS + JS dalam satu partial, di-include di `@push('styles')` dan `@push('scripts')` lewat dua section `@php($part)`; atau dua partial `stepper_css` / `stepper_js` — pilih dua partial)

**Interfaces:**
- Produces (JS global `window.PkStepper`):
  - Markup: `<div class="pk-stepper" id="..."><ol class="pk-steps">…<li data-step="1">Info</li>…</ol><section class="pk-step" data-step="1">…</section>…<footer class="pk-step-foot">[Batal] [Kembali] [Lanjut | Simpan]</footer></div>`.
  - `PkStepper.init(rootSel, { validate: function(step) → string|null, onShow: function(step), onSubmit: function() })` → `{ go(step), current(), markError(step) }`.
  - Lanjut memanggil `validate(current)`; string = pesan, ditampilkan di bawah langkah, tidak pindah. Klik judul langkah yang sudah dilewati boleh, ke depan hanya lewat Lanjut. Langkah terakhir: tombol Lanjut berganti "Simpan" → `onSubmit`.
  - `markError(step)` pindah ke langkah itu dan memberi tanda merah pada judulnya (untuk 422).
  - Semua langkah tetap di DOM (hanya `hidden`) — isian tidak hilang.
- Gaya: nomor bulat + judul, garis penghubung, langkah aktif warna primer, selesai ✓; footer menempel di bawah (sticky) di halaman full width; mobile: judul langkah disingkat jadi nomor.

- [ ] **Step 1:** Tulis partial CSS + JS.
- [ ] **Step 2:** Verifikasi di halaman form sementara (Task 3) — dicek bersama Task 3.

### Task 3: Halaman form Program (3 langkah)

**Files:**
- Create: `resources/views/marketing/program/form.blade.php`
- Create: `resources/views/marketing/program/partials/js_program_form.blade.php` (logika program dari `js_forms.blade.php`: `targetRow`, `syncTargetRow`, `kebRow`, `kebTotal`, tujuan chips, submit + upload proposal)
- Modify: `resources/views/marketing/program/partials/js_forms.blade.php` → hapus bagian program (dipindah) dan panel samping (`openSide`/`closeSide`/summary)

**Interfaces:**
- Consumes: `PkStepper` (Task 2), route `marketing.program.create/edit` (Task 1), JSON `GET /marketing/program/{id}` untuk isi edit, `POST /marketing/program` / `PUT /marketing/program/{id}`.
- Langkah:
  1. **Info** — nama*, unit*, tujuan* (chips, ≥1), mulai*, selesai* (≥ mulai), PIC, proposal. Validasi klien: wajib terisi, tujuan ≥1, selesai ≥ mulai.
  2. **Target besar** — tabel baris target (kolom: Metrik, Nama/sumber, Target, Satuan, Tujuan, hapus) + "Tambah target"; dibuka dengan 1 baris kosong. Validasi: ≥1 baris berangka; "Lainnya" butuh nama; "Pasien baru dari sumber" butuh sumber.
  3. **Biaya umum & ringkasan** — tabel kebutuhan (opsional) dengan total, lalu kartu ringkasan: nama, unit (logo), periode, tujuan, daftar target, total biaya umum, catatan "Event, promo, konten diatur di campaign setelah disimpan".
- Header halaman: breadcrumb `Program Kerja › {nama|Program baru}`, catatan re-approve bila status disetujui/berjalan.
- Sesudah simpan: redirect ke detail program (`/marketing/program/{id}`); program baru → detail tab Campaign.
- 422: field → langkah (`nama, brand, tujuan, tanggal_*, pic_id` → 1; `targets.*` → 2; `kebutuhan.*` → 3) lalu `markError`.

- [ ] **Step 1:** Tulis view + JS.
- [ ] **Step 2:** Verifikasi browser: buat program baru melewati 3 langkah → tersimpan dan terbuka detailnya; Kembali dari langkah 3 ke 1 lalu Lanjut lagi → isian target & biaya masih ada (Review Focus 1); kosongkan tujuan → tertahan di langkah 1 dengan pesan; edit program disetujui → catatan re-approve tampil (Review Focus 3); paksa 422 (mis. nama 151 karakter lewat devtools) → kembali ke langkah 1 bertanda merah (Review Focus 2).

### Task 4: Halaman form Campaign (4 langkah)

**Files:**
- Create: `resources/views/marketing/program/campaign_form.blade.php`
- Create: `resources/views/marketing/program/partials/js_campaign_form.blade.php` (logika campaign dari `js_forms.blade.php`: `cgTargetRow`, `cgItemTargetRow`, `cgBiayaRow`, `cgItemCard`, picker, `cgTotal`, submit)
- Delete: `resources/views/marketing/program/partials/js_forms.blade.php` dan `partials/forms.blade.php` setelah Task 3 & 4 memindahkan isinya

**Interfaces:**
- Consumes: `PkStepper`, JSON `GET /marketing/program/{id}` (data program: periode, tujuan, coverage), `GET …/campaign/{cid}` (edit), `GET …/campaign/items?q=`, `POST`/`PUT …/campaign`.
- Langkah:
  1. **Info** — nama*, mulai*/selesai* (dibatasi periode program), PIC, deskripsi. Kartu kecil info program di atas (logo unit, nama, periode).
  2. **Pilih item** — tab Event/Promo/Konten dengan hitungan terpilih, cari, "Buat baru" (tab baru) + muat ulang; daftar sebagai tabel berceklis (ikon jenis, nama, periode, info, "dipakai di …" non-aktif). Boleh lanjut tanpa item (campaign hanya target/biaya umum), tetapi tampilkan konfirmasi ringan.
  3. **Target & biaya** — satu kartu per item terpilih (ikon, nama, periode): baris target (metrik sesuai `LEVEL[type]`) dan baris biaya (kategori, nama, jml, harga, subtotal); di bawahnya kartu "Seluruh campaign" untuk target umum & biaya umum. Validasi: baris biaya yang diisi harus punya nama dan harga.
  4. **Ringkasan** — tabel item (ikon, nama, target, biaya), total anggaran, dan tabel "Target vs target besar program" (metrik, rencana campaign ini, target besar, % tertutup) dari `coverage` program + total campaign ini.
- Sesudah simpan: redirect ke halaman campaign (`/marketing/program/{id}/campaign/{cid}`).
- 422: `nama, tanggal_*, pic_id, deskripsi` → 1; `items.*.targets/biaya` → 3; `targets.*`, `biaya.*` → 3.

- [ ] **Step 1:** Tulis view + JS; hapus modal lama.
- [ ] **Step 2:** Verifikasi browser: buat campaign dengan 1 event + 1 konten, isi target & biaya → ringkasan menunjukkan total benar → tersimpan dan halaman campaign terbuka; centang item, ke langkah 3 isi biaya, kembali ke langkah 2 centang item lain, maju lagi → biaya item pertama masih ada (Review Focus 1); edit campaign → item & biaya termuat.

### Task 5: Detail program — header, kartu ringkas, DataTables

**Files:**
- Modify: `resources/views/marketing/program/show.blade.php` (hapus include `forms`, lebar penuh)
- Modify: `resources/views/marketing/program/partials/js_detail.blade.php` (rewrite tampilan; workflow, Isi hasil, proposal, hapus tetap)
- Modify: `resources/views/marketing/program/partials/styles.blade.php` (hapus `.pd-page { max-width }`, gaya timeline/accordion campaign yang tak terpakai; tambah `.pk-logo`, `.pk-kpis`, gaya tabel)
- Modify: `resources/views/marketing/program/index.blade.php` (tombol "Program" & `?new=1` → link `marketing.program.create`; hapus include `forms` & `js_forms`)

**Interfaces:**
- Consumes: JSON program (tetap), `BRAND[v].logo` dari `brandsWithColors()`.
- Header: logo unit 40px (`BRAND.logo`, fallback lingkaran warna brand berisi inisial) · nama · status dot · periode · sisa hari · tombol aksi (Edit → link `/edit`).
- Kartu ringkas (grid 4): Capaian (`fa-bullseye`), Anggaran (`fa-wallet`), Terpakai (`fa-receipt`, merah bila > anggaran), Campaign (`fa-layer-group`, "n aktif dari m").
- Tab Target: isi sama seperti sekarang.
- Tab Campaign: DataTable `#pkCgTable` — kolom: Campaign (nama + PIC kecil), Periode, Status, Isi (ikon jenis + hitungan; perlu `item_counts` per jenis — jika JSON hanya punya `item_count`, tambahkan `item_counts: {event, promo, konten}` di `CampaignController::summary`), Capaian, Anggaran, Terpakai. Baris = link ke halaman campaign; campaign batal/ditolak abu-abu. `paging:false`, `info:false`, pencarian aktif, urut Periode; `emptyTable: 'Belum ada campaign di program ini.'`. Tombol "+ Campaign" → link `marketing.campaign.create`.
- Tab Anggaran: DataTable dengan baris grup (Campaign / Biaya umum program) dan `<tfoot>` total; `ordering:false`, `searching:false`, `paging:false`.
- Tab Info: tetap.

- [ ] **Step 1:** Tulis perubahan (termasuk `item_counts` bila perlu).
- [ ] **Step 2:** Verifikasi browser di `[DEMO] Grand Opening Lantai 2`: halaman selebar layar, logo unit tampil, 4 kartu benar (14,6 jt dari 14 jt → Terpakai merah), tabel campaign bisa dicari & diklik ke halaman campaign; program tanpa campaign → pesan kosong (Review Focus 5); user non-Marketing: tidak ada tombol Edit/+ Campaign (Review Focus 4); cek dark theme.

### Task 6: Halaman detail Campaign

**Files:**
- Create: `resources/views/marketing/program/campaign_show.blade.php`
- Create: `resources/views/marketing/program/partials/js_campaign_detail.blade.php` (dari bagian campaign di `js_detail`: `renderCampaignBody`, aksi `cg-act`, `cg-del`, `cg-hasil`)

**Interfaces:**
- Consumes: JSON `GET …/campaign/{cid}` dan `GET /marketing/program/{id}` (nama, brand, untuk breadcrumb & logo); modal "Isi hasil" (`#hsForm`) dipindah ke partial `partials/hasil_modal.blade.php` agar dipakai `show` dan `campaign_show`.
- Breadcrumb `Program Kerja › {program} › {campaign}`; header seperti program (logo unit, nama, status, periode, aksi: Edit → link, Buat konten, Isi hasil, workflow, Hapus/Batalkan).
- Kartu ringkas: Capaian, Anggaran, Terpakai, Item (ikon per jenis).
- Tabel item (DataTable `#pkItemTable`, `paging:false`): Jenis (ikon), Nama (link ke event/promo/konten), Periode, Target (baris per target: realisasi dari target, %), Biaya (anggaran / terpakai). `emptyTable: 'Belum ada event, promo atau konten.'`
- Bagian "Seluruh campaign": tabel target umum + biaya umum (hanya bila ada).
- Deskripsi, evaluasi, riwayat (timeline) di bawah.
- Hapus campaign → kembali ke detail program tab Campaign.

- [ ] **Step 1:** Tulis view + JS; `show.blade.php` memakai `partials/hasil_modal`.
- [ ] **Step 2:** Verifikasi browser: buka campaign DEMO dari tabel → semua item, target, biaya tampil; Isi hasil tersimpan dan halaman memuat ulang; Ajukan/Setujui (sebagai Manager) berjalan; campaign tanpa item → pesan kosong (Review Focus 5); link lama `/marketing/program/{id}?campaign={cid}` diarahkan ke halaman campaign.

### Task 7: Penutup

**Files:**
- Modify: `resources/views/partials/system_updates/2026-12-22.blade.php` (baris Marketing: detail program/campaign berbentuk tabel, form program & campaign langkah demi langkah)
- Modify: memory `kalender-klinik-tahunan.md`

- [ ] **Step 1:** Grep sisa referensi `#pgForm`, `#cgForm`, `openForm(`, `openCampaignForm(` di `resources/views` (termasuk Content Plan / Rencana Tahunan yang mungkin membuka form program lewat `?new=1`) → arahkan ke route baru.
- [ ] **Step 2:** `php artisan view:clear && php artisan route:cache`; `vendor/bin/phpunit tests/Unit/Marketing` → hijau.
- [ ] **Step 3:** Catat di Riwayat Update.
