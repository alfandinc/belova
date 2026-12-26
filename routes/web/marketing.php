<?php

use App\Http\Controllers\ERM\BirthdayController;
use App\Http\Controllers\ERM\HitungHargaController;
use App\Http\Controllers\ERM\PasienController;
use App\Http\Controllers\ERM\StokGudangController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\Finance\BillingController;
use App\Http\Controllers\Marketing\BeforeAfterGalleryController;
use App\Http\Controllers\Marketing\CampaignController;
use App\Http\Controllers\Marketing\CatatanKeluhanController;
use App\Http\Controllers\Marketing\ContentAnalyticsController;
use App\Http\Controllers\Marketing\ContentBriefController;
use App\Http\Controllers\Marketing\ContentInsightController;
use App\Http\Controllers\Marketing\ContentListController;
use App\Http\Controllers\Marketing\ContentPlanController;
use App\Http\Controllers\Marketing\ContentReportController;
use App\Http\Controllers\Marketing\ContentRoutineController;
use App\Http\Controllers\Marketing\DesignRequestController;
use App\Http\Controllers\Marketing\FollowUpController;
use App\Http\Controllers\Marketing\HargaTindakanController;
use App\Http\Controllers\Marketing\HariPentingController;
use App\Http\Controllers\Marketing\KodeTindakanController;
use App\Http\Controllers\Marketing\KonsultasiMasterController;
use App\Http\Controllers\Marketing\KunjunganMarketingController;
use App\Http\Controllers\Marketing\LiveController;
use App\Http\Controllers\Marketing\MarketingController;
use App\Http\Controllers\Marketing\MasterMerchandiseController;
use App\Http\Controllers\Marketing\MerchandisePembelianController;
use App\Http\Controllers\Marketing\ProgramController;
use App\Http\Controllers\Marketing\PromoController;
use App\Http\Controllers\Marketing\PromoVoucherController;
use App\Http\Controllers\Marketing\RencanaTahunanController;
use App\Http\Controllers\Marketing\TindakanController;
use App\Http\Controllers\Marketing\WorkflowNotificationController;
use App\Services\ERM\MerchandiseStockService;
use App\Support\Marketing\MarketingAccess;
use Illuminate\Support\Facades\Route;

/*
| Marketing: Timeline & Program, campaign, event, promo, content, follow up, harga tindakan / paket.
*/

Route::middleware('auth')->group(function () {
    // Request Desain: anyone can request and follow their own requests;
    // Marketing takes, works on and approves them (checked in the controller / model)
    Route::prefix('design-request')->name('design-request.')->controller(DesignRequestController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/summary', 'summary')->name('summary');
        Route::get('/capacity', 'capacity')->name('capacity');
        Route::get('/list', 'list')->name('list');
        Route::post('/', 'store')->name('store');
        Route::delete('/files/{file}', 'destroyFile')->whereNumber('file')->name('files.destroy');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/{id}', 'update')->whereNumber('id')->name('update');
        Route::post('/{id}/action', 'action')->whereNumber('id')->name('action');
        Route::post('/{id}/upload', 'upload')->whereNumber('id')->name('upload');
    });

    // New workflow events (perlu approval, siap publish, revisi, ditugaskan…) for the pages' notifications
    Route::get('/workflow-notifications', [WorkflowNotificationController::class, 'feed'])->name('workflow-notifications.feed');

    // compatibility redirect: old link without 'erm' prefix
    Route::get('/marketing/kategori-tindakan', function () {
        return redirect('/erm/marketing/kategori-tindakan');
    })->middleware('auth');
});

// Program Marketing: Marketing/Admin make & run, Manager/Head Manager/Ceo approve (roles checked in the controller)
Route::middleware('auth')->prefix('marketing/program')->name('marketing.program.')->controller(ProgramController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/data', 'data')->name('data');
    Route::post('/', 'store')->name('store');
    Route::get('/baru', 'create')->name('create');
    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
    Route::put('/{id}', 'update')->whereNumber('id')->name('update');
    Route::post('/{id}/hasil', 'hasil')->whereNumber('id')->name('hasil');
    Route::post('/{id}/{action}', 'transition')->whereNumber('id')->whereIn('action', ['ajukan', 'setujui', 'tolak', 'mulai', 'selesai', 'batal'])->name('transition');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
});

// Campaign tab of Timeline & Program: campaigns of every program
Route::middleware('auth')->prefix('marketing/campaign')->name('marketing.campaign.')->controller(CampaignController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/data', 'data')->name('data');
});

// Campaign of a Program Kerja (event / promo / konten inside, targets & budget per item)
Route::middleware('auth')->prefix('marketing/program/{program}/campaign')->whereNumber('program')->name('marketing.campaign.')->controller(CampaignController::class)->group(function () {
    Route::get('/items', 'items')->name('items');
    Route::post('/', 'store')->name('store');
    Route::get('/baru', 'create')->name('create');
    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
    Route::put('/{id}', 'update')->whereNumber('id')->name('update');
    Route::post('/{id}/hasil', 'hasil')->whereNumber('id')->name('hasil');
    Route::post('/{id}/salin', 'salin')->whereNumber('id')->name('salin');
    Route::post('/{id}/item', 'itemSave')->whereNumber('id')->name('item.save');
    Route::get('/{id}/proposal', 'downloadProposal')->whereNumber('id')->name('proposal');
    Route::post('/{id}/proposal', 'uploadProposal')->whereNumber('id')->name('proposal.upload');
    Route::delete('/{id}/proposal', 'deleteProposal')->whereNumber('id')->name('proposal.delete');
    Route::delete('/{id}/item/{type}/{itemId}', 'itemDelete')->whereNumber('id')->whereNumber('itemId')->whereIn('type', ['event', 'promo', 'konten'])->name('item.delete');
    Route::post('/{id}/{action}', 'transition')->whereNumber('id')->whereIn('action', ['ajukan', 'setujui', 'tolak', 'mulai', 'selesai', 'batal'])->name('transition');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
});

// Rencana Tahunan: 12-month timeline of hari penting, promo, events & content count - every logged-in user may look
Route::middleware('auth')->prefix('rencana-tahunan')->name('rencana-tahunan.')->group(function () {
    Route::get('/', [RencanaTahunanController::class, 'index'])->name('index');
    Route::get('/data', [RencanaTahunanController::class, 'data'])->name('data');
    Route::get('/konten', [RencanaTahunanController::class, 'konten'])->name('konten');
});

// Events module (main menu "Events"): event list, patients per event and event billing - open to every logged-in user
Route::middleware('auth')->prefix('events')->name('events.')->group(function () {
    Route::get('/', [EventsController::class, 'index'])->name('index');
    Route::get('/data', [EventsController::class, 'data'])->name('data');
    Route::post('/', [EventsController::class, 'store'])->name('store');
    Route::get('/{event}', [EventsController::class, 'show'])->whereNumber('event')->name('show');
    Route::get('/{event}/edit-data', [EventsController::class, 'editData'])->whereNumber('event')->name('edit-data');
    Route::put('/{event}', [EventsController::class, 'update'])->whereNumber('event')->name('update');
    Route::delete('/{event}', [EventsController::class, 'destroy'])->whereNumber('event')->name('destroy');
    Route::get('/{event}/patients', [EventsController::class, 'patients'])->whereNumber('event')->name('patients');

    // Event billing (moved from Finance): the regular billing page in event mode
    Route::get('/{event}/billing', [BillingController::class, 'eventCreate'])->whereNumber('event')->name('billing.create');
    Route::get('/{event}/billing/items/search', [BillingController::class, 'searchEventItems'])->whereNumber('event')->name('billing.items');
    Route::post('/{event}/billing/start', [BillingController::class, 'startEventBilling'])->whereNumber('event')->name('billing.start');

    Route::prefix('billing')->name('billing.')->group(function () {
        // read-only lookups the billing page needs (stock, gudang, patient search)
        Route::get('/gudang-data', [BillingController::class, 'getGudangData'])->name('gudang-data');
        Route::get('/stock-info-modal', [BillingController::class, 'stockInfoModal'])->name('stock-info-modal');
        Route::get('/riwayat-tindakan-obats', [BillingController::class, 'riwayatTindakanObats'])->name('riwayat-tindakan-obats');
        Route::get('/tindakan-obats', [BillingController::class, 'tindakanObats'])->name('tindakan-obats');
        Route::get('/lab-obats', [BillingController::class, 'labObats'])->name('lab-obats');
        Route::get('/batch-details', [StokGudangController::class, 'getBatchDetails'])->name('batch-details');
        Route::get('/pasien-select2', [PasienController::class, 'select2'])->name('pasien-select2');

        // writes / invoice access: event visits only (jenis_kunjungan 4)
        Route::middleware('event.visitation')->group(function () {
            Route::get('/data/{visitation_id}', [BillingController::class, 'create'])->name('data');
            Route::post('/save', [BillingController::class, 'saveBilling'])->name('save');
            Route::post('/kode-promo', [BillingController::class, 'pakaiKodePromo'])->middleware('throttle:30,1')->name('kode-promo');
            Route::delete('/kode-promo', [BillingController::class, 'lepasKodePromo'])->name('kode-promo.lepas');
            Route::post('/create-invoice', [BillingController::class, 'createInvoice'])->name('create-invoice');
            Route::post('/receive-payment', [BillingController::class, 'receivePayment'])->name('receive-payment');
            Route::get('/invoice/{invoice}/print-nota', [EventsController::class, 'printNota'])->whereNumber('invoice')->name('print-nota');
        });
    });
});

// Hitung Harga Paket: modal paket (BHP + jasa + alat + biaya lain) → harga saran → pengajuan harga
Route::prefix('harga-paket')->middleware(['auth', 'role:' . implode('|', HitungHargaController::ROLES)])->group(function () {
    $c = HitungHargaController::class;
    Route::get('/', [$c, 'index'])->name('harga-paket.index');
    Route::get('/data', [$c, 'data'])->name('harga-paket.data');
    Route::get('/paket/{id}', [$c, 'show'])->name('harga-paket.show');
    Route::post('/paket/{id}', [$c, 'simpan'])->name('harga-paket.simpan');
    Route::post('/paket/{id}/ajukan', [$c, 'ajukan'])->name('harga-paket.ajukan');
    Route::get('/alat/data', [$c, 'alatData'])->name('harga-paket.alat.data');
    Route::get('/alat/cari', [$c, 'alatCari'])->name('harga-paket.alat.cari');
    Route::get('/alat/{barang}', [$c, 'alatShow'])->name('harga-paket.alat.show');
    Route::post('/alat/{barang}', [$c, 'alatSimpan'])->name('harga-paket.alat.simpan');
    Route::get('/biaya-lain/data', [$c, 'biayaLainData'])->name('harga-paket.biaya-lain.data');
    Route::post('/biaya-lain', [$c, 'biayaLainStore'])->name('harga-paket.biaya-lain.store');
    Route::put('/biaya-lain/{id}', [$c, 'biayaLainUpdate'])->name('harga-paket.biaya-lain.update');
    Route::post('/biaya-lain/{id}/toggle', [$c, 'biayaLainToggle'])->name('harga-paket.biaya-lain.toggle');
});

// Harga jual paket tindakan: Marketing/Admin propose here (Finance/Manager via Hitung Harga Paket), Admin/Finance approve.
// Own group, outside the 'marketing' prefix group whose roles exclude Manager. Same URLs and route names as before.
Route::prefix('marketing/harga-tindakan')->middleware(['auth', 'role:' . implode('|', HargaTindakanController::VIEWER_ROLES)])->group(function () {
    $c = HargaTindakanController::class;
    Route::get('/', [$c, 'index'])->name('marketing.harga-tindakan.index');
    Route::get('/data', [$c, 'data'])->name('marketing.harga-tindakan.data');
    Route::get('/pengajuan', [$c, 'pengajuanData'])->name('marketing.harga-tindakan.pengajuan');
    Route::get('/tindakan/{tindakan}/riwayat', [$c, 'riwayat'])->name('marketing.harga-tindakan.riwayat');
    Route::post('/pengajuan', [$c, 'store'])->middleware('role:' . implode('|', HargaTindakanController::PENGAJU_ROLES))->name('marketing.harga-tindakan.store');
    // Anyone who can propose (here or from Hitung Harga Paket) may cancel; the controller allows only the pengaju or Admin
    Route::post('/pengajuan/{id}/batal', [$c, 'batal'])->name('marketing.harga-tindakan.batal');
    Route::post('/pengajuan/approve', [$c, 'approve'])->middleware('role:' . implode('|', HargaTindakanController::APPROVER_ROLES))->name('marketing.harga-tindakan.approve');
    Route::post('/pengajuan/{id}/reject', [$c, 'reject'])->middleware('role:' . implode('|', HargaTindakanController::APPROVER_ROLES))->name('marketing.harga-tindakan.reject');
});

// Live report (TikTok / Shopee / Instagram): LIVE_VIEWERS look, Marketing / Admin record (checked in the controller)
Route::prefix('marketing/live')->middleware(['auth', 'role:' . implode('|', MarketingAccess::LIVE_VIEWERS)])->name('marketing.live.')->controller(LiveController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/data', 'data')->name('data');
    Route::get('/analitik', 'analitik')->name('analitik');
    Route::get('/excel', 'excel')->name('excel');
    Route::post('/', 'store')->name('store');
    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    Route::post('/{id}', 'update')->whereNumber('id')->name('update');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    Route::get('/hasil/{id}/screenshot', 'screenshot')->whereNumber('id')->name('screenshot');
});

// Promo & kode promo: these roles may look, changing is for Marketing / Admin (checked in the controllers)
Route::prefix('marketing')->middleware('role:Marketing|Admin|Beautician|Finance|Perawat|Pendaftaran|Manager')->group(function () {
    Route::get('/promo', [PromoController::class, 'index'])->name('marketing.promo.index');
    Route::get('/promo/data', [PromoController::class, 'data'])->name('marketing.promo.data');
    Route::get('/promo/check-item-conflict', [PromoController::class, 'checkItemConflict'])->name('marketing.promo.check-item-conflict');
    Route::post('/promo', [PromoController::class, 'store'])->name('marketing.promo.store');
    Route::get('/promo/{promo}', [PromoController::class, 'show']);
    Route::put('/promo/{promo}', [PromoController::class, 'update'])->name('marketing.promo.update');
    Route::delete('/promo/{promo}', [PromoController::class, 'destroy'])->name('marketing.promo.destroy');
    // promo codes / e-voucher
    Route::get('/promo/{promo}/kode', [PromoVoucherController::class, 'index'])->name('marketing.promo.kode');
    Route::post('/promo/{promo}/kode', [PromoVoucherController::class, 'store'])->name('marketing.promo.kode.store');
    Route::get('/promo/{promo}/kode/cetak', [PromoVoucherController::class, 'cetak'])->name('marketing.promo.kode.cetak');
    Route::get('/promo-kode/{voucher}/gambar', [PromoVoucherController::class, 'gambar'])->name('marketing.promo.kode.gambar');
    Route::put('/promo-kode/{voucher}', [PromoVoucherController::class, 'update'])->name('marketing.promo.kode.update');
    Route::delete('/promo-kode/{voucher}', [PromoVoucherController::class, 'destroy'])->name('marketing.promo.kode.destroy');
});

Route::prefix('marketing')->middleware('role:Marketing|Admin|Beautician|Finance|Perawat|Pendaftaran')->group(function () {
    // Birthday patient greetings
    Route::get('/birthday', [BirthdayController::class, 'index'])->name('marketing.birthday.index');
    Route::get('/birthday/data', [BirthdayController::class, 'getData'])->name('marketing.birthday.data');
    Route::post('/birthday/mark-sent', [BirthdayController::class, 'markAsSent'])->name('marketing.birthday.mark-sent');
    Route::post('/birthday/generate-image', [BirthdayController::class, 'generateImage'])->name('marketing.birthday.generate-image');
    // Template Kartu: card template per klinik ("default" or a klinik id)
    Route::get('/birthday/templates', [BirthdayController::class, 'templates'])->name('marketing.birthday.templates');
    Route::post('/birthday/templates/preview', [BirthdayController::class, 'previewTemplate'])->name('marketing.birthday.templates.preview');
    Route::post('/birthday/templates/{key}', [BirthdayController::class, 'saveTemplate'])->name('marketing.birthday.templates.save');
    Route::delete('/birthday/templates/{key}', [BirthdayController::class, 'resetTemplate'])->name('marketing.birthday.templates.reset');
    Route::get('/birthday/image/{filename}', [BirthdayController::class, 'showImage'])->name('marketing.birthday.show-image');

    Route::get('/events', fn () => redirect()->route('events.index'))->name('marketing.events.index');

    // Content Plan: status list modal data endpoint
    Route::get('/content-plan/status-list', [ContentPlanController::class, 'statusList'])
        ->name('marketing.content-plan.status_list');

    // Master Merchandise (Marketing)
    Route::get('/master-merchandise', [MasterMerchandiseController::class, 'index'])->name('marketing.master_merchandise.index');
    Route::get('/master-merchandise/data', [MasterMerchandiseController::class, 'data'])->name('marketing.master_merchandise.data');
    Route::get('/master-merchandise/{id}/stock-history', [MasterMerchandiseController::class, 'stockHistory'])->name('marketing.master_merchandise.stock_history');
    Route::middleware('role:' . implode('|', MerchandiseStockService::MANAGE_ROLES))->group(function () {
        Route::post('/master-merchandise', [MasterMerchandiseController::class, 'store'])->name('marketing.master_merchandise.store');
        Route::post('/master-merchandise/opname', [MasterMerchandiseController::class, 'opname'])->name('marketing.master_merchandise.opname');
        Route::get('/master-merchandise/{id}/pembelian', [MerchandisePembelianController::class, 'index'])->name('marketing.master_merchandise.pembelian.index');
        Route::post('/master-merchandise/{id}/pembelian', [MerchandisePembelianController::class, 'store'])->name('marketing.master_merchandise.pembelian.store');
        Route::put('/master-merchandise/pembelian/{id}', [MerchandisePembelianController::class, 'update'])->name('marketing.master_merchandise.pembelian.update');
        Route::post('/master-merchandise/kartu/{id}/lengkapi', [MerchandisePembelianController::class, 'complete'])->name('marketing.master_merchandise.pembelian.complete');
        Route::post('/master-merchandise/{id}/toggle-active', [MasterMerchandiseController::class, 'toggleActive'])->name('marketing.master_merchandise.toggle_active');
        Route::get('/master-merchandise/{id}/edit', [MasterMerchandiseController::class, 'edit']);
        Route::put('/master-merchandise/{id}', [MasterMerchandiseController::class, 'update']);
        Route::delete('/master-merchandise/{id}', [MasterMerchandiseController::class, 'destroy']);
    });
    Route::get('/biaya-konsultasi', [KonsultasiMasterController::class, 'index'])->name('marketing.konsultasi.index');
    Route::post('/biaya-konsultasi', [KonsultasiMasterController::class, 'store'])->name('marketing.konsultasi.store');
    Route::put('/biaya-konsultasi/{konsultasi}', [KonsultasiMasterController::class, 'update'])->name('marketing.konsultasi.update');
    Route::delete('/biaya-konsultasi/{konsultasi}', [KonsultasiMasterController::class, 'destroy'])->name('marketing.konsultasi.destroy');
    // AJAX search for kode tindakan (for Select2 in tindakan modal)
    Route::get('kodetindakan/search', [KodeTindakanController::class, 'search'])->name('marketing.kode_tindakan.search');

    // Kode Tindakan CRUD & DataTable
    Route::get('/kodetindakan', [KodeTindakanController::class, 'index'])->name('marketing.kode_tindakan.index');
    Route::get('/kodetindakan/data', [KodeTindakanController::class, 'data'])->name('marketing.kode_tindakan.data');
    Route::post('/kodetindakan', [KodeTindakanController::class, 'store']);
    Route::post('/kodetindakan/{id}/toggle-active', [KodeTindakanController::class, 'toggleActive'])->name('marketing.kode_tindakan.toggle');
    Route::get('/kodetindakan/{id}', [KodeTindakanController::class, 'show']);
    Route::put('/kodetindakan/{id}', [KodeTindakanController::class, 'update']);
    Route::delete('/kodetindakan/{id}', [KodeTindakanController::class, 'destroy']);
    // AJAX: Get obats for kode tindakan (for tindakan modal)
    Route::get('/kodetindakan/{id}/obats', [KodeTindakanController::class, 'getObats']);

    // Patient data management
    Route::get('pasien/{pasien}/riwayat-rm', [MarketingController::class, 'riwayatRM']);

    // Before After Gallery
    Route::get('/before-after-gallery', [BeforeAfterGalleryController::class, 'index'])->name('marketing.before_after_gallery.index');
    Route::get('/before-after-gallery/search', [BeforeAfterGalleryController::class, 'search'])->name('marketing.before_after_gallery.search');
    Route::get('/before-after-gallery/pasien/search', [BeforeAfterGalleryController::class, 'pasienSearch'])->name('marketing.before_after_gallery.pasien.search');

    // Tindakan Management
    Route::get('/tindakan', [TindakanController::class, 'index'])->name('marketing.tindakan.index');
    Route::get('/tindakan/data', [TindakanController::class, 'getTindakanData'])->name('marketing.tindakan.data');
    // Import, bulk status and delete are Admin-only (the page only shows them to Admin)
    Route::post('/tindakan/import', [TindakanController::class, 'importCsv'])->middleware('role:Admin');
    Route::post('/tindakan', [TindakanController::class, 'store'])->name('marketing.tindakan.store');
    Route::post('/tindakan/import-relations', [TindakanController::class, 'importRelationsCsv'])->middleware('role:Admin');
    Route::post('/tindakan/action/bulk-set-active', [TindakanController::class, 'bulkSetActive'])->middleware('role:Admin');
    Route::get('/tindakan/{id}', [TindakanController::class, 'getTindakan']);
    Route::delete('/tindakan/{id}', [TindakanController::class, 'destroy'])->middleware('role:Admin');

    // Toggle single tindakan active state
    Route::post('/tindakan/{id}/toggle-active', [TindakanController::class, 'toggleActive']);

    // Harga Paket Tindakan routes: see the 'marketing/harga-tindakan' group below (outside this group so Manager can enter)
    Route::get('/pasien-data', [MarketingController::class, 'pasienData'])->name('marketing.pasien-data');

    // Content Plan Management
    Route::get('content-plan', [ContentPlanController::class, 'index'])->name('marketing.content-plan.index');
    Route::get('content-plan/week', [ContentPlanController::class, 'week'])->name('marketing.content-plan.week');
    Route::get('content-plan/search', [ContentPlanController::class, 'search'])->name('marketing.content-plan.search');
    Route::get('content-plan/{id}', [ContentPlanController::class, 'show'])->name('marketing.content-plan.show');
    Route::post('content-plan', [ContentPlanController::class, 'store'])->name('marketing.content-plan.store');
    Route::put('content-plan/{id}', [ContentPlanController::class, 'update'])->name('marketing.content-plan.update');
    // Drag & drop on the board (schedule dates only)
    Route::post('content-plan/{id}/inline-update', [ContentPlanController::class, 'inlineUpdate'])->name('marketing.content-plan.inline-update');
    // Workflow step: produksi, review, approve, revisi, publish, batal
    Route::post('content-plan/{id}/transition', [ContentPlanController::class, 'transition'])->name('marketing.content-plan.transition');
    Route::delete('content-plan/{id}', [ContentPlanController::class, 'destroy'])->name('marketing.content-plan.destroy');

    // Analisa Konten: performance of published content per period (from the daily Instagram snapshots)
    Route::get('content-analytics', [ContentAnalyticsController::class, 'index'])->name('marketing.content-analytics.index');
    Route::get('content-analytics/data', [ContentAnalyticsController::class, 'data'])->name('marketing.content-analytics.data');
    Route::get('content-analytics/best-time', [ContentAnalyticsController::class, 'bestTime'])->name('marketing.content-analytics.best-time');

    // Instagram insights: connected accounts, "Update insight" (daily snapshot) and the series of one content
    Route::prefix('content-insight')->name('marketing.content-insight.')->controller(ContentInsightController::class)->group(function () {
        Route::get('/accounts', 'accounts')->name('accounts');
        Route::post('/accounts', 'connect')->name('connect');
        Route::post('/accounts/{id}', 'updateAccount')->whereNumber('id')->name('update');
        Route::delete('/accounts/{id}', 'disconnect')->whereNumber('id')->name('disconnect');
        Route::post('/sync', 'sync')->name('sync');
        Route::get('/check-link', 'checkLink')->name('check-link');
        Route::get('/plan/{planId}', 'series')->whereNumber('planId')->name('series');
    });

    // Konten rutin (made once, uploaded every day / on fixed days): definition + the daily upload
    Route::prefix('content-routine')->name('marketing.content-routine.')->controller(ContentRoutineController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::post('/{id}/post', 'post')->whereNumber('id')->name('post');
        Route::post('/{id}/skip', 'skip')->whereNumber('id')->name('skip');
        Route::post('/{id}/undo', 'undo')->whereNumber('id')->name('undo');
    });

    // Content List Management
    Route::get('content-list/list', [ContentListController::class, 'list'])->name('marketing.content-list.list');
    Route::get('content-list/stats', [ContentListController::class, 'stats'])->name('marketing.content-list.stats');
    Route::get('content-list/{id}', [ContentListController::class, 'show'])->name('marketing.content-list.show');
    Route::get('content-list/{id}/schedule-payload', [ContentListController::class, 'schedulePayload'])->name('marketing.content-list.schedule-payload');
    Route::post('content-list', [ContentListController::class, 'store'])->name('marketing.content-list.store');
    Route::put('content-list/{id}', [ContentListController::class, 'update'])->name('marketing.content-list.update');
    Route::post('content-list/{id}/approve', [ContentListController::class, 'approve'])->name('marketing.content-list.approve');
    Route::delete('content-list/{id}', [ContentListController::class, 'destroy'])->name('marketing.content-list.destroy');

    // Content Report
    Route::post('content-report', [ContentReportController::class, 'store'])->name('marketing.content-report.store');
    Route::get('content-report/by-plan/{id}', [ContentReportController::class, 'byPlan'])->name('marketing.content-report.by-plan');
    Route::get('content-report/{id}', [ContentReportController::class, 'show'])->name('marketing.content-report.show');
    Route::put('content-report/{id}', [ContentReportController::class, 'update'])->name('marketing.content-report.update');

    // Hari Penting (Important Days) Calendar
    Route::get('hari-penting', [HariPentingController::class, 'index'])->name('marketing.hari-penting.index');
    Route::get('hari-penting/events', [HariPentingController::class, 'events'])->name('marketing.hari-penting.events');
    Route::get('hari-penting/upcoming', [HariPentingController::class, 'upcoming'])->name('marketing.hari-penting.upcoming');
    Route::get('hari-penting/preset', [HariPentingController::class, 'preset'])->name('marketing.hari-penting.preset');
    Route::post('hari-penting/preset', [HariPentingController::class, 'storePreset'])->name('marketing.hari-penting.preset.store');
    Route::post('hari-penting/store', [HariPentingController::class, 'store'])->name('marketing.hari-penting.store');
    Route::put('hari-penting/{id}', [HariPentingController::class, 'update'])->whereNumber('id')->name('marketing.hari-penting.update');
    Route::delete('hari-penting/{id}', [HariPentingController::class, 'destroy'])->whereNumber('id')->name('marketing.hari-penting.destroy');

    // Catatan Keluhan Customer
    Route::get('catatan-keluhan', [CatatanKeluhanController::class, 'index'])->name('marketing.catatan-keluhan.index');
    Route::post('catatan-keluhan', [CatatanKeluhanController::class, 'store'])->name('marketing.catatan-keluhan.store');
    Route::get('catatan-keluhan/{id}', [CatatanKeluhanController::class, 'show'])->name('marketing.catatan-keluhan.show');
    Route::put('catatan-keluhan/{id}', [CatatanKeluhanController::class, 'update'])->name('marketing.catatan-keluhan.update');
    Route::delete('catatan-keluhan/{id}', [CatatanKeluhanController::class, 'destroy'])->name('marketing.catatan-keluhan.destroy');
    Route::get('catatan-keluhan/{id}/print', [CatatanKeluhanController::class, 'print'])->name('marketing.catatan-keluhan.print');
    // AJAX pasien search for select2
    Route::get('catatan-keluhan-pasien-search', [CatatanKeluhanController::class, 'pasienSearch'])->name('marketing.catatan-keluhan.pasien-search');

    // Follow Up Customer routes
    Route::get('followup/pasien-search', [FollowUpController::class, 'pasienSearch'])->name('marketing.followup.pasien-search');
    // Perlu Follow Up: pasien suggested from visit data (before followup/{id})
    Route::get('followup/saran', [FollowUpController::class, 'saran'])->name('marketing.followup.saran');
    Route::get('followup/saran-count', [FollowUpController::class, 'saranCount'])->name('marketing.followup.saran-count');
    Route::get('followup', [FollowUpController::class, 'index'])->name('marketing.followup.index');
    Route::post('followup', [FollowUpController::class, 'store'])->name('marketing.followup.store');
    Route::get('followup/count-today', [FollowUpController::class, 'countToday'])->name('marketing.followup.count-today');
    Route::get('followup/{id}', [FollowUpController::class, 'show'])->name('marketing.followup.show');
    Route::put('followup/{id}', [FollowUpController::class, 'update'])->name('marketing.followup.update');
    Route::patch('followup/{id}/respon', [FollowUpController::class, 'updateRespon'])->name('marketing.followup.update-respon');
    Route::delete('followup/{id}', [FollowUpController::class, 'destroy'])->name('marketing.followup.destroy');

    // Content Briefs - store via AJAX from modal
    Route::post('content-brief', [ContentBriefController::class, 'store'])->name('marketing.content-brief.store');
    Route::get('content-brief/by-plan/{id}', [ContentBriefController::class, 'latestByPlan'])->name('marketing.content-brief.latest-by-plan');

    // Kunjungan Marketing CRUD
    Route::get('/kunjungan', [KunjunganMarketingController::class, 'index'])->name('marketing.kunjungan.index');
    Route::get('/kunjungan/data', [KunjunganMarketingController::class, 'data'])->name('marketing.kunjungan.data');
    Route::post('/kunjungan', [KunjunganMarketingController::class, 'store'])->name('marketing.kunjungan.store');
    Route::get('/kunjungan/{id}', [KunjunganMarketingController::class, 'show'])->name('marketing.kunjungan.show');
    Route::put('/kunjungan/{id}', [KunjunganMarketingController::class, 'update'])->name('marketing.kunjungan.update');
    Route::delete('/kunjungan/{id}', [KunjunganMarketingController::class, 'destroy'])->name('marketing.kunjungan.destroy');
});
