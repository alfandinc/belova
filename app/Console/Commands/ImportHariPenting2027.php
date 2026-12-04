<?php

namespace App\Console\Commands;

use App\Models\Marketing\HariPenting;
use Illuminate\Console\Command;

/**
 * Hari penting 2027 (requested 2026-12-03): health days, libur nasional & cuti bersama
 * (SKB 3 Menteri 15 Sep 2026) and promo moments. Safe to run again: rows that already
 * exist (same title, or same title + date for one-off rows) are skipped.
 *
 *   php artisan hari-penting:import-2027 --dry-run
 *   php artisan hari-penting:import-2027
 *   php artisan hari-penting:import-2027 --perbarui-keterangan   (musim lama ikut dapat keterangan "Baik untuk")
 */
class ImportHariPenting2027 extends Command
{
    protected $signature = 'hari-penting:import-2027 {--dry-run : Tampilkan saja, tidak menyimpan}'
        . ' {--perbarui-keterangan : Musim yang sudah ada: ganti keterangannya dengan versi preset ("Baik untuk")}';

    protected $description = 'Input hari penting 2027 (hari kesehatan, libur nasional & cuti bersama, momen promo, musim)';

    private const DENTAL = 'Belova Dental Care';
    private const SKIN = 'Belova Skin';

    /**
     * [start, end|null, title, kategori, berulang tiap tahun, ingatkan H-x, brand|null, description|null]
     */
    private function rows(): array
    {
        $kes = 'Hari Kesehatan';
        $nas = 'Hari Nasional';
        $lib = 'Libur Nasional';
        $promo = 'Momen Promo';
        $int = 'Event Internal';
        $musim = HariPenting::MUSIM;

        return [
            // ---- Hari kesehatan (tanggal tetap → berulang tiap tahun)
            ['2027-01-25', null, 'Hari Gizi Nasional', $kes, true, 14, null, null],
            ['2027-02-04', null, 'Hari Kanker Sedunia', $kes, true, 14, null, null],
            ['2027-02-15', null, 'Hari Kanker Anak Internasional', $kes, true, 14, null, null],
            ['2027-03-03', null, 'Hari Pendengaran Sedunia', $kes, true, 14, null, null],
            ['2027-03-04', null, 'Hari Obesitas Sedunia', $kes, true, 14, null, null],
            ['2027-03-17', null, 'Hari Perawat Nasional', $int, true, 7, null, 'HUT PPNI — apresiasi perawat.'],
            ['2027-03-20', null, 'Hari Kesehatan Mulut Sedunia', $kes, true, 14, self::DENTAL, 'World Oral Health Day.'],
            ['2027-03-24', null, 'Hari Tuberkulosis Sedunia', $kes, true, 14, null, null],
            ['2027-04-02', null, 'Hari Peduli Autisme Sedunia', $kes, true, 14, null, null],
            ['2027-04-07', null, 'Hari Kesehatan Sedunia', $kes, true, 14, null, 'Ulang tahun WHO.'],
            ['2027-04-11', null, 'Hari Parkinson Sedunia', $kes, true, 14, null, null],
            ['2027-04-17', null, 'Hari Hemofilia Sedunia', $kes, true, 14, null, null],
            ['2027-04-25', null, 'Hari Malaria Sedunia', $kes, true, 14, null, null],
            ['2027-04-28', null, 'Hari Keselamatan dan Kesehatan Kerja (K3) Sedunia', $int, true, 7, null, null],
            ['2027-05-05', null, 'Hari Kebersihan Tangan Sedunia', $kes, true, 14, null, 'Juga Hari Bidan Internasional.'],
            ['2027-05-08', null, 'Hari Thalasemia Sedunia', $kes, true, 14, null, null],
            ['2027-05-12', null, 'Hari Perawat Internasional', $int, true, 7, null, null],
            ['2027-05-17', null, 'Hari Hipertensi Sedunia', $kes, true, 14, null, null],
            ['2027-05-31', null, 'Hari Tanpa Tembakau Sedunia', $kes, true, 14, null, null],
            ['2027-06-01', null, 'Hari Susu Sedunia', $kes, true, 14, null, null],
            ['2027-06-14', null, 'Hari Donor Darah Sedunia', $kes, true, 14, null, null],
            ['2027-06-24', null, 'Hari Bidan Nasional', $int, true, 7, null, 'HUT IBI.'],
            ['2027-06-25', null, 'Hari Vitiligo Sedunia', $kes, true, 14, self::SKIN, null],
            ['2027-06-26', null, 'Hari Anti Narkotika Internasional', $kes, true, 14, null, null],
            ['2027-07-28', null, 'Hari Hepatitis Sedunia', $kes, true, 14, null, null],
            ['2027-08-01', '2027-08-07', 'Pekan ASI Sedunia', $kes, true, 14, null, null],
            ['2027-09-10', null, 'Hari Pencegahan Bunuh Diri Sedunia', $kes, true, 14, null, null],
            ['2027-09-12', null, 'Hari Kesehatan Gigi Nasional', $kes, true, 14, self::DENTAL, null],
            ['2027-09-14', null, 'Hari Dermatitis Atopik Sedunia', $kes, true, 14, self::SKIN, null],
            ['2027-09-21', null, 'Hari Alzheimer Sedunia', $kes, true, 14, null, null],
            ['2027-09-25', null, 'Hari Farmasi Sedunia', $int, true, 7, null, 'Apresiasi apoteker / tim farmasi.'],
            ['2027-09-29', null, 'Hari Jantung Sedunia', $kes, true, 14, null, null],
            ['2027-10-01', '2027-10-31', 'Bulan Peduli Kanker Payudara', $kes, true, 14, null, 'Pink October — sebulan penuh.'],
            ['2027-10-10', null, 'Hari Kesehatan Jiwa Sedunia', $kes, true, 14, null, null],
            ['2027-10-15', null, 'Hari Cuci Tangan Pakai Sabun Sedunia', $kes, true, 14, null, null],
            ['2027-10-16', null, 'Hari Pangan Sedunia', $kes, true, 14, null, null],
            ['2027-10-20', null, 'Hari Osteoporosis Sedunia', $kes, true, 14, null, null],
            ['2027-10-24', null, 'Hari Dokter Nasional', $int, true, 7, null, 'HUT IDI — apresiasi dokter.'],
            ['2027-10-29', null, 'Hari Stroke Sedunia', $kes, true, 14, null, null],
            ['2027-10-29', null, 'Hari Psoriasis Sedunia', $kes, true, 14, self::SKIN, null],
            ['2027-11-08', null, 'Hari Radiologi Sedunia', $kes, true, 14, null, null],
            ['2027-11-12', null, 'Hari Kesehatan Nasional', $kes, true, 14, null, 'Juga Hari Pneumonia Sedunia.'],
            ['2027-11-14', null, 'Hari Diabetes Sedunia', $kes, true, 14, null, null],
            ['2027-12-01', null, 'Hari AIDS Sedunia', $kes, true, 14, null, null],
            ['2027-12-03', null, 'Hari Disabilitas Internasional', $kes, true, 14, null, null],
            ['2027-12-12', null, 'Hari Cakupan Kesehatan Semesta (UHC Day)', $kes, true, 14, null, null],

            // ---- Hari kesehatan dengan aturan hari (tanggal berubah tiap tahun → khusus 2027)
            ['2027-01-31', null, 'Hari Kusta Sedunia 2027', $kes, false, 14, self::SKIN, 'Minggu terakhir Januari.'],
            ['2027-02-28', null, 'Hari Penyakit Langka 2027', $kes, false, 14, null, 'Hari terakhir Februari.'],
            ['2027-03-11', null, 'Hari Ginjal Sedunia 2027', $kes, false, 14, null, 'Kamis ke-2 Maret.'],
            ['2027-05-04', null, 'Hari Asma Sedunia 2027', $kes, false, 14, null, 'Selasa pertama Mei.'],
            ['2027-10-14', null, 'Hari Penglihatan Sedunia 2027', $kes, false, 14, null, 'Kamis ke-2 Oktober.'],

            // ---- Libur nasional tanggal tetap (berulang) — judul sama dengan preset
            ['2027-01-01', null, 'Tahun Baru Masehi', $lib, true, 7, null, null],
            ['2027-05-01', null, 'Hari Buruh', $lib, true, 7, null, null],
            ['2027-06-01', null, 'Hari Lahir Pancasila', $lib, true, 7, null, null],
            ['2027-08-17', null, 'HUT Kemerdekaan RI', $lib, true, 14, null, null],
            ['2027-12-25', null, 'Hari Raya Natal', $lib, true, 14, null, null],

            // ---- Libur nasional & cuti bersama 2027 (SKB 3 Menteri, 15 Sep 2026) — tidak berulang
            ['2027-01-05', null, 'Isra Mikraj 1448 H', $lib, false, 7, null, null],
            ['2027-02-05', '2027-02-06', 'Tahun Baru Imlek 2578', $lib, false, 14, null, 'Cuti bersama 5 Feb, libur nasional 6 Feb.'],
            ['2027-03-08', null, 'Hari Suci Nyepi (Tahun Baru Saka 1949)', $lib, false, 7, null, null],
            ['2027-03-09', '2027-03-15', 'Idul Fitri 1448 H', $lib, false, 30, null, 'Libur nasional 10–11 Mar; cuti bersama 9, 12 & 15 Mar. Atur jadwal operasional klinik.'],
            ['2027-03-25', '2027-03-28', 'Wafat Yesus Kristus & Paskah', $lib, false, 7, null, 'Cuti bersama 25 Mar, libur nasional 26 Mar (Wafat) & 28 Mar (Paskah).'],
            ['2027-05-06', null, 'Kenaikan Yesus Kristus', $lib, false, 7, null, null],
            ['2027-05-17', '2027-05-18', 'Idul Adha 1448 H', $lib, false, 14, null, 'Libur nasional 17 Mei, cuti bersama 18 Mei.'],
            ['2027-05-19', '2027-05-20', 'Hari Raya Waisak 2571 BE', $lib, false, 7, null, 'Cuti bersama 19 Mei, libur nasional 20 Mei.'],
            ['2027-06-06', null, 'Tahun Baru Islam 1449 H', $lib, false, 7, null, null],
            ['2027-08-15', null, 'Maulid Nabi Muhammad SAW', $lib, false, 7, null, null],
            ['2027-12-24', null, 'Cuti Bersama Natal', $lib, false, 7, null, null],
            ['2027-12-26', null, 'Isra Mikraj 1449 H', $lib, false, 7, null, '2027 punya dua Isra Mikraj (Januari & Desember).'],

            // ---- Momen promo
            ['2027-02-08', null, 'Awal Ramadan 1448 H (perkiraan)', $promo, false, 30, null, 'Perkiraan — tunggu sidang isbat. Siapkan promo Ramadan & paket glowing menjelang Lebaran.'],
            ['2027-02-14', null, 'Hari Valentine', $promo, true, 14, null, null],
            ['2027-03-08', null, 'Hari Perempuan Internasional', $promo, true, 14, null, null],
            ['2027-04-21', null, 'Hari Kartini', $nas, true, 14, null, null],
            ['2027-12-22', null, 'Hari Ibu', $promo, true, 14, null, null],
            ['2027-02-02', null, 'Promo Tanggal Kembar 2.2', $promo, true, 7, null, null],
            ['2027-03-03', null, 'Promo Tanggal Kembar 3.3', $promo, true, 7, null, null],
            ['2027-04-04', null, 'Promo Tanggal Kembar 4.4', $promo, true, 7, null, null],
            ['2027-05-05', null, 'Promo Tanggal Kembar 5.5', $promo, true, 7, null, null],
            ['2027-06-06', null, 'Promo Tanggal Kembar 6.6', $promo, true, 7, null, null],
            ['2027-07-07', null, 'Promo Tanggal Kembar 7.7', $promo, true, 7, null, null],
            ['2027-08-08', null, 'Promo Tanggal Kembar 8.8', $promo, true, 7, null, null],
            ['2027-09-09', null, 'Promo Tanggal Kembar 9.9', $promo, true, 7, null, null],
            ['2027-10-10', null, 'Promo Tanggal Kembar 10.10', $promo, true, 7, null, null],
            ['2027-11-11', null, 'Promo Tanggal Kembar 11.11', $promo, true, 7, null, null],
            ['2027-12-12', null, 'Promo Tanggal Kembar 12.12 (Harbolnas)', $promo, true, 14, null, null],

            // ---- Musim (Rencana Tahunan, added 2026-12-03; health seasons + "Baik untuk" added 2026-12-04).
            //      Description = why it matters, then a "Baik untuk:" line (items split by ";"): the page lists
            //      them under the timeline. Hijriah, school and BMKG season dates are estimates: the team
            //      adjusts them once Kemenag / Dinas Pendidikan Jateng / BMKG publish the official dates.
            ['2026-12-20', '2027-01-05', 'Musim Natal & Tahun Baru (Nataru)', $musim, true, 14, null, "Libur akhir tahun: banyak acara keluarga & pesta, sebagian pasien pergi liburan.\nBaik untuk: promo akhir tahun & paket glowing sebelum pesta; voucher hadiah; konten resolusi sehat tahun baru; atur jadwal libur & jaga dokter"],
            ['2026-12-19', '2027-01-03', 'Libur sekolah semester ganjil', $musim, false, 21, null, "Perkiraan — sesuaikan dengan kalender pendidikan Jawa Tengah 2026/2027. Anak & pelajar punya waktu luang.\nBaik untuk: cek & perawatan gigi anak; perawatan jerawat remaja; imunisasi kejar anak; khitan (jika klinik melayani)"],
            ['2027-02-08', '2027-03-09', 'Ramadan 1448 H', $musim, false, 30, null, "Perkiraan — awal puasa menunggu sidang isbat. Jam kunjungan pasien bergeser ke sore / setelah tarawih.\nBaik untuk: konsultasi puasa aman (diabetes, hipertensi, maag); edukasi bau mulut & scaling gigi; paket glowing menjelang Lebaran; atur jam praktik"],
            ['2027-03-01', '2027-03-09', 'Musim THR', $musim, false, 21, null, "Perkiraan — THR cair paling lambat H-7 Lebaran. Daya beli naik.\nBaik untuk: paket perawatan kulit & gigi sebelum Lebaran; voucher / hampers kesehatan; promo cicilan atau bundling"],
            ['2027-03-03', '2027-03-17', 'Musim Lebaran & mudik', $musim, false, 30, null, "Perkiraan H-7 s.d. H+7 Idul Fitri (10–11 Mar). Banyak pasien & karyawan mudik.\nBaik untuk: atur jadwal operasional & jaga; obat perjalanan (mabuk perjalanan, diare, vitamin); konten tips sehat mudik"],
            ['2027-03-15', '2027-04-04', 'Cek kesehatan pasca-Lebaran', $musim, false, 14, null, "Perkiraan 1–3 minggu setelah Idul Fitri: setelah banyak makan bersantan, manis & berlemak.\nBaik untuk: paket cek gula darah, kolesterol & asam urat; konsultasi gizi / berat badan; konten \"detoks\" pasca-Lebaran"],
            ['2027-03-12', '2027-06-05', 'Musim nikah (Syawal – Dzulhijjah)', $musim, false, 30, null, "Perkiraan Syawal s.d. Dzulhijjah 1448 H. Banyak calon pengantin & keluarganya.\nBaik untuk: paket perawatan kulit pra-nikah; whitening & scaling gigi; vaksin calon pengantin (TT, HPV); skrining kesehatan pranikah"],
            ['2027-02-15', '2027-04-10', 'Vaksin meningitis haji & umrah', $musim, false, 30, null, "Perkiraan — vaksin meningitis wajib bagi jamaah haji, paling lambat 10 hari sebelum berangkat. Umrah ramai lagi mulai Muharram.\nBaik untuk: promo vaksin meningitis & influenza; paket pemeriksaan kesehatan jamaah; kerja sama dengan KBIH / travel umrah"],
            ['2027-04-12', '2027-06-25', 'Musim haji', $musim, false, 30, null, "Perkiraan keberangkatan s.d. kepulangan jamaah (Idul Adha 17 Mei). Cek jadwal resmi Kemenag.\nBaik untuk: pemeriksaan kesehatan pra-haji; obat & vitamin bekal jamaah; cek kesehatan jamaah setelah pulang (batuk, ISPA)"],
            ['2027-06-26', '2027-07-11', 'Libur sekolah semester genap', $musim, false, 30, null, "Perkiraan — sesuaikan dengan kalender pendidikan Jawa Tengah 2026/2027. Libur panjang anak & pelajar.\nBaik untuk: cek & perawatan gigi anak; perawatan jerawat remaja; imunisasi kejar anak; khitan (jika klinik melayani)"],
            ['2027-07-01', '2027-07-31', 'Tahun ajaran baru', $musim, true, 14, null, "Masuk sekolah / kuliah.\nBaik untuk: cek gigi anak; surat keterangan sehat; promo pelajar & mahasiswa"],
            ['2027-09-09', '2027-12-12', 'Musim belanja online (9.9 – 12.12)', $musim, true, 14, null, "Rangkaian promo tanggal kembar e-commerce: 9.9, 10.10, 11.11, 12.12.\nBaik untuk: flash sale skincare & produk; voucher perawatan; promo bundling"],
            ['2027-12-18', '2028-01-02', 'Libur sekolah semester ganjil', $musim, false, 21, null, "Perkiraan — sesuaikan dengan kalender pendidikan Jawa Tengah 2027/2028. Anak & pelajar punya waktu luang.\nBaik untuk: cek & perawatan gigi anak; perawatan jerawat remaja; imunisasi kejar anak; khitan (jika klinik melayani)"],

            // ---- Musim kesehatan (2026-12-04): perkiraan pola tahunan Jawa Tengah; geser sesuai prakiraan musim BMKG
            //      (rilis ±Februari untuk kemarau, ±Agustus untuk hujan). Vaksin dipromosikan 1–2 bulan sebelum puncak.
            ['2026-11-16', '2027-02-28', 'Musim hujan', $musim, true, 30, null, "Perkiraan — curah hujan tinggi, genangan & banjir.\nBaik untuk: edukasi & cek leptospirosis, diare, ISPA; perawatan jamur kulit & kutu air; obat batuk pilek & diare; vitamin daya tahan"],
            ['2027-01-01', '2027-04-30', 'Puncak DBD (demam berdarah)', $musim, true, 60, null, "Kasus demam berdarah biasanya memuncak Januari – April. Mulai promosi vaksin & edukasi sejak Oktober – Desember.\nBaik untuk: vaksin dengue (jika tersedia); cek darah lengkap / trombosit; edukasi 3M Plus; stok cairan infus & obat demam"],
            ['2027-03-01', '2027-04-30', 'Pancaroba (hujan ke kemarau)', $musim, true, 30, null, "Perkiraan peralihan musim — cuaca berubah-ubah, daya tahan tubuh turun.\nBaik untuk: vaksin influenza; stok obat flu, batuk & ISPA; vitamin & suplemen; konten jaga imun"],
            ['2027-05-01', '2027-09-14', 'Musim kemarau', $musim, true, 30, null, "Perkiraan — udara kering, panas & berdebu; sinar matahari kuat.\nBaik untuk: sunscreen & treatment flek / kusam; pelembap kulit kering & bibir pecah; edukasi ISPA karena debu & dehidrasi"],
            ['2027-09-15', '2027-11-15', 'Pancaroba (kemarau ke hujan)', $musim, true, 30, null, "Perkiraan peralihan musim — cuaca berubah-ubah, nyamuk mulai banyak.\nBaik untuk: vaksin influenza; mulai promosi vaksin dengue sebelum puncak DBD; stok obat flu, batuk & ISPA; vitamin & suplemen"],
            ['2027-01-05', '2027-03-31', 'Musim MCU karyawan', $musim, true, 30, null, "Awal tahun anggaran: perusahaan & instansi menjadwalkan medical check-up.\nBaik untuk: tawarkan paket MCU korporat; kerja sama perusahaan sekitar klinik; paket cek lab & rontgen"],
            ['2027-02-01', '2027-03-31', 'Musim wisuda (Feb – Mar)', $musim, true, 30, self::SKIN, "Periode wisuda kampus gelombang awal tahun.\nBaik untuk: paket wajah glowing sebelum wisuda; whitening & scaling gigi; promo mahasiswa"],
            ['2027-08-01', '2027-09-30', 'Musim wisuda (Agu – Sep)', $musim, true, 30, self::SKIN, "Periode wisuda kampus gelombang pertengahan tahun.\nBaik untuk: paket wajah glowing sebelum wisuda; whitening & scaling gigi; promo mahasiswa"],
            ['2027-06-01', '2027-07-15', 'Persiapan masuk sekolah', $musim, true, 30, null, "Orang tua menyiapkan anak masuk sekolah / kuliah.\nBaik untuk: surat keterangan sehat; cek gigi & mata anak; imunisasi kejar; MCU calon mahasiswa"],
            ['2027-08-01', '2027-08-31', 'BIAS campak & DT', $musim, true, 30, null, "Bulan Imunisasi Anak Sekolah (Agustus) di sekolah dasar.\nBaik untuk: edukasi imunisasi anak; layanan imunisasi kejar bagi yang terlewat; konten jadwal imunisasi"],
            ['2027-11-01', '2027-11-30', 'BIAS Td & HPV', $musim, true, 30, null, "Bulan Imunisasi Anak Sekolah (November) di sekolah dasar.\nBaik untuk: promo vaksin HPV mandiri (remaja & dewasa); edukasi kanker serviks; imunisasi kejar Td"],
        ];
    }

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $update = (bool) $this->option('perbarui-keterangan');
        $existing = HariPenting::get(['id', 'title', 'kategori', 'start_date', 'berulang_tahunan', 'description']);
        $titles = $existing->where('berulang_tahunan', true)->map(fn ($r) => mb_strtolower(trim($r->title)))->values()->all();
        $added = 0;
        $updated = 0;
        $skipped = [];

        foreach ($this->rows() as [$start, $end, $title, $kategori, $yearly, $lead, $brand, $desc]) {
            $key = mb_strtolower(trim($title));
            // yearly: one row per name is enough; one-off: same name on the same date
            $dup = $yearly
                ? in_array($key, $titles, true)
                : $existing->contains(fn ($r) => mb_strtolower(trim($r->title)) === $key && $r->start_date->toDateString() === $start);
            if ($dup) {
                // only musim rows get their description refreshed, and only when asked: the team may have edited it
                if ($update && $kategori === HariPenting::MUSIM && $desc) {
                    $rows = $existing->filter(fn ($r) => $r->kategori === HariPenting::MUSIM && mb_strtolower(trim($r->title)) === $key
                        && ($yearly || $r->start_date->toDateString() === $start) && $r->description !== $desc);
                    foreach ($rows as $r) {
                        if (!$dry) {
                            HariPenting::whereKey($r->id)->update(['description' => $desc]);
                        }
                        $updated++;
                    }
                }
                $skipped[] = $title;
                continue;
            }
            if (!$dry) {
                HariPenting::create([
                    'title' => $title,
                    'kategori' => $kategori,
                    'brand' => $brand,
                    'start_date' => $start,
                    'end_date' => $end,
                    'berulang_tahunan' => $yearly,
                    'ingatkan_hari' => $lead,
                    'description' => $desc,
                    'all_day' => true,
                ]);
            }
            $titles[] = $key;
            $added++;
        }

        $this->info(($dry ? '[dry-run] akan ditambahkan: ' : 'Ditambahkan: ') . $added);
        if ($update) {
            $this->info(($dry ? '[dry-run] keterangan musim akan diperbarui: ' : 'Keterangan musim diperbarui: ') . $updated);
        }
        if ($skipped) {
            $this->line('Dilewati (sudah ada): ' . count($skipped) . ' — ' . implode(', ', $skipped));
        }

        return self::SUCCESS;
    }
}
