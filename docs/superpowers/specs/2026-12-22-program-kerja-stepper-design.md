# Program Kerja — detail lebih bersih + form stepper

Tanggal: 2026-12-22 · Status: disetujui user ("coba dengan stepper" → opsi A)

## Intent
Halaman detail Program Kerja terasa makin tidak clean: lebar dibatasi 1180px, tab Campaign berupa
timeline + accordion yang susah dibaca, dan form Program / Campaign menumpuk semuanya di satu modal.
User ingin tampilan tabel (DataTables) dengan ikon/logo yang rapi, halaman full width, dan form yang
diisi langkah demi langkah sesuai alurnya.

## Goals
- Detail program full width; header dengan logo unit + 4 kartu ringkas berikon (Capaian, Anggaran,
  Terpakai, Campaign).
- Tab Target: isi tetap (user bilang sudah ok), hanya ikut gaya baru.
- Tab Campaign: DataTable (Campaign, Periode, Status, isi per jenis dengan ikon, Capaian, Anggaran,
  Terpakai) + pencarian. Klik baris → halaman campaign sendiri.
- Halaman campaign (Program › Campaign): header + kartu ringkas, tabel item (ikon jenis, nama, periode,
  target/capaian, biaya/terpakai), target & biaya umum, evaluasi, riwayat, aksi workflow.
- Tab Anggaran: DataTable dengan baris grup + total.
- Form Program = halaman stepper 3 langkah: ① Info (nama, unit, tujuan, periode, PIC, proposal)
  → ② Target besar → ③ Biaya umum + ringkasan → Simpan.
- Form Campaign = halaman stepper 4 langkah: ① Info → ② Pilih event/promo/konten → ③ Target & biaya
  per item + target/biaya umum → ④ Ringkasan (anggaran, target vs target besar program) → Simpan.

## Non-goals / anti-goals
- Tidak mengubah data, API JSON, aturan approval, atau perhitungan realisasi.
- Tidak ada migration.
- Tidak boleh kehilangan isian saat pindah langkah (Kembali/Lanjut di halaman yang sama, tanpa reload).
- Daftar Program Kerja (index) tidak dirombak di pekerjaan ini.

## Approaches
- **A. Halaman sendiri + stepper (dipilih).** Lega untuk daftar item & biaya per item; URL bisa dibuka
  ulang. Pindah halaman dari detail.
- B. Modal yang dibagi per langkah. Lebih cepat dibuat, tetapi tetap sempit untuk langkah item.
- C. Tetap satu modal, hanya dirapikan. Tidak menjawab permintaan "steps by steps".

## Keputusan builder (my calls)
- Route halaman baru (GET, view saja): `/marketing/program/baru`, `/marketing/program/{id}/edit`,
  `/marketing/program/{id}/campaign/baru`, `/marketing/program/{id}/campaign/{cid}` (detail),
  `/marketing/program/{id}/campaign/{cid}/edit`. Simpan tetap ke endpoint JSON yang ada.
  Rute campaign detail/edit memakai rute JSON yang sama dibedakan dengan `Accept`/`wantsJson`
  bila perlu, atau nama path terpisah (`/lihat`) bila bentrok.
- Validasi per langkah di sisi klien sebelum Lanjut; validasi server tetap otoritatif — error server
  membawa user ke langkah yang relevan.
- Logo unit: logo klinik dari Klinik Setting bila ada, jika tidak inisial berwarna brand.
- Ikon: Font Awesome yang sudah dipakai (flag/percent/photo-video, bullseye, wallet, receipt, layer-group).
- Modal `#pgForm` / `#cgForm` dihapus; tombol "Program" / "Edit" / "Campaign" menjadi link ke halaman stepper.
- Modal "Isi hasil" tetap (form pendek, bukan bagian alur pembuatan).
- Setelah ganti route: `php artisan route:cache`.
