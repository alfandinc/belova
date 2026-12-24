# Program Kerja alur pengisian Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement the flow program → campaign → event / promo / konten from the campaign page, with big targets only on the program, bottom-up budget against a program ceiling, and closing with evaluasi.

**Architecture:** Laravel controllers (ProgramController, CampaignController) plus Blade/jQuery partials in resources/views/marketing/program/partials. Item management moves out of the campaign stepper into new per-item endpoints and a modal on the campaign page. "Isi hasil" is split into three modals that post partial payloads to the existing `hasil` endpoints, which become partial updates.

**Tech Stack:** Laravel, Blade, jQuery, DataTables (bootstrap4), SweetAlert2 v9 in the layout, PHPUnit (unit only).

**Spec:** docs/superpowers/specs/2026-12-22-program-kerja-alur-pengisian-design.md

## Global Constraints

- No migration file is created or run before the user says yes (memory: no-migrations-without-permission).
- Stay on main and make no commits; the user commits.
- After any routes/web.php edit, run `php artisan route:cache`.
- Theme tokens `--wf-*` / `--st-*`; Swal results read `r.isConfirmed || r.value`.
- Never stop the server on :8000. Delete headless sessions after browser checks.
- Old campaign-level targets (`linkable_type` null and `campaign_id` set) stay in the DB but are not shown or counted.

## Review Focus

- `hasil` posted with only `terpakai` must not wipe `evaluasi` (today it does: `'evaluasi' => $data['evaluasi'] ?? null`).
- Campaign `update()` from the slimmer form must not delete the campaign's links or item targets and biaya (today `saveContent` replaces everything).
- An item already used by another active campaign is refused on attach, with the same message as `assertItemsFree`.
- Selesaikan without evaluasi is refused server-side (422), not only in the UI.
- Program with plafon null: no warning anywhere, and no "dari Rp 0".

---

### Task 1: Plafon anggaran (column + form + display) — WAIT FOR MIGRATION OK

**Files:** Create `database/migrations/2026_12_22_000003_program_plafon_anggaran.php` (`decimal('plafon_anggaran',15,2)->nullable()` on marketing_programs, guarded by hasColumn). Modify `app/Models/Marketing/Program.php` (fillable, cast), `ProgramController` (validated: `plafon_anggaran nullable|numeric|min:0|max:999999999999`; summary: `plafon`), `form.blade.php` + `js_program_form` (step 3 input "Plafon anggaran (opsional)"), `js_detail` (KPI Anggaran sub: "dari plafon Rp X", red `pk-over` + "melewati plafon" when anggaran > plafon), `index.blade.php` list Anggaran cell (red "melewati plafon" small line).

- [ ] Ask the user for migration permission (batched with the plan review).
- [ ] Create migration, run `php artisan migrate`. Expected: one migration Ran.
- [ ] Backend + views. Verify: save program 26 with plafon 50.000.000 via the form page (headless) and confirm detail KPI shows it; plafon below the anggaran shows red.

### Task 2: Partial `hasil` + evaluasi required to close

**Files:** Modify `ProgramController::hasil/transition`, `CampaignController::hasil/transition`. Create `app/Support/Marketing/Closing.php`. Test `tests/Unit/Marketing/ClosingTest.php`.

**Interfaces — Produces:** `Closing::ringkasan(array $targets, float $anggaran, ?float $terpakai): string`. `$targets` are rows `['nama'=>string,'target'=>?float,'realisasi'=>?float,'persen'=>?int,'satuan'=>?string]`. Output is plain text lines: "Target vs capaian:" then "- {nama}: {realisasi} dari {target} {satuan} ({persen}%)" ("belum ada data" when realisasi null), then "Anggaran Rp {x}, terpakai Rp {y} ({p}%)" or "terpakai belum dicatat".

- [ ] Write ClosingTest: (a) one target 120 of 200 pasien → line `- Pasien baru: 120 dari 200 pasien (60%)`; (b) realisasi null → `belum ada data`; (c) terpakai null → `terpakai belum dicatat`; (d) anggaran 2.000.000, terpakai 2.300.000 → `(115%)`. Run `vendor/bin/phpunit tests/Unit/Marketing/ClosingTest.php`. Expected: FAIL (class missing).
- [ ] Implement Closing (Indonesian number format with `number_format($n,0,',','.')`). Run again. Expected: PASS.
- [ ] `hasil` (both controllers): update `evaluasi` only when `$request->has('evaluasi')`; terpakai and realisasi only for the keys sent (already true).
- [ ] `transition('selesai')` (both): require a non-empty `evaluasi` either already stored or sent as `notes`; otherwise return 422 "Tulis evaluasi sebelum menyelesaikan." Store `notes` as evaluasi when sent.
- [ ] `show()` JSON (both) adds `ringkasan_closing` = `Closing::ringkasan(...)` from the program targets (program) or item targets (campaign) and the budget.
- [ ] Run `vendor/bin/phpunit tests/Unit/Marketing`. Expected: OK.

### Task 3: Item endpoints on the campaign

**Files:** Modify `CampaignController` (new `itemSave`, `itemDelete`; slim `validated`/`saveContent`/`approvalSnapshot`), `routes/web.php`.

**Interfaces — Produces:**
- `POST /marketing/program/{program}/campaign/{id}/item` body `{type: event|promo|konten, id?: int, baru?: {kode_event?, nama, tanggal_mulai, tanggal_selesai?, lokasi?}, targets?: [{metrik, target}], biaya?: [{kategori,nama,qty,satuan,harga,catatan}]}` → `{success, key:"type|id"}`. With `baru` (event / promo only), it creates a MarketingEvent (klinik_id from `ProgramRealisasi::klinikId($p->brand)`, status `aktif`; kode_event required + unique) or a Promo (name, start_date, end_date). When the item is already in this campaign, it replaces that item's targets and biaya (edit).
- `DELETE /marketing/program/{program}/campaign/{id}/item/{type}/{itemId}` → detaches the link and deletes that item's targets and biaya.
- Both require canManage and an editable campaign (not selesai/batal; program not selesai/batal). Neither changes the campaign status (no re-ACC). Both log `logStatus('ubah_item')`.

- [ ] Extract item checks (exists + belongs to brand, metrik in `ProgramTarget::metrikFor(type)`) from `validated()` into `private function checkItem(Program $p, array $it, string $prefix)`, used by `itemSave`.
- [ ] `update()`/`store()`: validated without `targets`/`items`; `saveContent` replaces only campaign-level biaya (`linkable_type` null) and leaves links, item targets and item biaya alone. Old campaign-level targets are untouched.
- [ ] `approvalSnapshot`: nama, periode, biaya umum only.
- [ ] Routes + `php artisan route:cache`; `php artisan route:list --path=campaign` shows the two new routes.
- [ ] Campaign `summary()`: capaian from item targets only (drop own rows); `targets` = [].
- [ ] Verify with a headless page `$.ajax`: attach an existing event, attach a new promo (baru), edit the item targets, attach an event used by another active campaign (expect 422 message), delete the item. Then restore the DB (record max ids first, delete the test rows).

### Task 4: Campaign page — + Event / + Promo / + Konten modal, rows Ubah / Lepas

**Files:** Create `partials/item_modal.blade.php` (markup) and `partials/js_item_modal.blade.php`. Modify `campaign_show.blade.php` (includes), `js_campaign_detail.blade.php`, `styles.blade.php`.

- [ ] Above the items table (editable only): buttons `+ Event`, `+ Promo`, `+ Konten`. Remove "Buat konten" from the header.
- [ ] Modal: title "Tambah event"; two toggles, **Pilih yang sudah ada** (search list from the existing `items` endpoint for that type, used items disabled with "dipakai di …") and **Buat baru** (event: kode, nama, tanggal mulai/selesai, lokasi; promo: nama, periode + note "item diskon diatur di halaman Promo"; konten: link to Content Plan `?new=1&campaign=ID`). Below that: "Target kegiatan (opsional)" rows (metrik from LEVEL[type]) and "Biaya" rows. Save → POST item → reload page data.
- [ ] Each item row: `Ubah` (same modal prefilled, item fixed) and `Lepas` (W.ask confirm → DELETE).
- [ ] Browser check: add an existing event with a biaya, create a new promo, Ubah it, Lepas it; screenshot.

### Task 5: Campaign form slimmed to 2 steps

**Files:** Modify `campaign_form.blade.php`, `js_campaign_form.blade.php`.

- [ ] Steps: 1 Info campaign · 2 Biaya umum & ringkasan (biaya rows + review: info, biaya total, item count note "event / promo / konten ditambahkan dari halaman campaign"). Delete the picker, item cards and target UI code.
- [ ] After a new campaign is saved, redirect to the campaign page with `?tambah=1`. That page shows a hint pointing at the + buttons.
- [ ] Browser check: create a campaign (2 steps), edit it, and confirm its items survive the edit.

### Task 6: Program page — targets, Catat capaian / biaya terpakai / Tulis evaluasi, Selesaikan

**Files:** Modify `js_detail.blade.php`, `js_campaign_detail.blade.php`, `js_hasil.blade.php`, `hasil_modal.blade.php`, `js_common.blade.php` (transition handler for `selesai`).

- [ ] Target tab: list program targets only (nama, target, capaian, %), with the note "Dihitung dari periode program". Drop the campaign coverage columns. Button **Catat capaian** only when a manual target exists.
- [ ] Anggaran tab and campaign biaya table: button **Catat biaya terpakai**.
- [ ] Evaluasi block (program Info tab + campaign page): text, or empty state with button **Tulis evaluasi**.
- [ ] `openHasil` split into `openCapaian`, `openTerpakai`, `openEvaluasi(prefill)`; each posts only its keys. The evaluasi modal shows `ringkasan_closing` (read-only box, "Salin ke evaluasi" button).
- [ ] The `selesai` action opens `openEvaluasi`, posts the transition with `notes` = evaluasi; empty text keeps the modal open with a message.
- [ ] Remove every "Isi hasil" label (grep returns 0 in resources/views/marketing/program, except comments).
- [ ] Browser check: Catat biaya terpakai on program 26 keeps the existing evaluasi; Selesaikan without text is refused.

### Task 7: Wrap-up

- [ ] Update `partials/system_updates/2026-12-22.blade.php` Marketing lines (item buttons on the campaign page, target besar only, three record buttons, evaluasi on closing, plafon).
- [ ] `php -l` changed controllers; `vendor/bin/phpunit tests/Unit/Marketing`; `php artisan view:clear`.
- [ ] Self-review the whole diff against the spec and Review Focus; clean headless sessions and test rows.

### Revisi (user, 2026-12-22) — supersedes Task 5 steps and adds Task 8

- Task 1: migration approved.
- Task 5 becomes: campaign form = one page (Info: nama, periode, PIC, deskripsi · Biaya umum), no stepper. New campaign → campaign page `?tambah=1`.
- **Task 8: Program = tahun, one-page program form.** `ProgramController::validated` takes `tahun` (integer 2020–2100) and sets `tanggal_mulai = {tahun}-01-01`, `tanggal_selesai = {tahun}-12-31`. On update, refuse with 422 "Campaign X di luar tahun {tahun}" when a non-batal campaign falls outside. `form.blade.php` + `js_program_form` become one page (Info incl. Tahun + plafon · Target besar · Biaya umum), no stepper. List: drop the Periode column; detail header shows "Tahun 2026" instead of a range. Delete `partials/stepper_js.blade.php` once unused.
