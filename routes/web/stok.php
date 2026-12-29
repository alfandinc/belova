<?php

use App\Http\Controllers\ERM\FakturBeliController;
use App\Http\Controllers\ERM\FakturReturController;
use App\Http\Controllers\ERM\GudangController;
use App\Http\Controllers\ERM\GudangMappingController;
use App\Http\Controllers\ERM\HargaJualController;
use App\Http\Controllers\ERM\IsiUlangResepController;
use App\Http\Controllers\ERM\KartuStokController;
use App\Http\Controllers\ERM\LaporanPembelianController;
use App\Http\Controllers\ERM\MasterFakturController;
use App\Http\Controllers\ERM\MasterFakturUpdateController;
use App\Http\Controllers\ERM\MutasiGudangController;
use App\Http\Controllers\ERM\MutasiStokController;
use App\Http\Controllers\ERM\ObatController;
use App\Http\Controllers\ERM\ObatHibahController;
use App\Http\Controllers\ERM\ObatKeluarController;
use App\Http\Controllers\ERM\ObatMappingController;
use App\Http\Controllers\ERM\ObatMasukController;
use App\Http\Controllers\ERM\PaketRacikanController;
use App\Http\Controllers\ERM\PemasokController;
use App\Http\Controllers\ERM\PermintaanController;
use App\Http\Controllers\ERM\PrincipalController;
use App\Http\Controllers\ERM\StokGudangController;
use App\Http\Controllers\ERM\StokOpnameController;
use App\Http\Controllers\ERM\ZatAktifController;
use Illuminate\Support\Facades\Route;

/*
| Obat & stok (URLs under /erm): master obat, gudang, faktur, permintaan, mutasi, stok opname.
*/

Route::prefix('erm')->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Kasir|Marketing')->group(function () {
    // Manajemen Stok, Transfer Antar Gudang & Penyesuaian Stok: the ERM roles plus Marketing
    // AJAX endpoint for nilai stok gudang & keseluruhan
    Route::get('/stok-gudang/nilai-stok', [StokGudangController::class, 'getNilaiStok'])->name('erm.stok-gudang.nilai-stok');

    // Export stok gudang to Excel
    Route::get('/stok-gudang/export', [StokGudangController::class, 'exportToExcel'])->name('erm.stok-gudang.export');

    // Warehouse Stock Management
    Route::prefix('stok-gudang')->group(function () {
        Route::get('/', [StokGudangController::class, 'index'])->name('erm.stok-gudang.index');
        Route::get('/data', [StokGudangController::class, 'getData'])->name('erm.stok-gudang.data');
        Route::get('/low-stock', [StokGudangController::class, 'getLowStockData'])->name('erm.stok-gudang.low-stock');
        Route::get('/low-stock/count', [StokGudangController::class, 'getLowStockCount'])->name('erm.stok-gudang.low-stock.count');
        Route::get('/expiring', [StokGudangController::class, 'getExpiringData'])->name('erm.stok-gudang.expiring');
        Route::get('/expiring/count', [StokGudangController::class, 'getExpiringCount'])->name('erm.stok-gudang.expiring.count');
        // Karantina & tindak lanjut stok expired: farmasi / admin only
        Route::middleware('role:Admin|Farmasi')->group(function () {
            Route::post('/expiring/move-to-expired', [StokGudangController::class, 'moveBatchToExpiredGudang'])->name('erm.stok-gudang.expiring.move');
            Route::post('/expiring/move-all-to-expired', [StokGudangController::class, 'moveAllExpiredToGudangExpired'])->name('erm.stok-gudang.expiring.move-all');
            Route::post('/expired-follow-up', [StokGudangController::class, 'storeExpiredFollowUp'])->name('erm.stok-gudang.expired-follow-up');
        });
        Route::get('/expired-follow-up/riwayat', [StokGudangController::class, 'riwayatTindakLanjut'])->name('erm.stok-gudang.expired-follow-up.riwayat');
        Route::get('/berita-acara/{nomor}', [StokGudangController::class, 'beritaAcara'])->name('erm.stok-gudang.berita-acara');
        Route::get('/expiring/batches', [StokGudangController::class, 'getExpiringBatches'])->name('erm.stok-gudang.expiring.batches');
        Route::get('/batch-details', [StokGudangController::class, 'getBatchDetails'])->name('erm.stok-gudang.batch-details');
        // Batch master data (ED, batch name) corrections: stock-managing roles. Quantities change only via Mutasi Stok
        Route::middleware('role:Admin|Farmasi|Beautician|Lab|Marketing')->group(function () {
            Route::post('/update-batch-exp', [StokGudangController::class, 'updateBatchExpiration'])->name('erm.stok-gudang.update-batch-exp');
        });
        Route::get('/audit', [StokGudangController::class, 'auditData'])->name('erm.stok-gudang.audit');
        Route::post('/update-batch-name', [StokGudangController::class, 'updateBatchName'])
            ->middleware('role:Admin|Farmasi|Beautician|Lab|Marketing')
            ->name('erm.stok-gudang.update-batch-name');
        Route::get('/summary', [StokGudangController::class, 'getSummary'])->name('erm.stok-gudang.summary');
    });

    // Kartu stok detail modal on Manajemen Stok
    Route::get('/kartu-stok/detail', [KartuStokController::class, 'detail'])->name('erm.kartustok.detail');

    // Mutasi Gudang Routes
    // Transfer Antar Gudang: same roles as the menu; stok enters only via faktur, hibah or penyesuaian
    Route::prefix('mutasi-gudang')->middleware('role:Admin|Farmasi|Beautician|Lab|Marketing')->group(function () {
        Route::get('/', [MutasiGudangController::class, 'index'])->name('erm.mutasi-gudang.index');
        Route::get('/data', [MutasiGudangController::class, 'data'])->name('erm.mutasi-gudang.data');
        Route::post('/', [MutasiGudangController::class, 'store'])->name('erm.mutasi-gudang.store');
        // Route baru: get data obat sesuai stok di gudang asal
        Route::get('/obat', [MutasiGudangController::class, 'getObatGudang'])->name('erm.mutasi-gudang.obat');

        // Cetak/print mutasi (PDF)
        Route::get('/{id}/print', [MutasiGudangController::class, 'print'])->name('erm.mutasi-gudang.print');

        // Route dengan parameter {id} HARUS DI AKHIR
        Route::get('/{id}', [MutasiGudangController::class, 'show'])->name('erm.mutasi-gudang.show');
        Route::post('/{id}/approve', [MutasiGudangController::class, 'approve'])->name('erm.mutasi-gudang.approve');
        Route::post('/{id}/reject', [MutasiGudangController::class, 'reject'])->name('erm.mutasi-gudang.reject');
    });

    // Saran Isi Ulang Apotek: obat to transfer into the resep gudang, minimum computed from patient usage
    Route::prefix('isi-ulang-resep')->middleware('role:Admin|Farmasi')->group(function () {
        Route::get('/', [IsiUlangResepController::class, 'index'])->name('erm.isi-ulang-resep.index');
        Route::get('/data', [IsiUlangResepController::class, 'data'])->name('erm.isi-ulang-resep.data');
    });

    // Mutasi Stok = stock adjustment document (masuk always waits for approval)
    Route::prefix('mutasi-stok')->middleware('role:Farmasi|Admin|Beautician|Lab|Marketing')->group(function () {
        Route::get('/', [MutasiStokController::class, 'index'])->name('erm.mutasi-stok.index');
        Route::get('/data', [MutasiStokController::class, 'data'])->name('erm.mutasi-stok.data');
        Route::get('/obat', [MutasiStokController::class, 'getObatGudang'])->name('erm.mutasi-stok.obat');
        Route::get('/batches', [MutasiStokController::class, 'batches'])->name('erm.mutasi-stok.batches');
        Route::post('/', [MutasiStokController::class, 'store'])->name('erm.mutasi-stok.store');
        Route::get('/{id}/print', [MutasiStokController::class, 'print'])->name('erm.mutasi-stok.print');
        Route::post('/{id}/cancel', [MutasiStokController::class, 'cancel'])->name('erm.mutasi-stok.cancel');
        Route::post('/{id}/approve', [MutasiStokController::class, 'approve'])->name('erm.mutasi-stok.approve');
        Route::post('/{id}/reject', [MutasiStokController::class, 'reject'])->name('erm.mutasi-stok.reject');
        Route::get('/{id}', [MutasiStokController::class, 'show'])->name('erm.mutasi-stok.show');
    });
});

Route::prefix('erm')->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Kasir|Manager')->group(function () {
    Route::get('fakturretur', [FakturReturController::class, 'index'])->name('erm.fakturretur.index')->middleware('role:Admin|Farmasi');
    Route::get('fakturretur/faktur-options', [FakturReturController::class, 'fakturOptions'])->name('erm.fakturretur.faktur-options')->middleware('role:Admin|Farmasi');
    Route::get('fakturretur/create', [FakturReturController::class, 'create'])->name('erm.fakturretur.create')->middleware('role:Admin|Farmasi');
    Route::post('fakturretur', [FakturReturController::class, 'store'])->name('erm.fakturretur.store')->middleware('role:Admin|Farmasi');
    Route::get('fakturretur/{id}', [FakturReturController::class, 'show'])->name('erm.fakturretur.show')->middleware('role:Admin|Farmasi');
    Route::post('fakturretur/{id}/approve', [FakturReturController::class, 'approve'])->name('erm.fakturretur.approve')->middleware('role:Admin|Farmasi');
    Route::post('fakturretur/{id}/reject', [FakturReturController::class, 'reject'])->name('erm.fakturretur.reject')->middleware('role:Admin|Farmasi');

    // Export FakturBeli items to CSV/Excel-compatible file
    Route::get('/fakturbeli/items/export', [FakturBeliController::class, 'exportItemsExcel'])->name('erm.fakturbeli.items.export')->middleware('role:Admin|Farmasi');

    // Gudang Routes
    Route::prefix('gudang')->group(function () {
        Route::get('/', [GudangController::class, 'index'])->name('erm.gudang.index');
        Route::get('/data', [GudangController::class, 'data'])->name('erm.gudang.data');
        Route::get('/{gudang}', [GudangController::class, 'show'])->name('erm.gudang.show');
        // Master gudang is managed from the admin panel only
        Route::middleware('role:Admin')->group(function () {
            Route::post('/', [GudangController::class, 'store'])->name('erm.gudang.store');
            Route::put('/{gudang}', [GudangController::class, 'update'])->name('erm.gudang.update');
            Route::delete('/{gudang}', [GudangController::class, 'destroy'])->name('erm.gudang.destroy');
        });
    });

    Route::get('/obat-masuk/detail', [ObatMasukController::class, 'detail'])->name('erm.obatmasuk.detail');
    Route::get('/fakturpembelian/{id}/print', [FakturBeliController::class, 'printFaktur'])->name('erm.fakturbeli.print');
    Route::get('/fakturpembelian/{id}/json', [FakturBeliController::class, 'showJson'])->name('erm.fakturbeli.json');

    // DataTables AJAX for Mutasi Obat Masuk
    Route::get('/obat-masuk/data', [ObatMasukController::class, 'data'])->name('erm.obatmasuk.data');

    // Mutasi Obat Masuk
    Route::get('/obat-masuk', [ObatMasukController::class, 'index'])->name('erm.obatmasuk.index');

    // Add PUT/PATCH route for updating Obat
    Route::put('/obat/{id}', [ObatController::class, 'update'])->name('erm.obat.update');
    Route::patch('/obat/{id}', [ObatController::class, 'update']);

    // Export Obat data to Excel
    Route::get('/obat/export-excel', [ObatController::class, 'exportExcel'])->name('erm.obat.export-excel');

    // Harga jual obat: margin per obat and price changes with approval (Farmasi/Admin propose, Admin/Finance approve)
    Route::redirect('/monitor-profit', '/erm/harga-jual');
    Route::prefix('harga-jual')->middleware('role:Admin|Farmasi|Finance')->group(function () {
        Route::get('/', [HargaJualController::class, 'index'])->name('erm.harga-jual.index');
        Route::get('/data', [HargaJualController::class, 'data'])->name('erm.harga-jual.data');
        Route::get('/pengajuan', [HargaJualController::class, 'pengajuanData'])->name('erm.harga-jual.pengajuan');
        Route::get('/obat/{obat}/riwayat', [HargaJualController::class, 'riwayat'])->name('erm.harga-jual.riwayat');
        Route::post('/pengajuan', [HargaJualController::class, 'store'])->middleware('role:Admin|Farmasi')->name('erm.harga-jual.store');
        Route::post('/pengajuan/{id}/batal', [HargaJualController::class, 'batal'])->middleware('role:Admin|Farmasi')->name('erm.harga-jual.batal');
        Route::post('/pengajuan/approve', [HargaJualController::class, 'approve'])->middleware('role:Admin|Finance')->name('erm.harga-jual.approve');
        // HNA / HPP that look wrong: recalculated from the latest faktur, Admin only
        Route::post('/hitung-ulang', [HargaJualController::class, 'hitungUlang'])->middleware('role:Admin')->name('erm.harga-jual.hitung-ulang');
        Route::post('/pengajuan/{id}/reject', [HargaJualController::class, 'reject'])->middleware('role:Admin|Finance')->name('erm.harga-jual.reject');
    });

    // Inline update stok fisik for hasil stok opname
    Route::post('stokopname-item/{id}/update-stok-fisik', [StokOpnameController::class, 'updateStokFisik'])->middleware('role:Admin|Farmasi|Beautician|Lab')->name('erm.stokopnameitem.update-stok-fisik');
    Route::get('stokopname-item/{id}/temuan-history', [StokOpnameController::class, 'getTemuanHistory'])->middleware('role:Admin|Farmasi|Beautician|Lab')->name('erm.stokopnameitem.temuan-history');

    // Record-only temuan entries (added from modal)
    Route::post('stokopname-item/{id}/add-temuan-record', [StokOpnameController::class, 'addTemuanRecord'])->middleware('role:Admin|Farmasi|Beautician|Lab')->name('erm.stokopnameitem.add-temuan-record');

    // AJAX endpoints for select2 (controller)
    Route::get('ajax/obat', [MasterFakturController::class, 'ajaxObat'])->middleware('role:Admin|Farmasi|Beautician|Lab');

    // Zat Aktif AJAX endpoints (moved to controller)
    Route::get('ajax/zataktif', [ZatAktifController::class, 'index']);
    Route::post('ajax/zataktif', [ZatAktifController::class, 'store']);
    Route::put('ajax/zataktif/{id}', [ZatAktifController::class, 'update']);
    Route::post('ajax/zataktif/{id}/merge', [ZatAktifController::class, 'merge']);
    Route::delete('ajax/zataktif/{id}', [ZatAktifController::class, 'destroy']);

    // Single obat details for AJAX (used by various JS fallbacks)
    Route::get('ajax/obat/{id}', [ObatController::class, 'edit']);
    Route::get('ajax/pemasok', [MasterFakturController::class, 'ajaxPemasok'])->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::get('ajax/principal', [MasterFakturController::class, 'ajaxPrincipal'])->middleware('role:Admin|Farmasi|Beautician|Lab');

    // Kartu Stok
    Route::get('/kartu-stok', [KartuStokController::class, 'index'])->name('erm.kartustok.index');
    Route::get('/kartu-stok/data', [KartuStokController::class, 'data'])->name('erm.kartustok.data');
    Route::get('/kartu-stok/analytics', [KartuStokController::class, 'analytics'])->name('erm.kartustok.analytics');
    Route::get('/kartu-stok/export', [KartuStokController::class, 'export'])->name('erm.kartustok.export');
    Route::get('/kartu-stok/export-stok-terakhir', [KartuStokController::class, 'exportStokTerakhir'])->name('erm.kartustok.export_stok_terakhir');

    // Gudang Mapping Management
    Route::get('/gudang-mapping', [GudangMappingController::class, 'index'])->name('erm.gudang-mapping.index');
    Route::post('/gudang-mapping', [GudangMappingController::class, 'store'])->name('erm.gudang-mapping.store');
    Route::get('/gudang-mapping/{id}', [GudangMappingController::class, 'show'])->name('erm.gudang-mapping.show');
    Route::put('/gudang-mapping/{id}', [GudangMappingController::class, 'update'])->name('erm.gudang-mapping.update');
    Route::delete('/gudang-mapping/{id}', [GudangMappingController::class, 'destroy'])->name('erm.gudang-mapping.destroy');
    Route::get('/gudang-mapping-active', [GudangMappingController::class, 'getActiveMappings'])->name('erm.gudang-mapping.active');
    Route::get('/gudang-mapping-default/{transactionType}', [GudangMappingController::class, 'getDefaultGudang'])->name('erm.gudang-mapping.default');

    // Master Pemasok AJAX CRUD (managed from the Pemasok & Principal modal on Master Obat)
    Route::get('pemasok', [PemasokController::class, 'index']);
    Route::post('pemasok', [PemasokController::class, 'store'])->middleware('role:Admin|Farmasi');
    Route::put('pemasok/{id}', [PemasokController::class, 'update'])->middleware('role:Admin|Farmasi');
    Route::delete('pemasok/{id}', [PemasokController::class, 'destroy'])->middleware('role:Admin|Farmasi');
    Route::post('pemasok/{id}/merge', [PemasokController::class, 'merge'])->middleware('role:Admin|Farmasi');

    // Export to Excel
    Route::get('pemasok/export-excel', [PemasokController::class, 'exportExcel']);

    // Master Principal AJAX CRUD (mirror pemasok)
    Route::get('principal', [PrincipalController::class, 'index']);
    Route::post('principal', [PrincipalController::class, 'store'])->middleware('role:Admin|Farmasi');
    Route::put('principal/{id}', [PrincipalController::class, 'update'])->middleware('role:Admin|Farmasi');
    Route::delete('principal/{id}', [PrincipalController::class, 'destroy'])->middleware('role:Admin|Farmasi');
    Route::post('principal/{id}/merge', [PrincipalController::class, 'merge'])->middleware('role:Admin|Farmasi');

    // Export to Excel
    Route::get('principal/export-excel', [PrincipalController::class, 'exportExcel']);

    // Laporan Pembelian: purchases per principal / pemasok / obat in a period
    Route::middleware('role:Admin|Farmasi')->group(function () {
        Route::get('laporan-pembelian', [LaporanPembelianController::class, 'index'])->name('erm.laporan-pembelian.index');
        Route::get('laporan-pembelian/data', [LaporanPembelianController::class, 'data'])->name('erm.laporan-pembelian.data');
        Route::get('laporan-pembelian/detail', [LaporanPembelianController::class, 'detail'])->name('erm.laporan-pembelian.detail');
        Route::get('laporan-pembelian/export-detail', [LaporanPembelianController::class, 'exportDetail'])->name('erm.laporan-pembelian.export-detail');
        Route::get('laporan-pembelian/export', [LaporanPembelianController::class, 'export'])->name('erm.laporan-pembelian.export');
    });
    Route::get('permintaan/data', [PermintaanController::class, 'data'])->name('erm.permintaan.data')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/export-pdf', [PermintaanController::class, 'exportPdf'])->name('erm.permintaan.export-pdf')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/master-faktur', [PermintaanController::class, 'getMasterFaktur'])->name('erm.permintaan.masterfaktur')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/obat-options', [PermintaanController::class, 'getObatOptions'])->name('erm.permintaan.obat-options')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/forecast-preview', [PermintaanController::class, 'forecastPreview'])->name('erm.permintaan.forecast-preview')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/obat-info', [PermintaanController::class, 'obatInfo'])->name('erm.permintaan.obat-info')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/saran-forecast', [PermintaanController::class, 'saranForecast'])->name('erm.permintaan.saran-forecast')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/form-data', [PermintaanController::class, 'formData'])->name('erm.permintaan.form-data')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/nilai-pembelian', [PermintaanController::class, 'nilaiPembelian'])->name('erm.permintaan.nilai-pembelian')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/print', [PermintaanController::class, 'printSuratPermintaan'])->name('erm.permintaan.print')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/print-surat-pemesanan', [PermintaanController::class, 'printSuratPemesanan'])->name('erm.permintaan.print-surat-pemesanan')->middleware('role:Admin|Farmasi');
    Route::resource('permintaan', PermintaanController::class)->except('show')->names('erm.permintaan')->middleware('role:Admin|Farmasi');
    Route::post('permintaan/{id}/approve', [PermintaanController::class, 'approve'])->name('erm.permintaan.approve')->middleware('role:Admin|Farmasi');
    Route::post('permintaan/{id}/reject', [PermintaanController::class, 'reject'])->name('erm.permintaan.reject')->middleware('role:Admin|Farmasi');
    Route::resource('masterfaktur', MasterFakturController::class)->names('erm.masterfaktur')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-data', [MasterFakturController::class, 'data'])->name('erm.masterfaktur.data')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-bandingkan', [MasterFakturController::class, 'bandingkan'])->name('erm.masterfaktur.bandingkan')->middleware('role:Admin|Farmasi');

    // Input penawaran vendor (many obat from one pemasok at once)
    Route::get('masterfaktur-penawaran/info', [MasterFakturController::class, 'penawaranInfo'])->name('erm.masterfaktur.penawaran.info')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-penawaran/match', [MasterFakturController::class, 'penawaranMatch'])->name('erm.masterfaktur.penawaran.match')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-penawaran/save', [MasterFakturController::class, 'penawaranSave'])->name('erm.masterfaktur.penawaran.save')->middleware('role:Admin|Farmasi');

    // Update harga cepat (massal / upload Excel) + riwayat harga
    Route::get('masterfaktur-update/items', [MasterFakturUpdateController::class, 'items'])->name('erm.masterfaktur.update.items')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-update/template', [MasterFakturUpdateController::class, 'template'])->name('erm.masterfaktur.update.template')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-update/upload', [MasterFakturUpdateController::class, 'uploadPreview'])->name('erm.masterfaktur.update.upload')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-riwayat', [MasterFakturUpdateController::class, 'riwayat'])->name('erm.masterfaktur.riwayat')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-riwayat/batch', [MasterFakturUpdateController::class, 'batches'])->name('erm.masterfaktur.riwayat.batches')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-riwayat/batch/{id}', [MasterFakturUpdateController::class, 'batch'])->name('erm.masterfaktur.riwayat.batch')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-riwayat/batch/{id}/batalkan', [MasterFakturUpdateController::class, 'batalkan'])->name('erm.masterfaktur.riwayat.batalkan')->middleware('role:Admin|Farmasi');

    // Obat Keluar
    Route::get('/obat-keluar', [ObatKeluarController::class, 'index'])->name('erm.obatkeluar.index');
    Route::get('/obat-keluar/data', [ObatKeluarController::class, 'data'])->name('erm.obatkeluar.data');
    Route::get('/obat-keluar/detail', [ObatKeluarController::class, 'detail'])->name('erm.obatkeluar.detail');

    // Obat
    Route::get('/obat', [ObatController::class, 'index'])->name('erm.obat.index');
    Route::get('/obat/create', [ObatController::class, 'create'])->name('erm.obat.create');
    Route::get('/obat/forecast', [ObatController::class, 'forecastIndex'])->name('erm.obat.forecast.index');
    Route::get('/obat/forecast-keluar', [ObatController::class, 'forecastKeluar'])->name('erm.obat.forecast-keluar');
    Route::get('/obat/forecast-keluar/{id}/detail', [ObatController::class, 'forecastKeluarDetail'])->name('erm.obat.forecast-keluar.detail');
    Route::get('/obat/forecast-all', [ObatController::class, 'forecastAll'])->name('erm.obat.forecast-all');
    Route::post('/obat/forecast-all/export', [ObatController::class, 'exportForecastDisplayed'])->name('erm.obat.forecast-all.export');
    Route::get('/obat/check-nama', [ObatController::class, 'checkNama'])->name('erm.obat.check-nama');
    Route::get('/obat/{id}/similar', [ObatController::class, 'similarObats'])->name('erm.obat.similar');
    Route::patch('/obat/{id}/toggle-favorite', [ObatController::class, 'toggleFavorite'])->name('erm.obat.toggle-favorite');
    Route::patch('/obat/{id}/toggle-wajib-stok', [ObatController::class, 'toggleWajibStok'])->middleware('role:Admin|Farmasi')->name('erm.obat.toggle-wajib-stok');
    Route::patch('/obat/{id}/stop-pengadaan', [ObatController::class, 'setStopPengadaan'])->middleware('role:Admin|Farmasi')->name('erm.obat.stop-pengadaan');
    Route::post('/obat', [ObatController::class, 'store'])->name('erm.obat.store');
    Route::get('/obat/{id}/edit', [ObatController::class, 'edit'])->name('erm.obat.edit');
    Route::get('/obat/{id}/forecast', [ObatController::class, 'forecast'])->name('erm.obat.forecast');
    Route::get('/obat/{id}/relations', [ObatController::class, 'relations'])->name('erm.obat.relations');

    // CSV import preview & import (AJAX)
    Route::post('/obat/import-csv-preview', [ObatController::class, 'importCsvPreview'])->name('erm.obat.import_csv_preview');
    Route::post('/obat/import-csv', [ObatController::class, 'importCsv'])->name('erm.obat.import_csv');
    Route::delete('/obat/{id}', [ObatController::class, 'destroy'])->name('erm.obat.destroy');

    // Faktur Pembelian
    Route::get('/fakturpembelian', [FakturBeliController::class, 'index'])->name('erm.fakturbeli.index')->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/select2', [FakturBeliController::class, 'select2'])->name('erm.fakturbeli.select2');
    Route::get('/fakturpembelian/cari-by-no-permintaan', [FakturBeliController::class, 'cariByNoPermintaan'])->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/form-data', [FakturBeliController::class, 'formData'])->name('erm.fakturbeli.form-data')->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/create', [FakturBeliController::class, 'create'])->name('erm.fakturbeli.create')->middleware('role:Admin|Farmasi');
    Route::post('/fakturpembelian', [FakturBeliController::class, 'store'])->name('erm.fakturbeli.store')->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/{id}/edit', [FakturBeliController::class, 'edit'])->name('erm.fakturbeli.edit')->middleware('role:Admin|Farmasi');
    Route::post('/fakturpembelian/{id}/update', [FakturBeliController::class, 'update'])->name('erm.fakturbeli.update')->middleware('role:Admin|Farmasi');
    Route::delete('/fakturpembelian/{id}', [FakturBeliController::class, 'destroy'])->name('erm.fakturbeli.destroy')->middleware('role:Admin|Farmasi');

    // Obat Hibah
    Route::get('/obat-hibah', [ObatHibahController::class, 'index'])->name('erm.obat-hibah.index')->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::get('/obat-hibah/create', [ObatHibahController::class, 'create'])->name('erm.obat-hibah.create')->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::post('/obat-hibah', [ObatHibahController::class, 'store'])->name('erm.obat-hibah.store')->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::post('/obat-hibah/{id}/approve', [ObatHibahController::class, 'approve'])->name('erm.obat-hibah.approve')->middleware('role:Admin|Farmasi');
    Route::post('/obat-hibah/{id}/reject', [ObatHibahController::class, 'reject'])->name('erm.obat-hibah.reject')->middleware('role:Admin|Farmasi');

    Route::post('/fakturpembelian/{id}/approve', [FakturBeliController::class, 'approveFaktur'])->middleware('role:Admin|Farmasi')->name('erm.fakturbeli.approveFaktur');
    Route::get('/fakturpembelian/{id}/approve-preview', [FakturBeliController::class, 'approvePreview'])->middleware('role:Admin|Farmasi')->name('erm.fakturbeli.approve-preview');

    // Stok Opname Routes
    // Stok opname changes stok: stock-managing roles only (not every role of the surrounding group)
    Route::prefix('/stokopname')->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab'])->group(function () {
        Route::get('/', [StokOpnameController::class, 'index'])->name('erm.stokopname.index');
        Route::post('/', [StokOpnameController::class, 'store'])->name('erm.stokopname.store');
        Route::get('/{id}/create', [StokOpnameController::class, 'create'])->name('erm.stokopname.create');
        // Lembar hitung (list of obat with an empty Stok Fisik)
        Route::get('/{id}/download-excel', [StokOpnameController::class, 'downloadExcel'])->name('erm.stokopname.downloadExcel');
        // Export stok opname results (items) to Excel
        Route::get('/{id}/export-results', [StokOpnameController::class, 'exportResultsExcel'])->name('erm.stokopname.exportResults');
        // Export temuan (record-only temuan entries) to Excel
        Route::get('/{id}/export-temuan', [StokOpnameController::class, 'exportTemuanExcel'])->name('erm.stokopname.exportTemuan');
        // AJAX: temuan list JSON for DataTable modal
        Route::get('/{id}/temuan-data', [StokOpnameController::class, 'temuanData'])->name('erm.stokopname.temuanData');
        Route::post('/{id}/upload-excel/preview', [StokOpnameController::class, 'previewExcel'])->name('erm.stokopname.previewExcel');
        Route::post('/{id}/upload-excel/simpan', [StokOpnameController::class, 'simpanExcel'])->name('erm.stokopname.simpanExcel');
        // Every obat of the opname, to refresh the counting page
        Route::get('/{id}/items-data', [StokOpnameController::class, 'itemsData'])->name('erm.stokopname.itemsData');
        // Only what changed since a moment: people counting together see each other's numbers
        Route::get('/{id}/perubahan', [StokOpnameController::class, 'perubahan'])->name('erm.stokopname.perubahan');
        // Update catatan/notes for stok opname item
        Route::post('/item/{itemId}/update-notes', [StokOpnameController::class, 'updateItemNotes'])->name('erm.stokopname.item.updateNotes');
        // Update status for stok opname (AJAX)
        Route::post('/{id}/update-status', [StokOpnameController::class, 'updateStatus'])->name('erm.stokopname.updateStatus');

        // New multi-gudang stock opname routes
        Route::post('/{id}/generate-items', [StokOpnameController::class, 'generateStokOpnameItems'])->name('erm.stokopname.generateItems');
        Route::post('/{id}/add-item', [StokOpnameController::class, 'addItem'])->name('erm.stokopname.addItem');
        Route::get('/{id}/isi-nol-stok-sistem-nol', [StokOpnameController::class, 'isiNolStokSistemNolPreview'])->name('erm.stokopname.isiNolStokSistemNolPreview');
        Route::post('/{id}/isi-nol-stok-sistem-nol',[StokOpnameController::class, 'isiNolStokSistemNol'])->name('erm.stokopname.isiNolStokSistemNol');
        Route::get('/{id}/submit-check', [StokOpnameController::class, 'submitCheck'])->name('erm.stokopname.submitCheck');
        Route::post('/{id}/update-stock-from-opname',[StokOpnameController::class, 'updateStokFromOpname'])->name('erm.stokopname.updateStockFromOpname');
        Route::post('/generate-lembur-so', [StokOpnameController::class, 'generateLemburSo'])->name('erm.stokopname.generateLemburSo');
    });
});

// AJAX: get batch list for a stok opname item (shows batch, stok, expiration)
Route::get('/erm/stokopname-item/{itemId}/batches', [StokOpnameController::class, 'getItemBatches'])->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab'])->name('erm.stokopname.item.batches');

Route::middleware(['auth', 'role:Admin|Farmasi'])->group(function () {
    // Select2 AJAX for pemasok
    Route::get('/get-pemasok-select2', [FakturBeliController::class, 'getPemasokSelect2'])->name('get-pemasok-select2');

    // Select2 AJAX for obat
    Route::get('/get-obat-select2', [FakturBeliController::class, 'getObatSelect2'])->name('get-obat-select2');

    // Select2 AJAX for gudang
    Route::get('/get-gudang-select2', [FakturBeliController::class, 'getGudangSelect2'])->name('get-gudang-select2');
});

Route::middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab'])->group(function () {
    // Process temuan record (apply to stok gudang)
    Route::post('/erm/stokopname-temuan/{id}/process', [StokOpnameController::class, 'processTemuanRecord']);

    // Bulk process temuan records
    Route::post('/erm/stokopname-temuan/bulk-process', [StokOpnameController::class, 'processTemuanBulk']);

    // Delete temuan record
    Route::post('/erm/stokopname-temuan/{id}/delete', [StokOpnameController::class, 'deleteTemuanRecord']);
});

// Obat Mapping UI (Farmasi/Admin)
Route::prefix('erm')->middleware('role:Farmasi|Admin')->group(function () {
    Route::get('/obat-mapping', [ObatMappingController::class, 'index'])->name('erm.obat-mapping.index');
    Route::get('/obat-mapping/{id}', [ObatMappingController::class, 'show']);
    Route::post('/obat-mapping', [ObatMappingController::class, 'store'])->name('erm.obat-mapping.store');
    Route::put('/obat-mapping/{id}', [ObatMappingController::class, 'update'])->name('erm.obat-mapping.update');
    Route::delete('/obat-mapping/{id}', [ObatMappingController::class, 'destroy'])->name('erm.obat-mapping.destroy');

    // Master Data - Paket Racikan
    Route::get('/master/paket-racikan', [PaketRacikanController::class, 'index'])->name('erm.paket-racikan.index');
    Route::post('/master/paket-racikan', [PaketRacikanController::class, 'store'])->name('erm.paket-racikan.master.store');
    Route::get('/master/paket-racikan/{id}', [PaketRacikanController::class, 'show'])->name('erm.paket-racikan.master.show');
    Route::put('/master/paket-racikan/{id}', [PaketRacikanController::class, 'update'])->name('erm.paket-racikan.master.update');
    Route::post('/master/paket-racikan/{id}/toggle', [PaketRacikanController::class, 'toggle'])->name('erm.paket-racikan.master.toggle');
    Route::delete('/master/paket-racikan/{id}', [PaketRacikanController::class, 'destroy'])->name('erm.paket-racikan.master.destroy');
});
