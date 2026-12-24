# Kode promo / e-voucher + pencatatan promo di invoice (rancangan, menunggu persetujuan)

**Tujuan:** Marketing membuat sejumlah kode per promo dan mencetaknya sebagai voucher; kasir memasukkan kode di billing untuk
memberi potongan; hasil promo di campaign dihitung dari invoice, bukan perkiraan.

## Keputusan rancangan
- Promo punya cara pakai: **otomatis** (seperti sekarang, default semua promo lama) atau **pakai kode** (diskon hanya berlaku kalau kodenya dimasukkan).
- Satu kode = satu kali pakai. Kode acak `AWALAN-XXXXXX` tanpa huruf/angka yang mirip (0/O, 1/I/L), unik di database. Maks 500 per sekali buat, bisa ditambah lagi.
- Potongan: per item promo (sistem yang ada) dan/atau potongan total tagihan (% atau Rp, dengan minimal belanja opsional).
- Masa berlaku = periode promo; tanggal selesai wajib untuk promo berkode. Dicek di server saat kode dimasukkan, menurut tanggal hari itu.
- Kode terikat ke kunjungan saat dimasukkan, "terpakai" saat pembayaran diproses. Dilepas dari billing / kunjungan batal = tersedia lagi. Batal Bayar = kembali ke terikat.
- Dua kasir memasukkan kode yang sama: baris voucher dikunci, yang kedua ditolak.
- Diskon manual pada item tidak ditimpa. Satu kode per kunjungan.
- Gambar voucher per promo (JPG/PNG); kode, QR dan masa berlaku ditambahkan sistem. Cetak PDF A4 dengan garis potong; unduh satu gambar per kode.
- Kode yang sudah terikat / terpakai tidak bisa dihapus; promo dengan kode terpakai tidak bisa dihapus.

## Database (perlu izin; satu migration, semua kolom baru nullable / punya default)
- `marketing_promos`: `cara_pakai`, `potongan_tipe`, `potongan_nilai`, `min_belanja`, `voucher_image`
- baru `marketing_promo_vouchers`: `promo_id`, `kode` unik, `visitation_id`, `invoice_id`, `diklaim_oleh`, `diklaim_at`, `dipakai_at`
- `finance_billing`, `finance_invoice_items`: `promo_id` (promo yang memberi diskon baris itu)

## Titik sentuh billing
- `BillingController::getApplicablePromoItemsForCandidates` (promo berkode hanya kalau kodenya terikat ke kunjungan), penerapan promo di `create`,
  `expectedGrandTotal`, `upsertInvoiceInternal` (simpan promo_id, tandai terpakai), `voidInvoicePayment`, pembatalan kunjungan.

## Setelah itu
- `ProgramRealisasi`: item/omset promo dari `finance_invoice_items.promo_id` (invoice lama tetap "perkiraan"); omset event dari invoice pasien event.
- Tahap 3: biaya vs hasil per campaign, perbandingan campaign, salin campaign.

## Tidak termasuk
Kode umum yang dipakai banyak orang (mis. GLOW2027), batas per pasien, voucher berbayar.
