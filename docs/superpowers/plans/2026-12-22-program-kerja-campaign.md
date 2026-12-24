# Program Kerja + Campaign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ubah Program Marketing menjadi Program Kerja (per klinik, multi tujuan) dengan tingkat Campaign berisi Event/Promo/Konten, target & anggaran yang terakumulasi item → campaign → program, dan lane Campaign di Rencana Tahunan.

**Architecture:** Tabel `marketing_programs` tetap jadi induk; tabel baru `marketing_campaigns`; tabel `marketing_program_targets`, `marketing_program_kebutuhan`, `marketing_program_links` mendapat `campaign_id` (+ `linkable_*` untuk target & kebutuhan). Akumulasi target dihitung oleh kelas murni `TargetRollup` (tanpa DB, diuji PHPUnit). Realisasi otomatis tetap di `ProgramRealisasi`, direfaktor agar menerima `RealisasiScope` (klinik, periode, daftar item) sehingga satu kode melayani program, campaign dan item.

**Tech Stack:** Laravel 11, PHP 8.3, MySQL (WAMP), Blade + jQuery + SweetAlert2 v9 (layout marketing), PHPUnit 11.

**Spec:** `docs/superpowers/specs/2026-12-22-program-kerja-campaign-design.md`

## Global Constraints

- Migration **hanya dibuat/dijalankan setelah user mengizinkan**; harus aman bila prod belum menjalankan `2026_12_03_000003/000004` (pakai `Schema::hasTable` / `hasColumn`).
- Setelah edit `routes/web.php`: `php artisan route:cache`.
- Jangan hentikan server :8000 milik user; preview di :8001.
- Jangan commit kecuali user minta (user commit sendiri). Langkah "Commit" = beri tahu user file yang siap.
- Teks edit pakai Edit/Write, bukan PowerShell Set-Content.
- Layout marketing = SweetAlert2 9.5.3: pakai `r.isConfirmed || r.value`.
- Warna di kalender hanya untuk unit bisnis (warna klinik), bukan jenis lane.
- Tambah entri di `SystemUpdates::RILIS` + `partials/system_updates`.
- Status program & campaign: `draft, diajukan, disetujui, ditolak, berjalan, selesai, batal` (Program::STATUS). Approver: `Manager, Head Manager, Ceo`. Viewer: `Marketing, Admin, Finance, Manager, Head Manager, Ceo`.
- Uji DB pakai `php artisan tinker` di dalam `DB::beginTransaction()` … `DB::rollBack()`; jangan tinggalkan data uji.

## Review Focus

1. Item yang sudah dipakai campaign lain dipilih lagi → ditolak dengan pesan "sudah dipakai di campaign X" (bukan error SQL unique). → Task 4 Step 1.
2. Periode campaign keluar dari periode program, atau periode program dipersempit sehingga campaign keluar → validasi menolak keduanya. → Task 4 Step 1, Task 5 Step 1.
3. Metrik persentase (retensi) muncul di campaign dan program → baris akumulasi "—", bukan jumlah. → Task 2 test.
4. Campaign batal → target & anggarannya keluar dari total program. → Task 2 test, Task 5 Step 1.
5. Program lama (tujuan string tunggal, konten via `program_id`) setelah migration → tampil normal dengan tujuan 1 elemen dan konten terpindah ke link. → Task 1 Step 4.

---

### Task 1: Migration & model

**Files:**
- Create: `database/migrations/2026_12_22_000002_program_kerja_campaigns.php`
- Create: `app/Models/Marketing/Campaign.php`
- Modify: `app/Models/Marketing/Program.php`, `ProgramTarget.php`, `ProgramKebutuhan.php`, `ProgramLink.php`

**Interfaces:**
- Produces: tabel `marketing_campaigns` (id, program_id FK cascade, nama varchar150, deskripsi text null, tanggal_mulai date, tanggal_selesai date, pic_id null, status varchar20 default draft, approved_by null, approved_at datetime null, evaluasi text null, created_by, updated_by, timestamps, softDeletes; index program_id, status, (tanggal_mulai,tanggal_selesai)).
- `marketing_programs.tujuan` → JSON array (nilai lama `'retensi'` → `["retensi"]`); kolom diubah lewat kolom baru `tujuan_list` json lalu salin & drop `tujuan`, rename `tujuan_list`→`tujuan` (hindari doctrine/dbal).
- `marketing_program_targets` + `campaign_id` null FK cascade, `linkable_type` varchar20 null, `linkable_id` null, `tujuan` varchar30 null.
- `marketing_program_kebutuhan` + `campaign_id` null FK cascade, `linkable_type` varchar20 null, `linkable_id` null.
- `marketing_program_links` + `campaign_id` null FK cascade; ganti unique `mpl_program_link_unique` dengan unique (`linkable_type`,`linkable_id`) nama `mpl_linkable_unique` (drop index `mpl_linkable_index` dulu). Sebelum membuat unique, hapus duplikat (sisakan id terkecil).
- Data: tiap `marketing_content_plans.program_id` tak null → baris link `konten` (program_id, campaign_id null).
- `Campaign` model: `$table='marketing_campaigns'`, SoftDeletes, casts date/datetime, relasi `program()`, `targets()` (hasMany ProgramTarget by campaign_id), `kebutuhan()`, `links()`, `pic()`, `approver()`, `creator()`, accessor `status_label` dari `Program::STATUS`, pakai trait status-log yang dipakai Program (`timeline()`).
- `Program`: cast `tujuan` → `array`; relasi `campaigns()` (hasMany, urut tanggal_mulai); `targets()` jadi hanya `whereNull('campaign_id')`; `kebutuhan()` hanya `whereNull('campaign_id')`; tambah `allKebutuhan()` (semua baris); `links()` tetap semua.
- `ProgramLink::TYPES = ['event','promo','konten']`.

- [ ] **Step 1: Minta izin migration ke user** (sebut nama file & ringkasan perubahan). Berhenti sampai diizinkan.
- [ ] **Step 2: Tulis migration** sesuai Interfaces; `down()` membalik kolom baru & tabel campaign (tujuan dikembalikan ke elemen pertama).
- [ ] **Step 3: Jalankan** `php artisan migrate` → Expected: `2026_12_22_000002_program_kerja_campaigns ... DONE`.
- [ ] **Step 4: Verifikasi di tinker (transaksi):** buat Program dengan `tujuan=['akuisisi','retensi']`, buat Campaign di bawahnya, cek `$p->campaigns()->count()===1`, `$p->fresh()->tujuan===['akuisisi','retensi']`; buat 2 link `event` id sama di campaign berbeda → exception unique. Rollback.
- [ ] **Step 5: Tulis model & relasi**, lalu `php artisan tinker --execute="App\Models\Marketing\Campaign::query()->toSql();"` tanpa error.
- [ ] **Step 6: Commit** (lapor ke user).

### Task 2: TargetRollup (murni, diuji)

**Files:**
- Create: `app/Support/Marketing/TargetRollup.php`
- Create: `tests/Unit/Marketing/TargetRollupTest.php`
- Modify: `app/Models/Marketing/ProgramTarget.php` (tambah `PERSEN = ['retensi']`, metrik baru di `METRIK`, `LEVEL_METRIK`)

**Interfaces:**
- Produces:
  - `ProgramTarget::METRIK` tambah: `'retensi' => ['Retensi pasien', '%', true]`, `'omset_produk' => ['Omset produk/obat', 'Rp', true]`, `'item_produk' => ['Produk/obat terjual', 'item', true]`, `'reach_konten' => ['Reach konten', 'orang', true]`, `'views_konten' => ['Views konten', 'views', true]`, `'likes_konten' => ['Likes konten', 'likes', true]`.
  - `ProgramTarget::LEVEL_METRIK = ['event' => ['pasien_event','pasien_baru'], 'promo' => ['item_promo','omset_promo'], 'konten' => ['konten_terbit','reach_konten','views_konten','likes_konten']]`; campaign & program = semua kunci `METRIK`.
  - `static ProgramTarget::metrikFor(string $level): array` (level `program|campaign|event|promo|konten`).
  - `TargetRollup::campaign(array $ownTargets, array $itemTargets): array` → `[metrikKey => float|null]`; key = `metrik.'|'.lower(label)`; null untuk metrik di `PERSEN`.
  - `TargetRollup::program(array $bigTargets, array $campaigns): array` → list `['key','metrik','label','target_besar'=>?float,'dari_campaign'=>?float,'tertutup'=>?int]`; `$campaigns` = list `['status'=>string,'totals'=>array]` dari `campaign()`; status `batal`/`ditolak` dilewati; `tertutup = round(dari_campaign/target_besar*100)` atau null bila persen/target_besar kosong. Metrik yang hanya ada di campaign tetap muncul dengan `target_besar` null.
  - Input target = array `['metrik'=>string,'label'=>?string,'target'=>float]`.

- [ ] **Step 1: Tulis test**

```php
public function test_campaign_sums_own_and_item_targets_per_metric(): void {
    $r = TargetRollup::campaign(
        [['metrik'=>'omset_klinik','label'=>null,'target'=>400]],
        [['metrik'=>'pasien_event','label'=>null,'target'=>40], ['metrik'=>'pasien_event','label'=>null,'target'=>10], ['metrik'=>'omset_klinik','label'=>null,'target'=>50]]);
    $this->assertSame(450.0, $r['omset_klinik|']);
    $this->assertSame(50.0, $r['pasien_event|']);
}
public function test_percent_metric_is_not_summed(): void {
    $r = TargetRollup::campaign([['metrik'=>'retensi','label'=>null,'target'=>40]], [['metrik'=>'retensi','label'=>null,'target'=>30]]);
    $this->assertNull($r['retensi|']);
}
public function test_program_coverage_skips_cancelled_campaigns(): void {
    $rows = TargetRollup::program([['metrik'=>'pasien_baru','label'=>null,'target'=>1200]], [
        ['status'=>'berjalan','totals'=>['pasien_baru|'=>600.0]],
        ['status'=>'disetujui','totals'=>['pasien_baru|'=>300.0]],
        ['status'=>'batal','totals'=>['pasien_baru|'=>999.0]],
    ]);
    $row = collect($rows)->firstWhere('key','pasien_baru|');
    $this->assertSame(1200.0, $row['target_besar']);
    $this->assertSame(900.0, $row['dari_campaign']);
    $this->assertSame(75, $row['tertutup']);
}
public function test_metric_only_in_campaign_still_listed(): void {
    $rows = TargetRollup::program([], [['status'=>'draft','totals'=>['reach_konten|'=>5000.0]]]);
    $row = collect($rows)->firstWhere('key','reach_konten|');
    $this->assertNull($row['target_besar']);
    $this->assertNull($row['tertutup']);
}
public function test_level_metric_menu(): void {
    $this->assertSame(['item_promo','omset_promo'], ProgramTarget::metrikFor('promo'));
    $this->assertContains('retensi', ProgramTarget::metrikFor('program'));
}
```

- [ ] **Step 2:** `php vendor/bin/phpunit tests/Unit/Marketing/TargetRollupTest.php` → FAIL (class not found).
- [ ] **Step 3: Implementasi** `TargetRollup` + konstanta `ProgramTarget`.
- [ ] **Step 4:** test yang sama → `OK (5 tests ...)`.
- [ ] **Step 5: Commit** (lapor).

### Task 3: RealisasiScope + metrik baru

**Files:**
- Create: `app/Support/Marketing/RealisasiScope.php`
- Modify: `app/Support/Marketing/ProgramRealisasi.php`

**Interfaces:**
- Consumes: `ProgramTarget::METRIK`, `PERSEN` (Task 2); relasi Task 1.
- Produces:
  - `final class RealisasiScope { public function __construct(public string $brand, public ?int $klinikId, public Carbon $from, public Carbon $to, public array $promoIds, public array $eventIds, public array $kontenIds) }` + `static forProgram(Program $p): self` (periode program, semua link program), `static forCampaign(Campaign $c): self` (periode campaign, link campaign), `static forItem(Campaign $c, string $type, int $id): self` (periode campaign; hanya item itu; promo → periode ∩ periode promo).
  - `ProgramRealisasi::rows(iterable $targets, RealisasiScope $scope): array` — bentuk baris sama seperti `targets()` sekarang. `targets(Program $p)` tetap ada = `rows($p->targets, RealisasiScope::forProgram($p))`.
  - `otomatis(ProgramTarget $t, RealisasiScope $s)` memakai `$s->promoIds/eventIds/kontenIds` menggantikan `$program->links` dan `ContentPlan::where('program_id')`.
  - Metrik baru:
    - `retensi`: basis = pasien distinct dengan kunjungan non-batal di klinik dalam 12 bulan sebelum `from`; kembali = basis yang punya kunjungan non-batal di `[from,to]`; nilai = `round(kembali/basis*100, 1)`; catatan `"x dari y pasien lama kembali"`; basis 0 → `[null,'Belum ada pasien lama di 12 bulan sebelumnya']`.
    - `omset_produk` / `item_produk`: `paidInvoices()` join `finance_invoice_items` dengan `billable_type` ∈ {`App\Models\ERM\Obat`, `App\Models\ERM\ResepFarmasi`}; sum `final_amount` / `quantity`.
    - `reach_konten` / `views_konten` / `likes_konten`: sum kolom `reach|views|likes` dari `marketing_content_insights` untuk `content_plan_id ∈ kontenIds`; kosong → `[0.0,'Belum ada data insight']`.

- [ ] **Step 1: Verifikasi baseline** di tinker: catat output `ProgramRealisasi::targets($p)` untuk program uji (transaksi) dengan target `kunjungan`, `omset_klinik`.
- [ ] **Step 2: Refaktor** ke `RealisasiScope`; jalankan ulang Step 1 → angka identik.
- [ ] **Step 3: Tambah metrik baru**; cek di tinker untuk klinik yang punya data: `retensi` antara 0–100, `omset_produk` ≥ 0, `reach_konten` tanpa konten = 0 dengan catatan. Rollback.
- [ ] **Step 4:** `php vendor/bin/phpunit tests/Unit` → OK.
- [ ] **Step 5: Commit** (lapor).

### Task 4: CampaignController + route

**Files:**
- Create: `app/Http/Controllers/Marketing/CampaignController.php`
- Modify: `routes/web.php` (grup baru dekat grup `marketing/program`)

**Interfaces:**
- Consumes: Task 1–3.
- Produces routes (prefix `marketing/program/{program}/campaign`, name `marketing.campaign.`, `whereNumber`): `POST /` store, `GET /{id}` show, `PUT /{id}` update, `POST /{id}/{action}` transition (`ajukan,setujui,tolak,mulai,selesai,batal`), `DELETE /{id}` destroy.
- Payload store/update: `nama, deskripsi?, tanggal_mulai, tanggal_selesai, pic_id?, targets[] {metrik,label?,target,satuan?,tujuan?}, items[] {type: event|promo|konten, id, targets[] {metrik,target}, biaya[] {kategori,nama,qty,satuan?,harga,catatan?}}, biaya[]` (biaya umum campaign).
- `show` JSON: campaign + `targets` (rows realisasi, scope campaign) + `rollup` (`TargetRollup::campaign`) + `items[]` {type,id,nama,periode,url,targets(rows, scope item),anggaran,realisasi_biaya} + `biaya_umum` + `anggaran_total` + `realisasi_total` + `riwayat` + `actions`.
- `public function summary(Campaign $c): array` (dipakai Task 5 & 7): id, nama, start, end, status, status_label, anggaran_total, realisasi_total, rollup, capaian.
- Aturan:
  - Hak sama dengan ProgramController (canManage / canApprove).
  - Periode harus di dalam periode program → pesan `"Periode campaign harus di dalam periode program (d M Y – d M Y)."`.
  - Item: event harus `klinik_id` = klinik program atau null; konten harus brand memuat brand program; item yang sudah ter-link di campaign lain → `ValidationException` `"<nama> sudah dipakai di campaign <nama campaign>."`. Target item hanya metrik `ProgramTarget::metrikFor(type)`.
  - Status awal: `draft`. Bila program sudah `disetujui/berjalan` → campaign harus `ajukan` → approver `setujui`. Bila program belum disetujui, campaign ikut disetujui saat program disetujui (Task 5).
  - Edit `nama/tanggal_*`/biaya setelah disetujui → kembali `diajukan` (pola `afterKeyChange`).
  - Simpan target/biaya/link dalam satu `DB::transaction`.

- [ ] **Step 1: Tulis skrip uji tinker** (scratchpad `campaign_check.php`, dijalankan `php artisan tinker scratchpad/campaign_check.php`, dalam transaksi, login sebagai user Marketing via `Auth::login`): (a) periode di luar program → 422 dengan pesan di atas; (b) event sama di dua campaign → 422 "sudah dipakai di campaign"; (c) metrik `retensi` di item promo → 422; (d) store valid → `show` mengembalikan `rollup` sesuai jumlah target item; (e) program disetujui → campaign baru status `draft`, `ajukan` → `diajukan`. Expected: semua `OK`.
- [ ] **Step 2:** Jalankan → gagal (route/controller belum ada).
- [ ] **Step 3: Implementasi** controller + route; `php artisan route:cache`.
- [ ] **Step 4:** Jalankan skrip → semua OK.
- [ ] **Step 5: Commit** (lapor).

### Task 5: ProgramController — tujuan jamak, pohon, approval bersama

**Files:**
- Modify: `app/Http/Controllers/Marketing/ProgramController.php`

**Interfaces:**
- Consumes: `CampaignController::summary`, `TargetRollup::program`.
- Changes:
  - Validasi `tujuan` → `required|array|min:1`, `tujuan.*` ∈ `Program::TUJUAN`; `targets.*.tujuan` nullable ∈ tujuan yang dipilih.
  - Hapus `promo_ids/event_ids` dari form program (item kini di campaign); `saveLinks` dihapus.
  - `summary()`: `tujuan` (array) + `tujuan_label` (gabung koma), `anggaran` = jumlah `allKebutuhan` milik program umum + campaign yang status ≠ batal/ditolak, `realisasi_biaya` sama, `campaign_count`, `coverage` = `TargetRollup::program(...)`.
  - `show()`: tambah `campaigns` = list `CampaignController::summary`; `promos/events/konten` lama diganti item per campaign.
  - `transition('setujui')`: campaign program yang `draft`/`diajukan` ikut `disetujui` (log status masing-masing "Disetujui bersama program").
  - Ubah periode program → tolak bila ada campaign aktif di luar periode baru: `"Campaign <nama> di luar periode baru."`.
  - `transition('batal')` program → campaign aktif ikut `batal`.

- [ ] **Step 1: Tambah ke skrip tinker Task 4**: (f) setujui program dengan 1 campaign draft → campaign `disetujui`; (g) persempit periode program sehingga campaign keluar → 422; (h) batalkan 1 campaign → `summary()['anggaran']` turun sebesar anggaran campaign itu; (i) tujuan `[]` → 422.
- [ ] **Step 2:** Jalankan → (f)–(i) gagal.
- [ ] **Step 3: Implementasi.**
- [ ] **Step 4:** Jalankan → semua OK; `php vendor/bin/phpunit tests/Unit` OK.
- [ ] **Step 5: Commit** (lapor).

### Task 6: Halaman Program Kerja (UI)

**Files:**
- Modify: `resources/views/marketing/program/index.blade.php`

**Interfaces:**
- Consumes: JSON `show` program (Task 5) & campaign (Task 4).
- UI:
  - Judul/teks "Program Marketing" → "Program Kerja". Tujuan = multi-select chip.
  - Detail program: kepala, kartu "Target" (kolom Target besar / Dari campaign / % tertutup / Realisasi), kartu "Anggaran" (rencana / realisasi / selisih), lalu daftar campaign yang bisa dibuka-tutup; tiap campaign: periode, status, tombol aksi, tabel item (ikon jenis, nama, target vs realisasi, anggaran vs realisasi biaya), biaya umum.
  - Modal campaign: pola modal melebar ke kanan yang sama (panel: Item, Target, Biaya); pemilih item per jenis (Select2 dari endpoint `options` yang diperluas dengan `?campaign_for=<program_id>` agar hanya item klinik itu dan yang belum dipakai, ditandai "dipakai di …").
  - Metrik persen di baris akumulasi tampil "—". Dark mode pakai token yang ada.
- Modify `ProgramController::options()` untuk filter di atas (event klinik, konten brand, `used_in` nama campaign).

- [ ] **Step 1: Browser test (:8001, login klinik+mood)**: buat program 2 tujuan → tambah campaign dengan 1 event, 1 promo, 1 konten, target & biaya per item → detail menampilkan akumulasi benar; pilih event yang dipakai → muncul pesan; dark mode terbaca. Restore DB setelahnya.
- [ ] **Step 2: Implementasi** sampai Step 1 lulus.
- [ ] **Step 3: Commit** (lapor).

### Task 7: Content Plan → Campaign

**Files:**
- Modify: `app/Http/Controllers/Marketing/ContentPlanController.php` (validasi `campaign_id` nullable exists `marketing_campaigns,id`; simpan via `ProgramLink` type `konten`; hapus pemakaian `program_id`; prefill `?campaign=`)
- Modify: view form Content Plan (select "Campaign" dikelompokkan per program, hanya campaign status ≠ batal/selesai yang brand programnya ada di brand konten)

- [ ] **Step 1: Uji tinker**: simpan konten dengan `campaign_id` → link `konten` tercipta; ganti campaign → link pindah (tetap 1); kosongkan → link terhapus; konten sudah di campaign A disimpan ke B → link pindah ke B (pemilik form Content Plan memang boleh memindah).
- [ ] **Step 2: Implementasi**; Step 1 lulus; browser cek form.
- [ ] **Step 3: Commit** (lapor).

### Task 8: Rencana Tahunan — lane Campaign

**Files:**
- Modify: `app/Http/Controllers/Marketing/RencanaTahunanController.php`
- Modify: `resources/views/marketing/rencana_tahunan.blade.php` (atau view yang dipakai controller)

**Interfaces:**
- Consumes: `CampaignController::summary`.
- Item lane `campaign`: `key 'campaign-'.id`, title nama, brand program, start/end, status, url `/marketing/program?open=<program_id>&campaign=<id>`; status batal/ditolak tidak tampil; hanya `Program::isViewer`. Lane diletakkan tepat di bawah lane `program`, chip ikon sendiri, warna = warna klinik.
- Item event/promo/konten yang ter-link: tambah field `campaign` (nama) → tampil di detail/tooltip.
- Halaman program membaca `?campaign=` dan membuka campaign itu.

- [ ] **Step 1: Browser test**: campaign uji tampil di tampilan Tahun/Bulan/Minggu pada rentang benar, warna klinik, klik membuka program + campaign; event di campaign menyebut nama campaign; campaign batal hilang. Bersihkan cache Rencana Tahunan bila ada.
- [ ] **Step 2: Implementasi**; Step 1 lulus.
- [ ] **Step 3: Commit** (lapor).

### Task 9: Menu, riwayat update, cek akhir

**Files:**
- Modify: `app/Support/Navigation/MainNavigation.php` ("Program Marketing" → "Program Kerja")
- Modify: `SystemUpdates::RILIS` + `resources/views/partials/system_updates*` (entri 2026-12-22: Program Kerja + Campaign)

- [ ] **Step 1:** Ubah teks menu & tambah entri riwayat; `php artisan view:clear`.
- [ ] **Step 2:** `php vendor/bin/phpunit tests/Unit` OK; `php artisan route:list --path=marketing/program` menampilkan route campaign; browser: menu & ⓘ riwayat tampil.
- [ ] **Step 3: Commit** (lapor) + tulis "Langkah di production" (git pull, `php artisan migrate`, `php artisan route:cache`, `php artisan view:clear`).
