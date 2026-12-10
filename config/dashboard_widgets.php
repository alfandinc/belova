<?php

/*
|--------------------------------------------------------------------------
| Home dashboard widgets
|--------------------------------------------------------------------------
|
| Widgets live in code so local and production always have the same set. Who sees a widget is not set
| here: each widget gets the Spatie permission "dashboard.widget.{key}", which is given to roles on
| Admin Panel > Widget Dashboard. A user sees every widget any of their roles has, ordered by "order".
|
| key          => stable id (used in the permission name and DOM ids; never rename once in production)
| name         => title shown on the widget and the admin page
| icon         => Feather icon name
| class        => App\Support\Dashboard\Widgets\Widget that returns the data ($widget->data in the view)
| view         => Blade view, built from the x-dash.* components so every widget looks the same
| span         => Bootstrap columns on large screens (1-12); widgets flow left to right and wrap
| group        => dashboard section (App\Support\Dashboard\DashboardWidgets::GROUPS: operasional, keuangan,
|                 penjualan, pasien, marketing, sdm, kos, lainnya); sections follow GROUPS order
| order        => position inside its group, lowest first
| uses_period  => true when the widget follows the dashboard date range (the filter shows only then)
|
| Suggested roles are a starting point for the admin page, nothing more.
|
*/

use App\Support\Dashboard\Widgets;

return [
    // "Perlu Perhatian" is not a widget: it is the bell in the topbar (App\Support\Navigation\AttentionItems)

    // Pelayanan klinik
    'kunjungan_hari_ini' => [
        'group' => 'operasional',
        'name' => 'Kunjungan Hari Ini',
        'description' => 'Antrian, pasien selesai, dan per klinik hari ini. Dokter hanya melihat pasiennya sendiri. Saran: Pendaftaran, Perawat, Dokter, Beautician.',
        'icon' => 'activity',
        'class' => Widgets\KunjunganHariIniWidget::class,
        'view' => 'dashboard.custom_widgets.kunjungan_hari_ini_widget',
        'span' => 6,
        'order' => 20,
    ],
    'jadwal_dokter' => [
        'group' => 'operasional',
        'name' => 'Dokter Praktik Hari Ini',
        'description' => 'Jadwal praktik dokter hari ini, siapa yang sedang praktik, dan jumlah pasiennya. Saran: Pendaftaran, Perawat, Kasir.',
        'icon' => 'user-check',
        'class' => Widgets\JadwalDokterWidget::class,
        'view' => 'dashboard.custom_widgets.jadwal_dokter_widget',
        'span' => 6,
        'order' => 30,
    ],
    'resep_farmasi' => [
        'group' => 'operasional',
        'name' => 'E-Resep Hari Ini',
        'description' => 'Resep hari ini yang belum dan sudah diproses farmasi. Saran: Farmasi.',
        'icon' => 'file-text',
        'class' => Widgets\ResepFarmasiWidget::class,
        'view' => 'dashboard.custom_widgets.resep_farmasi_widget',
        'span' => 6,
        'order' => 40,
    ],
    'stok_obat' => [
        'group' => 'operasional',
        'name' => 'Stok Obat',
        'description' => 'Obat kritis / perlu dipesan dan batch yang segera kedaluwarsa. Saran: Farmasi.',
        'icon' => 'package',
        'class' => Widgets\StokObatWidget::class,
        'view' => 'dashboard.custom_widgets.stok_obat_widget',
        'span' => 6,
        'order' => 50,
    ],
    'lab' => [
        'group' => 'operasional',
        'name' => 'Permintaan Lab',
        'description' => 'Permintaan pemeriksaan lab yang menunggu atau sedang diproses. Saran: Lab.',
        'icon' => 'thermometer',
        'class' => Widgets\LabWidget::class,
        'view' => 'dashboard.custom_widgets.lab_widget',
        'span' => 6,
        'order' => 60,
    ],

    // Kasir
    'kasir' => [
        'group' => 'operasional',
        'name' => 'Kasir Hari Ini',
        'description' => 'Uang masuk hari ini (kas: termasuk DP & bayar piutang, dikurangi kembalian & refund) per cara bayar, invoice belum dibayar, dan piutang. Saran: Kasir, Finance.',
        'icon' => 'credit-card',
        'class' => Widgets\KasirWidget::class,
        'view' => 'dashboard.custom_widgets.kasir_widget',
        'span' => 6,
        'order' => 70,
    ],
    // Eksekutif (CEO / Head Manager / Finance). Omset = invoice lunas / sebagian, menurut tanggal bayar.
    'retensi_pasien' => [
        'group' => 'pasien',
        'name' => 'Retensi Pasien',
        'description' => 'Pasien kembali, retensi 30/60/90 hari per kohort, frekuensi kunjungan, pasien berisiko hilang. Saran: Ceo, Head Manager, Marketing.',
        'icon' => 'repeat',
        'class' => Widgets\RetensiPasienWidget::class,
        'view' => 'dashboard.custom_widgets.retensi_pasien_widget',
        'span' => 6,
        'order' => 82,
        'uses_period' => true,
    ],
    'revenue_klinik' => [
        'group' => 'keuangan',
        'name' => 'Omset dan Target',
        'description' => 'Per klinik: MTD dan YTD, growth, pencapaian target bulan dan tahun. Saran: Ceo, Head Manager, Finance.',
        'icon' => 'bar-chart-2',
        'class' => Widgets\RevenueKlinikWidget::class,
        'view' => 'dashboard.custom_widgets.revenue_klinik_widget',
        'span' => 12,
        'order' => 85,
        'uses_period' => true,
    ],
    'sumber_omset' => [
        'group' => 'keuangan',
        'name' => 'Sumber Omset',
        'description' => 'Pie chart omset per kategori (tindakan, obat & produk, konsultasi, lab) dan per metode bayar, lalu per klinik. Saran: Ceo, Head Manager, Finance.',
        'icon' => 'pie-chart',
        'class' => Widgets\SumberOmsetWidget::class,
        'view' => 'dashboard.custom_widgets.sumber_omset_widget',
        'span' => 12,
        'order' => 90,
        'uses_period' => true,
    ],
    'tindakan_terlaris' => [
        'group' => 'penjualan',
        'name' => 'Tindakan Terlaris',
        'description' => 'Tabel tindakan terlaris per klinik (tindakan medis / vaksin / slimming), bisa diurutkan menurut jumlah atau omset. Saran: Ceo, Head Manager, Finance, Marketing.',
        'icon' => 'activity',
        'class' => Widgets\TindakanTerlarisWidget::class,
        'view' => 'dashboard.custom_widgets.best_seller_widget',
        'span' => 12,
        'order' => 91,
        'uses_period' => true,
    ],
    'obat_terlaris' => [
        'group' => 'penjualan',
        'name' => 'Obat & Produk Terlaris',
        'description' => 'Tabel 10 obat & produk terlaris per klinik, bisa diurutkan menurut jumlah atau omset. Saran: Ceo, Head Manager, Finance, Farmasi, Marketing.',
        'icon' => 'shopping-bag',
        'class' => Widgets\ObatTerlarisWidget::class,
        'view' => 'dashboard.custom_widgets.best_seller_widget',
        'span' => 12,
        'order' => 92,
        'uses_period' => true,
    ],
    'lab_terlaris' => [
        'group' => 'penjualan',
        'name' => 'Lab Terlaris',
        'description' => 'Tabel 10 pemeriksaan lab terlaris per klinik (termasuk MCU), bisa diurutkan menurut jumlah atau omset. Saran: Ceo, Head Manager, Finance, Lab.',
        'icon' => 'thermometer',
        'class' => Widgets\LabTerlarisWidget::class,
        'view' => 'dashboard.custom_widgets.best_seller_widget',
        'span' => 12,
        'order' => 93,
        'uses_period' => true,
    ],
    'akuisisi_pasien' => [
        'group' => 'marketing',
        'name' => 'Pasien Baru & Referral',
        'description' => 'Pasien baru dan growth-nya, sumber referral beserta omsetnya, belanja pasien baru vs lama, tren 12 bulan. Saran: Ceo, Head Manager, Marketing.',
        'icon' => 'user-plus',
        'class' => Widgets\AkuisisiPasienWidget::class,
        'view' => 'dashboard.custom_widgets.akuisisi_pasien_widget',
        'span' => 6,
        'order' => 95,
        'uses_period' => true,
    ],
    'omset_marketing' => [
        'group' => 'marketing',
        'name' => 'Omset Marketing & Sales',
        'description' => 'Omset dan jumlah invoice dari referral yang dipetakan sebagai Marketing & Sales (Admin Panel > Referral Marketing), porsi dari omset, per klinik, per sumber. Saran: Ceo, Head Manager, Marketing.',
        'icon' => 'share-2',
        'class' => Widgets\OmsetMarketingWidget::class,
        'view' => 'dashboard.custom_widgets.omset_marketing_widget',
        'span' => 6,
        'order' => 96,
        'uses_period' => true,
    ],
    'sosial_media' => [
        'group' => 'marketing',
        'name' => 'Sosial Media',
        'description' => 'Laporan Instagram (angka sama dengan Analisa Konten): followers & pertumbuhannya, views, interaksi, konten terbit, engagement rate dibanding periode lalu, per klinik, dan konten dengan views terbanyak. Saran: Ceo, Head Manager, Marketing.',
        'icon' => 'instagram',
        'class' => Widgets\SosialMediaWidget::class,
        'view' => 'dashboard.custom_widgets.sosial_media_widget',
        'span' => 12,
        'order' => 97,
        'uses_period' => true,
    ],
    'kepuasan_pasien' => [
        'group' => 'pasien',
        'name' => 'Kepuasan Pasien',
        'description' => 'Hasil survei layar pasien di kasir: rata-rata rating, persentase pasien puas, sebaran rating, per klinik, serta keluhan & rating rendah terbaru. Saran: Ceo, Head Manager, Manager, Marketing.',
        'icon' => 'smile',
        'class' => Widgets\KepuasanPasienWidget::class,
        'view' => 'dashboard.custom_widgets.kepuasan_pasien_widget',
        'span' => 6,
        'order' => 97,
        'uses_period' => true,
    ],
    'kinerja_dokter' => [
        'group' => 'sdm',
        'name' => 'Kinerja Dokter',
        'description' => 'Per klinik: foto, kunjungan, pasien, omset (dengan growth) dan omset per kunjungan setiap dokter, bisa diurutkan; klik dokter untuk detail layanan, item, tren, dan profil pasiennya. Saran: Ceo, Head Manager.',
        'icon' => 'award',
        'class' => Widgets\KinerjaDokterWidget::class,
        'view' => 'dashboard.custom_widgets.kinerja_dokter_widget',
        'span' => 12,
        'order' => 96,
        'uses_period' => true,
    ],
    'pasien' => [
        'group' => 'pasien',
        'name' => 'Statistik Pasien',
        'description' => 'Per klinik: demografi pasien (usia, jenis kelamin, status), belanja rata-rata, dan sebaran wilayah per provinsi / kab-kota / kecamatan / kelurahan-desa. Saran: Ceo, Head Manager, Marketing.',
        'icon' => 'users',
        'class' => Widgets\PasienWidget::class,
        'view' => 'dashboard.custom_widgets.pasien_widget',
        'span' => 12,
        'order' => 100,
        'uses_period' => true,
    ],

    // Organisasi
    'employee' => [
        'group' => 'sdm',
        'name' => 'Karyawan',
        'description' => 'Karyawan aktif, status kepegawaian, karyawan baru, dan kontrak yang segera berakhir. Saran: Hrd, Ceo, Head Manager.',
        'icon' => 'briefcase',
        'class' => Widgets\EmployeeWidget::class,
        'view' => 'dashboard.custom_widgets.employee_widget',
        'span' => 6,
        'order' => 110,
        'uses_period' => true,
    ],
    'daily_journal' => [
        'group' => 'sdm',
        'name' => 'Daily Journal',
        'description' => 'Progres task periode terpilih; manajer bisa melihat task timnya. Saran: semua role.',
        'icon' => 'book-open',
        'class' => Widgets\DailyJournalWidget::class,
        'view' => 'dashboard.custom_widgets.daily_journal_widget',
        'span' => 6,
        'order' => 120,
        'uses_period' => true,
    ],
    'ulang_tahun' => [
        'group' => 'sdm',
        'name' => 'Ulang Tahun',
        'description' => 'Rekan kerja yang berulang tahun hari ini dan 7 hari ke depan. Saran: semua role.',
        'icon' => 'gift',
        'class' => Widgets\UlangTahunWidget::class,
        'view' => 'dashboard.custom_widgets.ulang_tahun_widget',
        'span' => 6,
        'order' => 130,
    ],
    'sewa_kos' => [
        'group' => 'kos',
        'name' => 'Sewa Kos BCL',
        'description' => 'Sewa kamar yang habis 7 hari ke depan (dengan link WhatsApp penyewa), okupansi, dan piutang sewa. Saran: Kos.',
        'icon' => 'key',
        'class' => Widgets\SewaKosWidget::class,
        'view' => 'dashboard.custom_widgets.sewa_kos_widget',
        'span' => 12,
        'order' => 135,
    ],
    'ringkasan_kos' => [
        'group' => 'kos',
        'name' => 'Ringkasan Kos BCL',
        'description' => 'Okupansi dan status kamar hari ini, kas masuk/keluar sesuai periode (dibanding periode lalu), piutang sewa, dan daftar yang perlu ditindak (lewat masa sewa, habis ≤ 7 hari, belum lunas, inventaris telat dirawat). Saran: Kos, Admin.',
        'icon' => 'home',
        'class' => Widgets\RingkasanKosWidget::class,
        'view' => 'dashboard.custom_widgets.ringkasan_kos_widget',
        'span' => 12,
        'order' => 134,
        'uses_period' => true,
    ],
    'buku_menu' => [
        'group' => 'operasional',
        'name' => 'Buku Menu',
        'description' => 'Cari harga obat, tindakan, dan pemeriksaan lab. Saran: Pendaftaran, Kasir, Marketing, Beautician.',
        'icon' => 'book',
        'view' => 'dashboard.custom_widgets.buku_menu_widget',
        'span' => 6,
        'order' => 140,
    ],
];
