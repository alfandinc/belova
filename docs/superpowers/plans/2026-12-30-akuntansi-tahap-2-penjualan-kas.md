# Akuntansi Tahap 2: Penjualan & Kas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** sales, payments, receivables, returs and package sessions reach the books right after the payment is saved, and every kas/bank balance can be compared with the real money.

**Architecture:** `PerhitunganInvoice` and `PerhitunganPaket` turn source rows into the journals that should exist (pure reads). `SelarasService` compares them with the active journals of that source and reverses / creates the difference through `JurnalService`. `Pemicu` calls it after commit from every payment action; `ProsesService` runs the same comparison over everything (nightly, button, `--coba`).

**Tech Stack:** Laravel 11, MySQL, Blade + Dastone, DataTables, Select2, SweetAlert2 v9.

**Spec:** docs/superpowers/specs/2026-12-30-akuntansi-tahap-2-penjualan-kas-design.md (approved 2026-12-30; Admin may approve own journals; packages have no expiry, reminder after 12 months)

## Global Constraints
- A journal failure never fails, blocks or shows up in a payment.
- One migration, local only. No clinic or billing table changes. Never run it on production.
- All journals through `JurnalService`; lock order: invoice, periode, jurnal. Money in cents.
- Dates and categories from `App\Support\Dashboard\Revenue` (clinic cut-off).
- Tests: `XDEBUG_MODE=off APP_CONFIG_CACHE=storage/x.php APP_ROUTES_CACHE=storage/y.php php artisan test tests/Feature/Akuntansi`
- User commits; no commits here. Dev server :8000 is the user's; previews on :8001.

## Review Focus
- Mapping changed later: existing journals stay; Admin can apply it to open months on purpose.
- Same invoice handled twice at once (kasir + night run): one journal.
- Invoice deleted with its visit: its journals are reversed.
- Sale in a closed month changed: closed month keeps its numbers, correction dated today.
- Piutang settled later with another method: the receivable account stays the one of the sale.

## Tasks
- [x] **1. Migration + models**: `2026_12_30_000002_akuntansi_tahap_2.php`; `Cek`, `RincianAwal`, `TutupKasir`, `Proses`; new accounts 1206, 2210, 6115 and mapping keys, also into an installed standard chart. Check: migrate, rollback, migrate.
- [x] **2. JurnalService**: `otomatis(array $data, string $type, int $id, string $kunci, string $sidik): Jurnal`, `balikOtomatis(Jurnal, Carbon, string): Jurnal`; automatic journals refuse manual Balik. Kinds KM, KK, KT.
- [x] **3. PerhitunganInvoice** `untuk(array $ids): array<int, Hasil>`; `Hasil { rencana[], masalah[] }`.
- [x] **4. PerhitunganPaket** `untuk(array $usageIds): array<int, Hasil>`.
- [x] **5. SelarasService** `invoice(int)`, `paket(int)`; `Pemicu::invoice(?int)`; `ProsesService::semua(bool $coba, bool $ikutPemetaan)`; command + schedule 04.30.
- [x] **6. Triggers** in Billing, Piutang, Retur, InvoiceEdit, Omset, FinanceTransaction.
- [x] **7. Kas & Bank** service + page, attachments, bulk approval, transfer between companies, pencairan.
- [x] **8. Tutup Kasir** service + page.
- [x] **9. Perlu Dicek** page, comparison per day and clinic, menu count.
- [x] **10. Piutang & Paket Awal** tab, mapping to another company's account, Tutup Bulan rules, Jurnal list changes.
- [x] **11. Tests** for every event in the spec; night run after live journals changes nothing.
- [x] **12. Browser test** through the real Billing page, Bayar timing before/after, dummy data, update notes, memory.
