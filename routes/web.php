<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController,
    ERMDashboardController,
    FinanceDashboardController,
    WorkdocDashboardController
};
use App\Http\Controllers\ERM\StokGudangController;
use App\Http\Controllers\Admin\{
    UserController,
    RoleController,
};
use App\Http\Controllers\Finance\{
    BillingController,
    FinanceAkunController,
    FinanceReportController,
    FinanceJurnalController,
    FinanceTransactionController,
    InvoiceController,
    PiutangController,
};

use App\Http\Controllers\ERM\{
    PasienController,
    DokterController,
    VisitationController,
    RawatJalanController,
    EresepController,
    AlergiController,
    ObatController,
    EradiologiController,
    ElabController,
    TindakanController,
    AsesmenController,
    AsesmenPerawatController,
    BirthdayController,
    CPPTController,
    Icd10Controller,
    KeluhanUtamaController,
    RiwayatKunjunganController,
    ListAntrianController,
    StatisticController,
    SuratIstirahatController,
    ResepCatatanController,
    NotificationController,
    ObatKeluarController,
    MutasiGudangController,
    GudangController,
    MutasiStokController
    ,IcPendaftaranController
};
use App\Http\Controllers\ERM\ObatMappingController;
use App\Http\Controllers\ERM\AturanPakaiController;
use App\Http\Controllers\ERM\LabPaketController;

use App\Http\Controllers\HRD\{
    EmployeeController,
    EmployeeContractController,
    DivisionController,
    EmployeeSelfServiceController,
    PengajuanLiburController
    ,JobListController
};


use App\Http\Controllers\AkreditasiController;
use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Marketing\MarketingController;
use App\Http\Controllers\Marketing\PromoController;
use App\Http\Controllers\Insiden\LaporanInsidenController;

use App\Http\Controllers\BCL\{
    ChatTemplateController,
    PricelistController,
    RoomsController,
    RenterController,
    tr_renterController,
    FinJurnalController,
    InventoriesController,
    RoomCategoryController,
    RoomCategoryImageController,
    pricelist_tambahanController,
    extra_rentController,
    RoomWifiController,
};


use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\BelovaMengajiController;
use App\Http\Controllers\Satusehat\PasienController as SatusehatPasienController;
use App\Http\Controllers\BukuMenuController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DailyJournalController;
use App\Http\Controllers\KPI\IndicatorController;
use App\Http\Controllers\KPI\KpiPeriodController;
use App\Http\Controllers\RndMasterController;
use App\Http\Controllers\RndProdukController;
// Home: login page for guests, otherwise the dashboard: header + the widgets the user's roles have permission for
// (config/dashboard_widgets.php, access via Admin Panel > Widget Dashboard). The old main menu is gone:
// every module is reachable from the shared sidebar (App\Support\Navigation\MainNavigation).
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (!Auth::check()) {
        return view('auth.main_login', [
            'emotionOptions' => AuthController::emotionCatalog(),
        ]);
    }

    return app(\App\Http\Controllers\Dashboard\DashboardController::class)->index($request);
})->name('dashboard.index');

// Different login pages (GET requests only)

// Hilangkan login per modul, login hanya di halaman utama

// Single POST route for login processing (all forms submit here)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Still logged in? (partials.session_watch) Runs without a session so polling does not keep the session alive
Route::get('/session-status', \App\Http\Controllers\SessionStatusController::class)
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\EnsureUserIsActive::class,
        \App\Http\Middleware\RefreshActiveUserEmotion::class,
    ])
    ->name('session.status');

// Clinic choice session route
Route::post('/set-clinic-choice', [AuthController::class, 'setClinicChoice'])->name('set.clinic.choice');
Route::fallback(function () {
    if (!Auth::check()) {
        return redirect('/');
    }
    abort(404);
});

Route::middleware(['auth'])->group(function () {
    Route::post('/user-emotions/heartbeat', [AuthController::class, 'heartbeatEmotion'])->name('user-emotions.heartbeat');
    Route::post('/user-emotions/update', [AuthController::class, 'updateEmotion'])->name('user-emotions.update');
    // Riwayat "Informasi Update" (topbar ⓘ): content of an older release, loaded into the modal
    Route::get('/riwayat-update/{versi}', function (string $versi) {
        abort_unless(\App\Support\SystemUpdates::cari($versi), 404);
        return response(view(\App\Support\SystemUpdates::view($versi))->render())
            ->header('Cache-Control', 'private, max-age=3600');
    })->where('versi', '\d{4}-\d{2}-\d{2}')->name('system-updates.show');
    Route::get('/chat/avatar/{user}', [ChatController::class, 'avatar'])->name('chat.avatar');
    Route::get('/chat/users', [ChatController::class, 'users'])->name('chat.users');
    Route::get('/chat/incoming', [ChatController::class, 'incoming'])->name('chat.incoming');
    Route::get('/chat/conversations/{user}', [ChatController::class, 'conversation'])->name('chat.conversation');
    Route::post('/chat/conversations/{user}', [ChatController::class, 'store'])->name('chat.store');
    // Jadwal viewer modal (HTML + script), loaded on demand from the sidebar instead of being embedded in every page
    Route::get('/jadwal-viewer', fn () => view('partials.jadwal_viewer'))->name('jadwal.viewer');
    // Current CSRF token for pages left open long (partials.csrf_refresh): keeps the session alive and fixes 419
    Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]))->name('csrf.token');

    // Buku Menu (accessible for all authenticated users)
    Route::get('/buku-menu', [BukuMenuController::class, 'index'])->name('buku-menu.index');
    Route::get('/buku-menu/data', [BukuMenuController::class, 'data'])->name('buku-menu.data');
    Route::get('/buku-menu/tindakan-data', [BukuMenuController::class, 'tindakanData'])->name('buku-menu.tindakan-data');
    Route::get('/buku-menu/labtest-data', [BukuMenuController::class, 'labtestData'])->name('buku-menu.labtest-data');

    // Request Desain: anyone can request and follow their own requests;
    // Marketing takes, works on and approves them (checked in the controller / model)
    Route::prefix('design-request')->name('design-request.')->controller(\App\Http\Controllers\Marketing\DesignRequestController::class)->group(function () {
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
    Route::get('/workflow-notifications', [\App\Http\Controllers\Marketing\WorkflowNotificationController::class, 'feed'])->name('workflow-notifications.feed');

    // Daily Journal (accessible for all authenticated users)
    Route::get('/daily-journal', [DailyJournalController::class, 'index'])->name('daily-journal.index');
    Route::get('/daily-journal/modal', [DailyJournalController::class, 'modal'])->name('daily-journal.modal');
    Route::get('/daily-journal/tasks', [DailyJournalController::class, 'tasks'])->name('daily-journal.tasks');
    Route::get('/daily-journal/team', [DailyJournalController::class, 'team'])->name('daily-journal.team');
    Route::get('/daily-journal/team/{member}/tasks', [DailyJournalController::class, 'teamTasks'])->name('daily-journal.team.tasks');
    Route::get('/daily-journal/recurrences', [DailyJournalController::class, 'recurrenceIndex'])->name('daily-journal.recurrences');
    Route::delete('/daily-journal/recurrences/{recurrence}', [DailyJournalController::class, 'recurrenceDestroy'])->name('daily-journal.recurrences.destroy');
    Route::post('/daily-journal/report', [DailyJournalController::class, 'report'])->name('daily-journal.report');
    Route::get('/daily-journal/reminders', [DailyJournalController::class, 'reminders'])->name('daily-journal.reminders');
    Route::post('/daily-journal/reminders/read', [DailyJournalController::class, 'readReminders'])->name('daily-journal.reminders.read');
    Route::get('/daily-journal/updates', [DailyJournalController::class, 'updates'])->name('daily-journal.updates');
    Route::post('/daily-journal', [DailyJournalController::class, 'store'])->name('daily-journal.store');
    Route::patch('/daily-journal/{dailyJournalTask}', [DailyJournalController::class, 'update'])->name('daily-journal.update');
    Route::delete('/daily-journal/{dailyJournalTask}', [DailyJournalController::class, 'destroy'])->name('daily-journal.destroy');

    // Hanya user dengan role ERM yang bisa akses modul ERM
    Route::get('/erm', [ERMDashboardController::class, 'index'])
        ->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Manager')
        ->name('erm.dashboard');

    Route::get('/finance', [FinanceDashboardController::class, 'index'])
        ->middleware('role:Kasir|Admin|Finance|Marketing')
        ->name('finance.dashboard');

    // Piutang routes
    Route::middleware(['role:Kasir|Admin|Finance'])->prefix('finance')->group(function() {
        Route::get('piutang', [PiutangController::class, 'index'])->name('finance.piutang.index');
        Route::get('piutang/data', [PiutangController::class, 'data'])->name('finance.piutang.data');
        Route::post('piutang/{id}/receive', [PiutangController::class, 'receivePayment'])->name('finance.piutang.receive');
    });

    // Old dashboard URL: the dashboard now lives on "/"
    Route::get('/dashboard', fn (\Illuminate\Http\Request $request) => redirect()->route('dashboard.index', $request->query()));
    // One home widget's HTML, loaded by the dashboard after the page is shown (access checked per widget)
    Route::get('/dashboard/widget/{key}', [\App\Http\Controllers\Dashboard\DashboardController::class, 'widget'])->name('dashboard.widget');
    // Sumber Omset > "Lihat semua": every sold item of one category with its clinic split (AJAX)
    Route::get('/dashboard/omset-items', [\App\Http\Controllers\Dashboard\DashboardController::class, 'omsetItems'])->name('dashboard.omset-items');
    // Tindakan / Obat & Produk / Lab Terlaris > click an item: sales per month and buyers per wilayah (AJAX)
    Route::get('/dashboard/item-detail', [\App\Http\Controllers\Dashboard\DashboardController::class, 'itemDetail'])->name('dashboard.item-detail');
    // Kinerja Dokter > click a doctor: services, items, trend and patients of that doctor (AJAX)
    Route::get('/dashboard/dokter-detail', [\App\Http\Controllers\Dashboard\DashboardController::class, 'dokterDetail'])->name('dashboard.dokter-detail');
    // Kinerja Dokter > "Head to head": 2–3 doctors side by side (AJAX)
    Route::get('/dashboard/dokter-compare', [\App\Http\Controllers\Dashboard\DashboardController::class, 'dokterCompare'])->name('dashboard.dokter-compare');

    // Dashboard widgets/settings admin area
    Route::prefix('dashboard')->middleware('role:Admin|Ceo|Head Manager')->group(function () {
        Route::get('widgets', [\App\Http\Controllers\Dashboard\WidgetController::class, 'index'])->name('dashboard.widgets.index');
        Route::post('widgets/access', [\App\Http\Controllers\Dashboard\WidgetController::class, 'toggle'])->name('dashboard.widgets.toggle');
    });
    // AJAX: generate next employee `no_induk` in YYMMXXX format
    Route::get('hrd/employee/next-no-induk', [App\Http\Controllers\HRD\EmployeeController::class, 'nextNoInduk'])
        ->name('hrd.employee.nextNoInduk')->middleware('role:Hrd|Admin');
    // Memorandum routes moved to Workdoc section
    // compatibility redirect: old link without 'erm' prefix
    Route::get('/marketing/kategori-tindakan', function() {
        return redirect('/erm/marketing/kategori-tindakan');
    })->middleware('auth');

    Route::get('/workdoc', [WorkdocDashboardController::class, 'index'])
        ->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')
        ->name('workdoc.dashboard');

    // Akreditasi has been merged into Dokumen Kerja (Workdoc); keep old links working
    Route::get('/akreditasi/{path?}', function ($path = null) {
        return redirect('/workdoc/akreditasi' . ($path ? '/' . $path : ''));
    })->where('path', '.*')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin');

    // Laporan Insiden has been merged into Dokumen Kerja (Workdoc); keep old links working
    Route::get('/insiden/{path?}', function ($path = null) {
        return redirect('/workdoc/insiden/laporan_insiden' . ($path && $path !== 'laporan_insiden' ? '/' . preg_replace('#^laporan_insiden/#', '', $path) : ''));
    })->where('path', '.*')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin');

    // Brand, Kemasan & Vendor are managed from the Produk R&D page ("Kelola ..." buttons)
    Route::redirect('/rnd', '/rnd/produk')->name('rnd.dashboard');
    Route::get('/rnd/produk', [RndProdukController::class, 'index'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.index');
    Route::get('/rnd/produk/data', [RndProdukController::class, 'data'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.data');
    Route::get('/rnd/produk/options', [RndProdukController::class, 'options'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.options');
    Route::get('/rnd/produk/export', [RndProdukController::class, 'export'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.export');
    Route::get('/rnd/produk/user-search', [RndProdukController::class, 'userSearch'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.user-search');
    Route::put('/rnd/produk/timelines/{timeline}', [RndProdukController::class, 'updateProdukTimeline'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.timelines.update');
    Route::delete('/rnd/produk/timelines/{timeline}', [RndProdukController::class, 'destroyProdukTimeline'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.timelines.destroy');
    // Legalitas & sertifikasi (Notifikasi BPOM, Uji Cemaran, Halal, ...)
    Route::post('/rnd/produk/{produk}/sertifikasi', [\App\Http\Controllers\RndSertifikasiController::class, 'store'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.sertifikasi.store');
    Route::put('/rnd/sertifikasi/{sertifikasi}', [\App\Http\Controllers\RndSertifikasiController::class, 'update'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.sertifikasi.update');
    Route::delete('/rnd/sertifikasi/{sertifikasi}', [\App\Http\Controllers\RndSertifikasiController::class, 'destroy'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.sertifikasi.destroy');
    Route::get('/rnd/sertifikasi/{sertifikasi}/dokumen', [\App\Http\Controllers\RndSertifikasiController::class, 'document'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.sertifikasi.document');
    Route::get('/rnd/produk/timeline-data', [RndProdukController::class, 'timelineData'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.timeline-data');
    Route::put('/rnd/produk/sample-log/{sampleLog}', [RndProdukController::class, 'updateSampleLog'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.sample-log.update');
    Route::delete('/rnd/produk/sample-log/{sampleLog}', [RndProdukController::class, 'destroySampleLog'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.sample-log.destroy');
    Route::get('/rnd/produk/documents/{document}', [RndProdukController::class, 'viewProdukDocument'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.documents.show');
    Route::delete('/rnd/produk/documents/{document}', [RndProdukController::class, 'destroyProdukDocument'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.documents.destroy');
    // Rilis ke Master Obat (static path first so it is not taken as {produk})
    Route::get('/rnd/produk/obat-search', [RndProdukController::class, 'obatSearch'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.obat-search');
    Route::get('/rnd/produk/{produk}/rilis', [RndProdukController::class, 'releaseForm'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.release.form');
    Route::post('/rnd/produk/{produk}/rilis', [RndProdukController::class, 'release'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.release');
    Route::delete('/rnd/produk/{produk}/rilis', [RndProdukController::class, 'unrelease'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.release.destroy');
    Route::get('/rnd/produk/{produk}', [RndProdukController::class, 'show'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.show');
    Route::post('/rnd/produk/{produk}/notes', [RndProdukController::class, 'storeProdukNote'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.notes.store');
    Route::post('/rnd/produk/{produk}/timelines', [RndProdukController::class, 'storeProdukTimeline'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.timelines.store');
    Route::post('/rnd/produk/{produk}/documents', [RndProdukController::class, 'uploadProdukDocuments'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.documents.upload');
    Route::post('/rnd/produk', [RndProdukController::class, 'store'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.store');
    Route::put('/rnd/produk/{produk}', [RndProdukController::class, 'update'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.update');
    Route::delete('/rnd/produk/{produk}', [RndProdukController::class, 'destroy'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.products.destroy');
    Route::get('/rnd/masters/{master}/data', [RndMasterController::class, 'data'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.masters.data');
    Route::get('/rnd/masters/{master}/{id}', [RndMasterController::class, 'show'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.masters.show');
    Route::post('/rnd/masters/{master}', [RndMasterController::class, 'store'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.masters.store');
    Route::put('/rnd/masters/{master}/{id}', [RndMasterController::class, 'update'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.masters.update');
    Route::delete('/rnd/masters/{master}/{id}', [RndMasterController::class, 'destroy'])
        ->middleware('role:Admin|Rnd')
        ->name('rnd.masters.destroy');
});




// Belova Mengaji module
Route::get('/belova-mengaji', [BelovaMengajiController::class, 'index'])->middleware('auth')->name('belova.mengaji.index');
Route::get('/belova-mengaji/employees-data', [BelovaMengajiController::class, 'employeesData'])->middleware('auth')->name('belova.mengaji.employees.data');
Route::post('/belova-mengaji/store', [BelovaMengajiController::class, 'store'])->middleware('auth')->name('belova.mengaji.store');
// Analytics page for Belova Mengaji (placed with other Belova routes)
Route::get('/belova-mengaji/analytics', [BelovaMengajiController::class, 'analytics'])->middleware('auth')->name('belova.mengaji.analytics');
Route::get('/belova-mengaji/analytics/data', [BelovaMengajiController::class, 'analyticsData'])->middleware('auth')->name('belova.mengaji.analytics.data');
Route::get('/belova-mengaji/history', [BelovaMengajiController::class, 'history'])->middleware('auth')->name('belova.mengaji.history');
// Export routes (per-tanggal) - only include employees that have records that day
Route::get('/belova-mengaji/export/pdf', [BelovaMengajiController::class, 'exportPdf'])->middleware('auth')->name('belova.mengaji.export.pdf');
Route::get('/belova-mengaji/export/excel', [BelovaMengajiController::class, 'exportExcel'])->middleware('auth')->name('belova.mengaji.export.excel');

// Program Marketing: Marketing/Admin make & run, Manager/Head Manager/Ceo approve (roles checked in the controller)
Route::middleware('auth')->prefix('marketing/program')->name('marketing.program.')->controller(\App\Http\Controllers\Marketing\ProgramController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/data', 'data')->name('data');
    Route::get('/options', 'options')->name('options');
    Route::post('/', 'store')->name('store');
    Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    Route::put('/{id}', 'update')->whereNumber('id')->name('update');
    Route::post('/{id}/hasil', 'hasil')->whereNumber('id')->name('hasil');
    Route::get('/{id}/proposal', 'downloadProposal')->whereNumber('id')->name('proposal');
    Route::post('/{id}/proposal', 'uploadProposal')->whereNumber('id')->name('proposal.upload');
    Route::delete('/{id}/proposal', 'deleteProposal')->whereNumber('id')->name('proposal.delete');
    Route::post('/{id}/{action}', 'transition')->whereNumber('id')->whereIn('action', ['ajukan', 'setujui', 'tolak', 'mulai', 'selesai', 'batal'])->name('transition');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
});

// Rencana Tahunan: 12-month timeline of hari penting, promo, events, kegiatan klinik & content count - every logged-in user may look
Route::middleware('auth')->prefix('rencana-tahunan')->name('rencana-tahunan.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Marketing\RencanaTahunanController::class, 'index'])->name('index');
    Route::get('/data', [\App\Http\Controllers\Marketing\RencanaTahunanController::class, 'data'])->name('data');
    Route::get('/konten', [\App\Http\Controllers\Marketing\RencanaTahunanController::class, 'konten'])->name('konten');
});

// Events module (main menu "Events"): event list, patients per event and event billing - open to every logged-in user
Route::middleware('auth')->prefix('events')->name('events.')->group(function () {
    Route::get('/', [\App\Http\Controllers\EventsController::class, 'index'])->name('index');
    Route::get('/data', [\App\Http\Controllers\EventsController::class, 'data'])->name('data');
    Route::post('/', [\App\Http\Controllers\EventsController::class, 'store'])->name('store');
    Route::get('/{event}', [\App\Http\Controllers\EventsController::class, 'show'])->whereNumber('event')->name('show');
    Route::get('/{event}/edit-data', [\App\Http\Controllers\EventsController::class, 'editData'])->whereNumber('event')->name('edit-data');
    Route::put('/{event}', [\App\Http\Controllers\EventsController::class, 'update'])->whereNumber('event')->name('update');
    Route::delete('/{event}', [\App\Http\Controllers\EventsController::class, 'destroy'])->whereNumber('event')->name('destroy');
    Route::get('/{event}/patients', [\App\Http\Controllers\EventsController::class, 'patients'])->whereNumber('event')->name('patients');

    // Event billing (moved from Finance): the regular billing page in event mode
    Route::get('/{event}/billing', [\App\Http\Controllers\Finance\BillingController::class, 'eventCreate'])->whereNumber('event')->name('billing.create');
    Route::get('/{event}/billing/items/search', [\App\Http\Controllers\Finance\BillingController::class, 'searchEventItems'])->whereNumber('event')->name('billing.items');
    Route::post('/{event}/billing/start', [\App\Http\Controllers\Finance\BillingController::class, 'startEventBilling'])->whereNumber('event')->name('billing.start');

    Route::prefix('billing')->name('billing.')->group(function () {
        // read-only lookups the billing page needs (stock, gudang, patient search)
        Route::get('/gudang-data', [\App\Http\Controllers\Finance\BillingController::class, 'getGudangData'])->name('gudang-data');
        Route::get('/stock-info-modal', [\App\Http\Controllers\Finance\BillingController::class, 'stockInfoModal'])->name('stock-info-modal');
        Route::get('/riwayat-tindakan-obats', [\App\Http\Controllers\Finance\BillingController::class, 'riwayatTindakanObats'])->name('riwayat-tindakan-obats');
        Route::get('/tindakan-obats', [\App\Http\Controllers\Finance\BillingController::class, 'tindakanObats'])->name('tindakan-obats');
        Route::get('/lab-obats', [\App\Http\Controllers\Finance\BillingController::class, 'labObats'])->name('lab-obats');
        Route::get('/batch-details', [StokGudangController::class, 'getBatchDetails'])->name('batch-details');
        Route::get('/pasien-select2', [\App\Http\Controllers\ERM\PasienController::class, 'select2'])->name('pasien-select2');

        // writes / invoice access: event visits only (jenis_kunjungan 4)
        Route::middleware('event.visitation')->group(function () {
            Route::get('/data/{visitation_id}', [\App\Http\Controllers\Finance\BillingController::class, 'create'])->name('data');
            Route::post('/save', [\App\Http\Controllers\Finance\BillingController::class, 'saveBilling'])->name('save');
            Route::post('/create-invoice', [\App\Http\Controllers\Finance\BillingController::class, 'createInvoice'])->name('create-invoice');
            Route::post('/receive-payment', [\App\Http\Controllers\Finance\BillingController::class, 'receivePayment'])->name('receive-payment');
            Route::get('/invoice/{invoice}/print-nota', [\App\Http\Controllers\EventsController::class, 'printNota'])->whereNumber('invoice')->name('print-nota');
        });
    });
});
Route::get('/events/lebaran', [\App\Http\Controllers\Events\LebaranController::class, 'index'])
    ->middleware('auth')
    ->name('events.lebaran.index');
Route::get('/events/lebaran/data', [\App\Http\Controllers\Events\LebaranController::class, 'data'])
    ->middleware('auth')
    ->name('events.lebaran.data');
Route::post('/events/lebaran/import', [\App\Http\Controllers\Events\LebaranController::class, 'import'])
    ->middleware('auth')
    ->name('events.lebaran.import');
Route::post('/events/lebaran/{lebaran}/mark-sent', [\App\Http\Controllers\Events\LebaranController::class, 'markSent'])
    ->middleware('auth')
    ->name('events.lebaran.mark_sent');

// Running section (index only)
Route::get('/running', [\App\Http\Controllers\RunningController::class, 'index'])
    ->middleware('auth')
    ->name('running.index');
Route::get('/running/data', [\App\Http\Controllers\RunningController::class, 'data'])
    ->middleware('auth')
    ->name('running.data');
Route::post('/running/import', [\App\Http\Controllers\RunningController::class, 'import'])
    ->middleware('auth')
    ->name('running.import');
Route::get('/running/export-csv', [\App\Http\Controllers\RunningController::class, 'exportCsv'])
    ->middleware('auth')
    ->name('running.export_csv');
Route::post('/running/verify', [\App\Http\Controllers\RunningController::class, 'verify'])
    ->middleware('auth')
    ->name('running.verify');
Route::post('/running/{id}/mark-email-sent', [\App\Http\Controllers\RunningController::class, 'markEmailSent'])
    ->middleware('auth')
    ->name('running.mark_email_sent');
Route::post('/running/{id}/toggle-email-sent', [\App\Http\Controllers\RunningController::class, 'toggleEmailSent'])
    ->middleware('auth')
    ->name('running.toggle_email_sent');
Route::get('/running/find', [\App\Http\Controllers\RunningController::class, 'find'])
    ->middleware('auth')
    ->name('running.find');
Route::get('/running/ticket/{id}', [\App\Http\Controllers\RunningController::class, 'ticket'])
    ->middleware('auth')
    ->name('running.ticket');
Route::get('/running/ticket-html/{id}', [\App\Http\Controllers\RunningController::class, 'ticketHtml'])
    ->middleware('auth')
    ->name('running.ticket.html');

    

// Public-facing Belova Premiere Run page (no auth required)
Route::get('/belovapremiererun', function(){
    return view('belovapremiererun.index');
})->name('belovapremiererun.index');

// Public data endpoint for the Belova Premiere Run datatable
Route::get('/belovapremiererun/data', [\App\Http\Controllers\RunningController::class, 'data'])
    ->name('belovapremiererun.data');

// Public ticket HTML (fragment) for Belova Premiere Run, used by public page JS
Route::get('/belovapremiererun/ticket-html/{id}', [\App\Http\Controllers\RunningController::class, 'publicTicketHtml'])
    ->name('belovapremiererun.ticket_html');

// Public download route for generated ticket images (if available)
Route::get('/belovapremiererun/ticket-download/{id}', [\App\Http\Controllers\RunningController::class, 'publicTicketImageDownload'])
    ->name('belovapremiererun.ticket_download');

// Verify peserta with notes (AJAX)
Route::post('/running/{id}/verify-with-notes', [\App\Http\Controllers\RunningController::class, 'verifyWithNotes'])
    ->middleware('auth')
    ->name('running.verify_with_notes');

// Store generated ticket image for peserta (called from UI after html2canvas)
Route::post('/running/store-ticket-image', [\App\Http\Controllers\RunningController::class, 'storeTicketImage'])
    ->middleware('auth')
    ->name('running.store_ticket_image');
// Interstitial preview page for WhatsApp message (copies message and opens chat)
Route::get('/running/wa-preview', [\App\Http\Controllers\RunningController::class, 'waPreview'])
    ->middleware('auth')
    ->name('running.wa_preview');

// SatuSehat lives in the Admin Panel; klinik configs are edited in Admin > Klinik Setting (tab SatuSehat)
Route::get('/satusehat', fn () => redirect()->route('admin.klinik_settings.index'))->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.index');

Route::prefix('satusehat')->middleware(['auth','role:SatuSehat|Admin'])->group(function () {
    Route::get('/clinics/{any?}', fn () => redirect()->route('admin.klinik_settings.index'))->where('any', '.*')->name('satusehat.clinics.index');
    Route::post('/clinics/{clinicConfig}/link', [\App\Http\Controllers\SatusehatClinicController::class, 'link'])->name('satusehat.clinics.link');
    Route::delete('/clinics/{clinicConfig}', [\App\Http\Controllers\SatusehatClinicController::class, 'destroy'])->name('satusehat.clinics.destroy');
    Route::post('/clinics/{clinicConfig}/token', [\App\Http\Controllers\SatusehatClinicController::class, 'requestToken'])->name('satusehat.clinics.token');
});

// SatuSehat Locations CRUD
Route::prefix('satusehat')->middleware(['auth','role:SatuSehat|Admin'])->group(function () {
    // Locations are edited per klinik in Admin > Klinik Setting (tab SatuSehat)
    Route::get('/locations/{any?}', fn () => redirect()->route('admin.klinik_settings.index'))->where('any', '.*')->name('satusehat.locations.index');
    Route::post('/locations/{location}/link', [\App\Http\Controllers\Satusehat\LocationController::class, 'link'])->name('satusehat.locations.link');
    Route::delete('/locations/{location}', [\App\Http\Controllers\Satusehat\LocationController::class, 'destroy'])->name('satusehat.locations.destroy');
});

// Dokter Mapping (SatuSehat)
Route::prefix('satusehat')->middleware(['auth','role:SatuSehat|Admin'])->group(function () {
    Route::get('/mapping-dokter', [\App\Http\Controllers\Satusehat\DokterMappingController::class, 'index'])->name('satusehat.dokter_mapping.index');
    Route::match(['get','post'], '/mapping-dokter/data', [\App\Http\Controllers\Satusehat\DokterMappingController::class, 'data'])->name('satusehat.dokter_mapping.data');
    Route::post('/mapping-dokter', [\App\Http\Controllers\Satusehat\DokterMappingController::class, 'store'])->name('satusehat.dokter_mapping.store');
});

// Satusehat - Pasien (index + AJAX data for today's visitations)
Route::get('/satusehat/pasiens', [SatusehatPasienController::class, 'index'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.index');
Route::get('/satusehat/pasiens/data', [SatusehatPasienController::class, 'data'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.data');
Route::get('/satusehat/pasiens/{visitation}/get-data', [SatusehatPasienController::class, 'getKemkesPatient'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.get_kemkes');
Route::post('/satusehat/pasiens/{visitation}/create-encounter', [SatusehatPasienController::class, 'createKemkesEncounter'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.create_encounter');
Route::post('/satusehat/pasiens/{visitation}/send-condition', [SatusehatPasienController::class, 'createKemkesCondition'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.send_condition');
Route::post('/satusehat/pasiens/{visitation}/update-encounter', [SatusehatPasienController::class, 'updateKemkesEncounter'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.update_encounter');
Route::post('/satusehat/pasiens/{visitation}/finish-encounter', [SatusehatPasienController::class, 'finishKemkesEncounter'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.finish_encounter');
Route::post('/satusehat/pasiens/{visitation}/send-medication', [SatusehatPasienController::class, 'sendKemkesMedication'])->middleware(['auth','role:SatuSehat|Admin'])->name('satusehat.pasiens.send_medication');

Route::prefix('bcl')->middleware(['auth', 'role:Kos|Admin'])->group(function () {
    // Kamar (hub operasional)
    Route::get('/rooms', [RoomsController::class, 'index'])->name('bcl.rooms');
    Route::get('/rooms/data', [RoomsController::class, 'data'])->name('bcl.rooms.data');
    Route::get('/rooms/form-data', [RoomsController::class, 'formData'])->name('bcl.rooms.form_data');
    Route::get('/rooms/deleted-data', [RoomsController::class, 'deletedData'])->name('bcl.rooms.deleted_data');
    Route::get('/rooms/unpaid-data', [RoomsController::class, 'unpaidData'])->name('bcl.rooms.unpaid_data');
    Route::get('/rooms/extra-bed-data', [RoomsController::class, 'extraBedData'])->name('bcl.rooms.extra_bed_data');
    Route::post('/rooms/store', [RoomsController::class, 'store'])->name('bcl.rooms.store');
    Route::get('/rooms/edit/{id}', [RoomsController::class, 'edit'])->name('bcl.rooms.edit');
    Route::post('/rooms/update', [RoomsController::class, 'update'])->name('bcl.rooms.update');
    Route::post('/rooms/delete/{id}', [RoomsController::class, 'destroy'])->name('bcl.rooms.delete')->middleware('can:bcl-supervise');
    Route::post('/rooms/restore/{id}', [RoomsController::class, 'restore'])->name('bcl.rooms.restore');
    Route::get('/rooms/price-suggestion', [RoomsController::class, 'priceSuggestion'])->name('bcl.rooms.price_suggestion');
    Route::get('/rooms/{id}/booking-queue', [RoomsController::class, 'bookingQueue'])->name('bcl.rooms.booking_queue');
    Route::get('/rooms/{id}/wifi', [RoomsController::class, 'wifi'])->name('bcl.rooms.wifi');
    Route::get('/rooms/{id}/history', [RoomsController::class, 'history'])->name('bcl.rooms.history');
    Route::get('/rooms/{id}', [PricelistController::class, 'get_room_pricelist'])->name('bcl.pricelist.get_pl_room');
    Route::post('/rooms/sewa', [tr_renterController::class, 'sewa'])->name('bcl.rooms.sewa');

    // Transaksi sewa
    Route::any('/transaksi', [tr_renterController::class, 'index'])->name('bcl.transaksi.index');
    Route::get('/transaksi/show/{id}', [tr_renterController::class, 'show'])->name('bcl.transaksi.show');
    Route::post('/transaksi/delete/{id}', [tr_renterController::class, 'destroy'])->name('bcl.transaksi.delete')->middleware('can:bcl-supervise');
    Route::post('/transaksi/refund', [tr_renterController::class, 'refund'])->name('bcl.transaksi.refund');
    Route::post('/transaksi/checkout', [tr_renterController::class, 'checkout'])->name('bcl.transaksi.checkout');
    Route::post('/transaksi/batal', [tr_renterController::class, 'cancelBooking'])->name('bcl.transaksi.cancel')->middleware('can:bcl-supervise');
    Route::post('/transaksi/update', [tr_renterController::class, 'updateTransaction'])->name('bcl.transaksi.update')->middleware('can:bcl-supervise');
    Route::get('/transaksi/renewals', [tr_renterController::class, 'renewals'])->name('bcl.transaksi.renewals');
    Route::post('/transaksi/perpanjang-massal', [tr_renterController::class, 'bulkRenew'])->name('bcl.transaksi.bulk_renew');
    Route::get('/transaksi/{id}/inspections', [tr_renterController::class, 'inspections'])->name('bcl.transaksi.inspections');
    Route::post('/transaksi/inspection', [tr_renterController::class, 'storeInspection'])->name('bcl.transaksi.inspection');
    Route::post('/transaksi/reschedule', [tr_renterController::class, 'reschedule'])->name('bcl.transaksi.reschedule');
    Route::post('/transaksi/change-room', [tr_renterController::class, 'changeRoom'])->name('bcl.transaksi.change_room');
    Route::get('/transaksi/change-room/options/{id}', [tr_renterController::class, 'changeRoomOptions'])->name('bcl.transaksi.change_room.options');
    Route::get('/transaksi/cetak/{id}', [tr_renterController::class, 'cetak'])->name('bcl.transaksi.cetak');
    Route::get('/transaksi/refund/cetak/{doc_id}/{renter_id?}', [tr_renterController::class, 'cetakRefund'])->name('bcl.transaksi.cetak_refund');
    Route::get('/extrarent/availability', [extra_rentController::class, 'availability'])->name('bcl.extrarent.availability');
    Route::post('/extrarent/store', [extra_rentController::class, 'store'])->name('bcl.extrarent.store');
    Route::post('/extrarent/delete/{kode}', [extra_rentController::class, 'destroy'])->name('bcl.extrarent.delete')->middleware('can:bcl-supervise');

    // Penyewa
    Route::get('/renter', [RenterController::class, 'index'])->name('bcl.renter.index');
    Route::post('/renter/store', [RenterController::class, 'store'])->name('bcl.renter.store');
    Route::post('/renter/quick-store', [RenterController::class, 'quickStore'])->name('bcl.renter.quick_store');
    Route::get('/renter/detail/{id}', [RenterController::class, 'detail'])->name('bcl.renter.detail');
    Route::get('/renter/rules/{id}', [RenterController::class, 'rulesPreview'])->name('bcl.renter.rules');
    Route::get('/renter/edit/{id}', [RenterController::class, 'edit'])->name('bcl.renter.edit');
    Route::post('/renter/update', [RenterController::class, 'update'])->name('bcl.renter.update');
    Route::post('/renter/delete/{id}', [RenterController::class, 'destroy'])->name('bcl.renter.delete')->middleware('can:bcl-supervise');

    // Inventaris
    Route::get('/inventories', [InventoriesController::class, 'index'])->name('bcl.inventories.index');
    Route::get('/inventories/data', [InventoriesController::class, 'data'])->name('bcl.inventories.data');
    Route::get('/inventories/stats', [InventoriesController::class, 'stats'])->name('bcl.inventories.stats');
    Route::post('/inventories/store', [InventoriesController::class, 'store'])->name('bcl.inventories.store');
    Route::get('/inventories/edit/{id}', [InventoriesController::class, 'edit'])->name('bcl.inventories.edit');
    Route::post('/inventories/update', [InventoriesController::class, 'update'])->name('bcl.inventories.update');
    Route::post('/inventories/delete/{id}', [InventoriesController::class, 'destroy'])->name('bcl.inventories.delete')->middleware('can:bcl-supervise');
    Route::get('/inventories/show/{id}', [InventoriesController::class, 'show'])->name('bcl.inventories.show');
    Route::post('/inventories/maintenance', [InventoriesController::class, 'storeMaintenance'])->name('bcl.inventories.maintenance.store');
    Route::post('/inventories/maintenance/update', [InventoriesController::class, 'updateMaintenance'])->name('bcl.inventories.maintenance.update');
    Route::post('/inventories/maintenance/delete', [InventoriesController::class, 'deleteMaintenance'])->name('bcl.inventories.maintenance.delete')->middleware('can:bcl-supervise');
    Route::post('/inventories/export/pdf', [InventoriesController::class, 'exportPdf'])->name('bcl.inventories.export.pdf');

    // Keuangan (Pemasukan & Pengeluaran berbagi satu menu)
    Route::get('/finance', [FinJurnalController::class, 'finance'])->name('bcl.finance');
    Route::any('/finance/income', [FinJurnalController::class, 'index'])->name('bcl.income.index');
    Route::post('/finance/income/delete/{id}', [FinJurnalController::class, 'income_delete'])->name('bcl.income.delete')->middleware('can:bcl-supervise');
    Route::post('/finance/income/store', [FinJurnalController::class, 'store'])->name('bcl.income.store');
    Route::any('/finance/expense', [FinJurnalController::class, 'expense'])->name('bcl.expense.index');
    Route::get('/finance/expense/view/{id}', [FinJurnalController::class, 'expense_show'])->name('bcl.expense.show');
    Route::post('/finance/expense/delete/{id}', [FinJurnalController::class, 'expense_delete'])->name('bcl.expense.delete')->middleware('can:bcl-supervise');
    Route::post('/finance/expense/store', [FinJurnalController::class, 'store_expense'])->name('bcl.expense.store');
    Route::post('/finance/deposit/topup', [FinJurnalController::class, 'topup_deposit'])->name('bcl.deposit.topup');
    Route::post('/finance/income/update', [FinJurnalController::class, 'updatePayment'])->name('bcl.income.update')->middleware('can:bcl-supervise');
    Route::post('/finance/jaminan', [FinJurnalController::class, 'guarantee'])->name('bcl.guarantee');
    Route::get('/finance/laporan', [FinJurnalController::class, 'report'])->name('bcl.report');

    // Pengaturan (Harga, Kategori, WiFi, Template Chat berbagi satu menu)
    Route::get('/pengaturan', [PricelistController::class, 'settings'])->name('bcl.settings');
    Route::get('/pengaturan/harga', [PricelistController::class, 'index'])->name('bcl.pricelist.index');
    Route::post('/pricelist/store', [PricelistController::class, 'store'])->name('bcl.pricelist.store');
    Route::get('/pricelist/edit/{id}', [PricelistController::class, 'edit'])->name('bcl.pricelist.edit');
    Route::post('/pricelist/update', [PricelistController::class, 'update'])->name('bcl.pricelist.update');
    Route::post('/pricelist/delete/{id}', [PricelistController::class, 'destroy'])->name('bcl.pricelist.delete')->middleware('can:bcl-supervise');
    Route::post('/tambahanpl', [pricelist_tambahanController::class, 'store'])->name('bcl.extra_pl.store');
    Route::get('/tambahanpl/edit/{id}', [pricelist_tambahanController::class, 'edit'])->name('bcl.extra_pl.edit');
    Route::post('/tambahanpl/update', [pricelist_tambahanController::class, 'update'])->name('bcl.extra_pl.update');
    Route::post('/tambahanpl/delete/{id}', [pricelist_tambahanController::class, 'destroy'])->name('bcl.extra_pl.delete')->middleware('can:bcl-supervise');

    Route::get('/pengaturan/kategori', [RoomCategoryController::class, 'index'])->name('bcl.category.index');
    Route::post('/category/store', [RoomCategoryController::class, 'store'])->name('bcl.category.store');
    Route::get('/category/edit/{id}', [RoomCategoryController::class, 'edit'])->name('bcl.category.edit');
    Route::post('/category/update', [RoomCategoryController::class, 'update'])->name('bcl.category.update');
    Route::post('/category/delete/{id}', [RoomCategoryController::class, 'destroy'])->name('bcl.category.delete')->middleware('can:bcl-supervise');
    Route::post('/category/restore/{id}', [RoomCategoryController::class, 'restore'])->name('bcl.category.restore');
    Route::post('/category/forcedelete/{id}', [RoomCategoryController::class, 'forcedelete'])->name('bcl.category.forcedelete')->middleware('can:bcl-supervise');
    Route::post('/images/store', [RoomCategoryImageController::class, 'store'])->name('bcl.images.store');
    Route::post('/images/delete/{id}', [RoomCategoryImageController::class, 'destroy'])->name('bcl.images.delete')->middleware('can:bcl-supervise');

    // WiFi Kamar is managed from Router WiFi now (passwords there are written to bcl_room_wifi too)
    Route::redirect('/pengaturan/wifi', '/bcl/pengaturan/router-wifi')->name('bcl.roomwifi.index');
    Route::get('/wifi/data', [RoomWifiController::class, 'data'])->name('bcl.roomwifi.data');
    Route::post('/wifi/store', [RoomWifiController::class, 'store'])->name('bcl.roomwifi.store');
    Route::get('/wifi/edit/{id}', [RoomWifiController::class, 'edit'])->name('bcl.roomwifi.edit');
    Route::post('/wifi/update/{id}', [RoomWifiController::class, 'update'])->name('bcl.roomwifi.update');
    Route::post('/wifi/delete/{id}', [RoomWifiController::class, 'destroy'])->name('bcl.roomwifi.delete');

    // Router WiFi (MikroTik): hotspot users, speed profiles, online devices, queues, SSID, log
    Route::get('/pengaturan/router-wifi', [\App\Http\Controllers\BCL\RouterWifiController::class, 'index'])->name('bcl.router.index');
    Route::prefix('router-wifi')->name('bcl.router.')->controller(\App\Http\Controllers\BCL\RouterWifiController::class)->group(function () {
        Route::get('/status', 'status')->name('status');
        Route::get('/users', 'users')->name('users');
        Route::post('/users/save', 'saveUser')->name('users.save');
        Route::post('/users/toggle', 'toggleUser')->name('users.toggle');
        Route::post('/users/kick', 'kickUser')->name('users.kick');
        Route::post('/users/bulk-password', 'bulkPassword')->name('users.bulk');
        Route::post('/users/guest', 'addGuest')->name('users.guest');
        Route::post('/users/guest/remove', 'removeGuest')->name('users.guest.remove');
        Route::get('/profiles', 'profiles')->name('profiles');
        Route::post('/profiles/save', 'saveProfile')->name('profiles.save');
        Route::get('/active', 'active')->name('active');
        Route::post('/active/remove', 'removeActive')->name('active.remove');
        Route::get('/queues', 'queues')->name('queues');
        Route::post('/queues/save', 'saveQueue')->name('queues.save');
        Route::get('/ssid', 'ssid')->name('ssid');
        Route::post('/ssid/save', 'saveSsid')->name('ssid.save');
        Route::get('/logs', 'logs')->name('logs');
    });

    // Template Chat hidden for now (2026-12-12): nothing used the templates. Data and endpoints are kept.
    Route::redirect('/pengaturan/template-chat', '/bcl/pengaturan')->name('bcl.chat_template.index');
    Route::get('/chat-template/data', [ChatTemplateController::class, 'data'])->name('bcl.chat_template.data');
    Route::post('/chat-template/store', [ChatTemplateController::class, 'store'])->name('bcl.chat_template.store');
    Route::get('/chat-template/edit/{id}', [ChatTemplateController::class, 'edit'])->name('bcl.chat_template.edit');
    Route::post('/chat-template/update/{id}', [ChatTemplateController::class, 'update'])->name('bcl.chat_template.update');
    Route::post('/chat-template/delete/{id}', [ChatTemplateController::class, 'destroy'])->name('bcl.chat_template.delete');
    Route::get('/pengaturan/log', [FinJurnalController::class, 'auditLog'])->name('bcl.audit')->middleware('can:bcl-supervise');

    // Alamat lama halaman yang dipindah ke menu Pengaturan
    Route::redirect('/pricelist', '/bcl/pengaturan/harga');
    Route::redirect('/category', '/bcl/pengaturan/kategori');
    Route::redirect('/wifi', '/bcl/pengaturan/wifi');
    Route::redirect('/chat-template', '/bcl/pengaturan/template-chat');
});
















Route::get('/hrd/absensi-rekap/export-excel', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'exportExcel'])->name('hrd.absensi_rekap.export_excel');
// Admin: visitation CSV import (dashboard form posts here)
Route::post('/admin/visitations/import', [\App\Http\Controllers\Admin\VisitationImportController::class, 'import'])
    ->name('admin.visitations.import')
    ->middleware(['auth','role:Admin']);

// Preview CSV before import (returns JSON preview)
Route::post('/admin/visitations/preview', [\App\Http\Controllers\Admin\VisitationImportController::class, 'preview'])
    ->name('admin.visitations.preview')
    ->middleware(['auth','role:Admin']);
// ERM Routes
// Shared "Daftarkan Kunjungan" modal: the ERM roles plus Marketing (registers visits from a CRM follow up)
Route::prefix('erm')->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Kasir|Marketing|Manager')->group(function () {
    Route::get('/pasiens/select2', [PasienController::class, 'select2'])->name('erm.pasiens.select2');
    Route::post('/visitations', [VisitationController::class, 'store'])->name('erm.visitations.store');
    Route::get('/visitations/referral-context', [VisitationController::class, 'referralContext'])->name('erm.visitations.referral-context');
    Route::get('/visitation/cek-antrian', [VisitationController::class, 'cekAntrian'])->name('erm.visitations.cekAntrian');
    Route::get('/rawatjalans/queue-calendar', [RawatJalanController::class, 'queueCalendar'])->name('erm.rawatjalans.queueCalendar');
    // Tahap Pelayanan shared by Rawat Jalan, Billing and E-Resep
    Route::get('/alur-pelayanan/summary', [\App\Http\Controllers\ERM\AlurPelayananController::class, 'summary'])->name('erm.alur-pelayanan.summary');
    Route::get('/alur-pelayanan/list', [\App\Http\Controllers\ERM\AlurPelayananController::class, 'list'])->name('erm.alur-pelayanan.list');
    Route::get('/alur-pelayanan/{visitation}/timeline', [\App\Http\Controllers\ERM\AlurPelayananController::class, 'timeline'])->name('erm.alur-pelayanan.timeline');
    Route::get('/alur-pelayanan/{visitation}/tagihan', [\App\Http\Controllers\ERM\AlurPelayananController::class, 'tagihan'])->name('erm.alur-pelayanan.tagihan');
});

// Manajemen Stok, Transfer Antar Gudang & Penyesuaian Stok: the ERM roles plus Marketing
Route::prefix('erm')->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Kasir|Marketing')->group(function () {
    // AJAX endpoint for nilai stok gudang & keseluruhan
    Route::get('/stok-gudang/nilai-stok', [\App\Http\Controllers\ERM\StokGudangController::class, 'getNilaiStok'])->name('erm.stok-gudang.nilai-stok');
    // Export stok gudang to Excel
    Route::get('/stok-gudang/export', [\App\Http\Controllers\ERM\StokGudangController::class, 'exportToExcel'])->name('erm.stok-gudang.export');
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
    Route::get('/kartu-stok/detail', [App\Http\Controllers\ERM\KartuStokController::class, 'detail'])->name('erm.kartustok.detail');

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
        Route::get('/', [\App\Http\Controllers\ERM\IsiUlangResepController::class, 'index'])->name('erm.isi-ulang-resep.index');
        Route::get('/data', [\App\Http\Controllers\ERM\IsiUlangResepController::class, 'data'])->name('erm.isi-ulang-resep.data');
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
    // Dokter to Perawat notification
        Route::post('/send-notif-perawat', [App\Http\Controllers\ERM\RawatJalanController::class, 'sendNotifToPerawat'])->middleware('auth');
        Route::post('/send-notif-dokter', [App\Http\Controllers\ERM\RawatJalanController::class, 'sendNotifToDokter'])->middleware('auth');
            // ...existing ERM routes...
        Route::get('fakturretur', [\App\Http\Controllers\ERM\FakturReturController::class, 'index'])->name('erm.fakturretur.index')->middleware('role:Admin|Farmasi');
        Route::get('fakturretur/faktur-options', [\App\Http\Controllers\ERM\FakturReturController::class, 'fakturOptions'])->name('erm.fakturretur.faktur-options')->middleware('role:Admin|Farmasi');
        Route::get('fakturretur/create', [\App\Http\Controllers\ERM\FakturReturController::class, 'create'])->name('erm.fakturretur.create')->middleware('role:Admin|Farmasi');
        Route::post('fakturretur', [\App\Http\Controllers\ERM\FakturReturController::class, 'store'])->name('erm.fakturretur.store')->middleware('role:Admin|Farmasi');
        Route::get('fakturretur/{id}', [\App\Http\Controllers\ERM\FakturReturController::class, 'show'])->name('erm.fakturretur.show')->middleware('role:Admin|Farmasi');
        Route::post('fakturretur/{id}/approve', [\App\Http\Controllers\ERM\FakturReturController::class, 'approve'])->name('erm.fakturretur.approve')->middleware('role:Admin|Farmasi');
        Route::post('fakturretur/{id}/reject', [\App\Http\Controllers\ERM\FakturReturController::class, 'reject'])->name('erm.fakturretur.reject')->middleware('role:Admin|Farmasi');
    

    // Export FakturBeli items to CSV/Excel-compatible file
    Route::get('/fakturbeli/items/export', [\App\Http\Controllers\ERM\FakturBeliController::class, 'exportItemsExcel'])->name('erm.fakturbeli.items.export')->middleware('role:Admin|Farmasi');
    Route::get('/get-notif', [App\Http\Controllers\ERM\RawatJalanController::class, 'getNotif'])->middleware('auth');
    Route::post('/notif-mark-read', [App\Http\Controllers\ERM\RawatJalanController::class, 'markNotifRead'])->middleware('auth')->name('erm.rawatjalans.notification-mark-read');
    Route::post('/notif-mark-all-read', [App\Http\Controllers\ERM\RawatJalanController::class, 'markAllNotifRead'])->middleware('auth')->name('erm.rawatjalans.notification-mark-all-read');
    Route::get('/notif-unread-count', [App\Http\Controllers\ERM\RawatJalanController::class, 'notificationUnreadCount'])->middleware('auth')->name('erm.rawatjalans.notification-unread-count');
    Route::get('/notif-history', [App\Http\Controllers\ERM\RawatJalanController::class, 'notificationHistory'])->middleware('auth')->name('erm.rawatjalans.notification-history');

    // Allow ERM pages to search kode tindakan and fetch bundled obats without requiring Marketing role
    Route::get('/kodetindakan/search', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'search']);
    Route::get('/kodetindakan/{id}/obats', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'getObats']);
    // Kategori Tindakan routes (marketing master data)
    Route::get('/marketing/kategori-tindakan', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'index'])->name('marketing.kategori.index');
    Route::post('/marketing/kategori-tindakan', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'store'])->name('marketing.kategori.store');
    Route::delete('/marketing/kategori-tindakan/{id}', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'destroy'])->name('marketing.kategori.destroy');
    // Inform consent text of a kategori (used by paket that pick it and have no own text)
    Route::get('/marketing/kategori-tindakan/{id}/consent', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'consent'])->name('marketing.kategori.consent');
    Route::post('/marketing/kategori-tindakan/{id}/consent', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'saveConsent'])->name('marketing.kategori.consent.save');
    Route::post('/marketing/kategori-tindakan/import', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'importPreview'])->name('marketing.kategori.import.preview');
    Route::post('/marketing/kategori-tindakan/import/apply', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'importApply'])->name('marketing.kategori.import.apply');
    // Select2 search for kategori (used by kode tindakan form)
    Route::get('/erm/kategori-tindakan/search', [\App\Http\Controllers\Marketing\KategoriTindakanController::class, 'search'])->name('marketing.kategori.search');
    // Bulk activate/deactivate (Admin)
    Route::post('/kodetindakan/action/bulk-set-active', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'bulkSetActive'])->middleware('role:Admin');
    Route::post('/marketing/kodetindakan/import', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'importCsv'])->middleware('role:Admin');
    // Allow ERM pages to get kode tindakan details (includes hpp)
    Route::get('/kodetindakan/{id}', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'show']);

    // AJAX: Get allow_post value for InformConsent
    Route::get('/inform-consent/{id}/get', [App\Http\Controllers\ERM\TindakanController::class, 'getInformConsentAllowPost']);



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

    Route::get('/obat-masuk/detail', [App\Http\Controllers\ERM\ObatMasukController::class, 'detail'])->name('erm.obatmasuk.detail');
    Route::get('/fakturpembelian/{id}/print', [App\Http\Controllers\ERM\FakturBeliController::class, 'printFaktur'])->name('erm.fakturbeli.print');
    Route::get('/fakturpembelian/{id}/json', [App\Http\Controllers\ERM\FakturBeliController::class, 'showJson'])->name('erm.fakturbeli.json');
    // DataTables AJAX for Mutasi Obat Masuk
    Route::get('/obat-masuk/data', [App\Http\Controllers\ERM\ObatMasukController::class, 'data'])->name('erm.obatmasuk.data');
    // Mutasi Obat Masuk
    Route::get('/obat-masuk', [App\Http\Controllers\ERM\ObatMasukController::class, 'index'])->name('erm.obatmasuk.index');
    // Add PUT/PATCH route for updating Obat
    Route::put('/obat/{id}', [App\Http\Controllers\ERM\ObatController::class, 'update'])->name('erm.obat.update');
    Route::patch('/obat/{id}', [App\Http\Controllers\ERM\ObatController::class, 'update']);
    // Export Obat data to Excel
    Route::get('/obat/export-excel', [App\Http\Controllers\ERM\ObatController::class, 'exportExcel'])->name('erm.obat.export-excel');
    // Harga jual obat: margin per obat and price changes with approval (Farmasi/Admin propose, Admin/Finance approve)
    Route::redirect('/monitor-profit', '/erm/harga-jual');
    Route::prefix('harga-jual')->middleware('role:Admin|Farmasi|Finance')->group(function () {
        Route::get('/', [App\Http\Controllers\ERM\HargaJualController::class, 'index'])->name('erm.harga-jual.index');
        Route::get('/data', [App\Http\Controllers\ERM\HargaJualController::class, 'data'])->name('erm.harga-jual.data');
        Route::get('/pengajuan', [App\Http\Controllers\ERM\HargaJualController::class, 'pengajuanData'])->name('erm.harga-jual.pengajuan');
        Route::get('/obat/{obat}/riwayat', [App\Http\Controllers\ERM\HargaJualController::class, 'riwayat'])->name('erm.harga-jual.riwayat');
        Route::post('/pengajuan', [App\Http\Controllers\ERM\HargaJualController::class, 'store'])->middleware('role:Admin|Farmasi')->name('erm.harga-jual.store');
        Route::post('/pengajuan/{id}/batal', [App\Http\Controllers\ERM\HargaJualController::class, 'batal'])->middleware('role:Admin|Farmasi')->name('erm.harga-jual.batal');
        Route::post('/pengajuan/approve', [App\Http\Controllers\ERM\HargaJualController::class, 'approve'])->middleware('role:Admin|Finance')->name('erm.harga-jual.approve');
        // HNA / HPP that look wrong: recalculated from the latest faktur, Admin only
        Route::post('/hitung-ulang', [App\Http\Controllers\ERM\HargaJualController::class, 'hitungUlang'])->middleware('role:Admin')->name('erm.harga-jual.hitung-ulang');
        Route::post('/pengajuan/{id}/reject', [App\Http\Controllers\ERM\HargaJualController::class, 'reject'])->middleware('role:Admin|Finance')->name('erm.harga-jual.reject');
    });
        // Inline update stok fisik for hasil stok opname
        Route::post('stokopname-item/{id}/update-stok-fisik', [App\Http\Controllers\ERM\StokOpnameController::class, 'updateStokFisik'])->middleware('role:Admin|Farmasi|Beautician|Lab')->name('erm.stokopnameitem.update-stok-fisik');
        Route::get('stokopname-item/{id}/temuan-history', [App\Http\Controllers\ERM\StokOpnameController::class, 'getTemuanHistory'])->name('erm.stokopnameitem.temuan-history');
        // Record-only temuan entries (added from modal)
        Route::post('stokopname-item/{id}/add-temuan-record', [App\Http\Controllers\ERM\StokOpnameController::class, 'addTemuanRecord'])->middleware('role:Admin|Farmasi|Beautician|Lab')->name('erm.stokopnameitem.add-temuan-record');
    // AJAX endpoints for select2 (controller)
    Route::get('ajax/obat', [App\Http\Controllers\ERM\MasterFakturController::class, 'ajaxObat'])->middleware('role:Admin|Farmasi|Beautician|Lab');
    // Zat Aktif AJAX endpoints (moved to controller)
    Route::get('ajax/zataktif', [App\Http\Controllers\ERM\ZatAktifController::class, 'index']);
    Route::post('ajax/zataktif', [App\Http\Controllers\ERM\ZatAktifController::class, 'store']);
    Route::put('ajax/zataktif/{id}', [App\Http\Controllers\ERM\ZatAktifController::class, 'update']);
    Route::post('ajax/zataktif/{id}/merge', [App\Http\Controllers\ERM\ZatAktifController::class, 'merge']);
    Route::delete('ajax/zataktif/{id}', [App\Http\Controllers\ERM\ZatAktifController::class, 'destroy']);
    // Single obat details for AJAX (used by various JS fallbacks)
    Route::get('ajax/obat/{id}', [App\Http\Controllers\ERM\ObatController::class, 'edit']);
    Route::get('ajax/pemasok', [App\Http\Controllers\ERM\MasterFakturController::class, 'ajaxPemasok'])->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::get('ajax/principal', [App\Http\Controllers\ERM\MasterFakturController::class, 'ajaxPrincipal'])->middleware('role:Admin|Farmasi|Beautician|Lab');

        // Kartu Stok
        Route::get('/kartu-stok', [App\Http\Controllers\ERM\KartuStokController::class, 'index'])->name('erm.kartustok.index');
        Route::get('/kartu-stok/data', [App\Http\Controllers\ERM\KartuStokController::class, 'data'])->name('erm.kartustok.data');
        Route::get('/kartu-stok/analytics', [App\Http\Controllers\ERM\KartuStokController::class, 'analytics'])->name('erm.kartustok.analytics');
    Route::get('/kartu-stok/export', [App\Http\Controllers\ERM\KartuStokController::class, 'export'])->name('erm.kartustok.export');
    Route::get('/kartu-stok/export-stok-terakhir', [App\Http\Controllers\ERM\KartuStokController::class, 'exportStokTerakhir'])->name('erm.kartustok.export_stok_terakhir');

        // Gudang Mapping Management
        Route::get('/gudang-mapping', [App\Http\Controllers\ERM\GudangMappingController::class, 'index'])->name('erm.gudang-mapping.index');
        Route::post('/gudang-mapping', [App\Http\Controllers\ERM\GudangMappingController::class, 'store'])->name('erm.gudang-mapping.store');
        Route::get('/gudang-mapping/{id}', [App\Http\Controllers\ERM\GudangMappingController::class, 'show'])->name('erm.gudang-mapping.show');
        Route::put('/gudang-mapping/{id}', [App\Http\Controllers\ERM\GudangMappingController::class, 'update'])->name('erm.gudang-mapping.update');
        Route::delete('/gudang-mapping/{id}', [App\Http\Controllers\ERM\GudangMappingController::class, 'destroy'])->name('erm.gudang-mapping.destroy');
        Route::get('/gudang-mapping-active', [App\Http\Controllers\ERM\GudangMappingController::class, 'getActiveMappings'])->name('erm.gudang-mapping.active');
        Route::get('/gudang-mapping-default/{transactionType}', [App\Http\Controllers\ERM\GudangMappingController::class, 'getDefaultGudang'])->name('erm.gudang-mapping.default');
    // Pasien Management
    // Route::get('/pasiens', [PasienController::class, 'index'])->name('erm.pasiens.index');
    Route::get('/pasiens/create', [PasienController::class, 'create'])->name('erm.pasiens.create');
    Route::post('/pasiens', [PasienController::class, 'store'])->name('erm.pasiens.store');
    Route::get('/pasiens/{id}/edit', [PasienController::class, 'edit'])->name('erm.pasiens.edit');
    Route::put('/pasiens/{id}', [PasienController::class, 'update'])->name('erm.pasiens.update');
    Route::post('/pasiens/{id}/update-status', [PasienController::class, 'updateStatus'])->name('erm.pasiens.update-status');
    Route::post('/pasiens/{id}/update-status-akses', [PasienController::class, 'updateStatusAkses'])->name('erm.pasiens.update-status-akses');
    Route::post('/pasiens/{id}/update-status-review', [PasienController::class, 'updateStatusReview'])->name('erm.pasiens.update-status-review');
    Route::post('/pasiens/{id}/update-status-combined', [PasienController::class, 'updateStatusCombined'])->name('erm.pasiens.update-status-combined');
    Route::delete('/pasiens/{id}', [PasienController::class, 'destroy'])->name('erm.pasiens.destroy');
    Route::get('/erm/pasien/{id}', [PasienController::class, 'show'])->name('erm.pasien.show');


    // Master Pemasok AJAX CRUD (managed from the Pemasok & Principal modal on Master Obat)
    Route::get('pemasok', [App\Http\Controllers\ERM\PemasokController::class, 'index']);
    Route::post('pemasok', [App\Http\Controllers\ERM\PemasokController::class, 'store'])->middleware('role:Admin|Farmasi');
    Route::put('pemasok/{id}', [App\Http\Controllers\ERM\PemasokController::class, 'update'])->middleware('role:Admin|Farmasi');
    Route::delete('pemasok/{id}', [App\Http\Controllers\ERM\PemasokController::class, 'destroy'])->middleware('role:Admin|Farmasi');
    Route::post('pemasok/{id}/merge', [App\Http\Controllers\ERM\PemasokController::class, 'merge'])->middleware('role:Admin|Farmasi');

    // Export to Excel
    Route::get('pemasok/export-excel', [App\Http\Controllers\ERM\PemasokController::class, 'exportExcel']);

    // Master Principal AJAX CRUD (mirror pemasok)
    Route::get('principal', [App\Http\Controllers\ERM\PrincipalController::class, 'index']);
    Route::post('principal', [App\Http\Controllers\ERM\PrincipalController::class, 'store'])->middleware('role:Admin|Farmasi');
    Route::put('principal/{id}', [App\Http\Controllers\ERM\PrincipalController::class, 'update'])->middleware('role:Admin|Farmasi');
    Route::delete('principal/{id}', [App\Http\Controllers\ERM\PrincipalController::class, 'destroy'])->middleware('role:Admin|Farmasi');
    Route::post('principal/{id}/merge', [App\Http\Controllers\ERM\PrincipalController::class, 'merge'])->middleware('role:Admin|Farmasi');

    // Export to Excel
    Route::get('principal/export-excel', [App\Http\Controllers\ERM\PrincipalController::class, 'exportExcel']);

   
    // Laporan Pembelian: purchases per principal / pemasok / obat in a period
    Route::middleware('role:Admin|Farmasi')->group(function () {
        Route::get('laporan-pembelian', [App\Http\Controllers\ERM\LaporanPembelianController::class, 'index'])->name('erm.laporan-pembelian.index');
        Route::get('laporan-pembelian/data', [App\Http\Controllers\ERM\LaporanPembelianController::class, 'data'])->name('erm.laporan-pembelian.data');
        Route::get('laporan-pembelian/detail', [App\Http\Controllers\ERM\LaporanPembelianController::class, 'detail'])->name('erm.laporan-pembelian.detail');
        Route::get('laporan-pembelian/export-detail', [App\Http\Controllers\ERM\LaporanPembelianController::class, 'exportDetail'])->name('erm.laporan-pembelian.export-detail');
        Route::get('laporan-pembelian/export', [App\Http\Controllers\ERM\LaporanPembelianController::class, 'export'])->name('erm.laporan-pembelian.export');
    });
    Route::get('permintaan/data', [App\Http\Controllers\ERM\PermintaanController::class, 'data'])->name('erm.permintaan.data')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/export-pdf', [App\Http\Controllers\ERM\PermintaanController::class, 'exportPdf'])->name('erm.permintaan.export-pdf')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/master-faktur', [App\Http\Controllers\ERM\PermintaanController::class, 'getMasterFaktur'])->name('erm.permintaan.masterfaktur')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/obat-options', [App\Http\Controllers\ERM\PermintaanController::class, 'getObatOptions'])->name('erm.permintaan.obat-options')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/forecast-preview', [App\Http\Controllers\ERM\PermintaanController::class, 'forecastPreview'])->name('erm.permintaan.forecast-preview')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/obat-info', [App\Http\Controllers\ERM\PermintaanController::class, 'obatInfo'])->name('erm.permintaan.obat-info')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/saran-forecast', [App\Http\Controllers\ERM\PermintaanController::class, 'saranForecast'])->name('erm.permintaan.saran-forecast')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/form-data', [App\Http\Controllers\ERM\PermintaanController::class, 'formData'])->name('erm.permintaan.form-data')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/nilai-pembelian', [App\Http\Controllers\ERM\PermintaanController::class, 'nilaiPembelian'])->name('erm.permintaan.nilai-pembelian')->middleware('role:Admin|Farmasi');
    Route::get('permintaan/{id}/print', [App\Http\Controllers\ERM\PermintaanController::class, 'printSuratPermintaan'])->name('erm.permintaan.print')->middleware('role:Admin|Farmasi');
        Route::get('permintaan/{id}/print-surat-pemesanan', [App\Http\Controllers\ERM\PermintaanController::class, 'printSuratPemesanan'])->name('erm.permintaan.print-surat-pemesanan')->middleware('role:Admin|Farmasi');
    Route::resource('permintaan', App\Http\Controllers\ERM\PermintaanController::class)->names('erm.permintaan')->middleware('role:Admin|Farmasi');
    Route::post('permintaan/{id}/approve', [App\Http\Controllers\ERM\PermintaanController::class, 'approve'])->name('erm.permintaan.approve')->middleware('role:Admin|Farmasi');
    Route::post('permintaan/{id}/reject', [App\Http\Controllers\ERM\PermintaanController::class, 'reject'])->name('erm.permintaan.reject')->middleware('role:Admin|Farmasi');
    Route::resource('masterfaktur', App\Http\Controllers\ERM\MasterFakturController::class)->names('erm.masterfaktur')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-data', [App\Http\Controllers\ERM\MasterFakturController::class, 'data'])->name('erm.masterfaktur.data')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-bandingkan', [App\Http\Controllers\ERM\MasterFakturController::class, 'bandingkan'])->name('erm.masterfaktur.bandingkan')->middleware('role:Admin|Farmasi');
    // Input penawaran vendor (many obat from one pemasok at once)
    Route::get('masterfaktur-penawaran/info', [App\Http\Controllers\ERM\MasterFakturController::class, 'penawaranInfo'])->name('erm.masterfaktur.penawaran.info')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-penawaran/match', [App\Http\Controllers\ERM\MasterFakturController::class, 'penawaranMatch'])->name('erm.masterfaktur.penawaran.match')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-penawaran/save', [App\Http\Controllers\ERM\MasterFakturController::class, 'penawaranSave'])->name('erm.masterfaktur.penawaran.save')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur/export-excel', [App\Http\Controllers\ERM\MasterFakturController::class, 'exportExcel'])->name('erm.masterfaktur.export-excel')->middleware('role:Admin|Farmasi');
    // Update harga cepat (massal / upload Excel) + riwayat harga
    Route::get('masterfaktur-update/items', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'items'])->name('erm.masterfaktur.update.items')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-update/template', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'template'])->name('erm.masterfaktur.update.template')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-update/upload', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'uploadPreview'])->name('erm.masterfaktur.update.upload')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-riwayat', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'riwayat'])->name('erm.masterfaktur.riwayat')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-riwayat/batch', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'batches'])->name('erm.masterfaktur.riwayat.batches')->middleware('role:Admin|Farmasi');
    Route::get('masterfaktur-riwayat/batch/{id}', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'batch'])->name('erm.masterfaktur.riwayat.batch')->middleware('role:Admin|Farmasi');
    Route::post('masterfaktur-riwayat/batch/{id}/batalkan', [App\Http\Controllers\ERM\MasterFakturUpdateController::class, 'batalkan'])->name('erm.masterfaktur.riwayat.batalkan')->middleware('role:Admin|Farmasi');

    // AJAX form for create/edit modal
    Route::get('masterfaktur/form/{id?}', [App\Http\Controllers\ERM\MasterFakturController::class, 'form'])->name('erm.masterfaktur.form')->middleware('role:Admin|Farmasi');

    // Obat Keluar
    Route::get('/obat-keluar', [ObatKeluarController::class, 'index'])->name('erm.obatkeluar.index');
    Route::get('/obat-keluar/data', [ObatKeluarController::class, 'data'])->name('erm.obatkeluar.data');
    Route::get('/obat-keluar/detail', [ObatKeluarController::class, 'detail'])->name('erm.obatkeluar.detail');

    //Visitation
    Route::get('/pasiens', [PasienController::class, 'index'])->name('erm.pasiens.index');
    Route::get('/pasiens/check-identity-number', [PasienController::class, 'checkIdentityNumber'])->name('erm.pasiens.check-identity-number');
    Route::get('/pasiens/check-duplicate-name-birthdate', [PasienController::class, 'checkDuplicateNameBirthdate'])->name('erm.pasiens.check-duplicate-name-birthdate');
    Route::get('/pasiens/marketplace/check-duplicate', [PasienController::class, 'checkMarketplaceDuplicate'])->name('erm.pasiens.marketplace.check-duplicate');
    Route::get('/pasiens/duplicates', [App\Http\Controllers\ERM\PasienMergeController::class, 'duplicates'])->name('erm.pasiens.duplicates');
    Route::post('/pasiens/merge', [App\Http\Controllers\ERM\PasienMergeController::class, 'merge'])->name('erm.pasiens.merge');
    Route::post('/visitations/produk', [VisitationController::class, 'storeProduk'])->name('erm.visitations.produk.store');
    Route::post('/visitations/lab', [VisitationController::class, 'storeLab'])->name('erm.visitations.lab.store');
    Route::post('/visitations/marketplace', [VisitationController::class, 'storeMarketplace'])->name('erm.visitations.marketplace.store');

    Route::get('/rawatjalans',[RawatJalanController::class, 'index'])->name('erm.rawatjalans.index');
    Route::get('/rawatjalans/assets/index.js', [RawatJalanController::class, 'assetsJs'])->name('erm.rawatjalans.assets.js');
    Route::get('/rawatjalans/modals/common', [RawatJalanController::class, 'commonModals'])->name('erm.rawatjalans.modals.common');
    Route::get('/rawatjalans/modals/screening-batuk', [RawatJalanController::class, 'screeningBatukModals'])->name('erm.rawatjalans.modals.screeningBatuk');
    Route::get('/rawatjalans/modals/screening-vaksin', [RawatJalanController::class, 'screeningVaksinModals'])->name('erm.rawatjalans.modals.screeningVaksin');
    Route::get('/rawatjalans/stats', [RawatJalanController::class, 'getStats'])->name('erm.rawatjalans.stats');
    Route::post('/rawatjalans/update-metode', [RawatJalanController::class, 'updateMetodeBayar'])->name('erm.rawatjalans.updateMetodeBayar');
    Route::post('/rawatjalans/update-referral', [RawatJalanController::class, 'updateReferral'])->name('erm.rawatjalans.updateReferral');
    Route::get('/rawatjalans/rujuks', [App\Http\Controllers\ERM\RawatJalanController::class, 'listRujuks'])->name('erm.rawatjalans.rujuks');
    Route::get('/rujuk/{id}/surat', [App\Http\Controllers\ERM\RawatJalanController::class, 'printRujukSurat'])->name('erm.rujuk.surat');
    Route::get('/rawatjalans/lab-permintaan', [App\Http\Controllers\ERM\RawatJalanController::class, 'listLabPermintaan'])->name('erm.rawatjalans.labpermintaan');
    Route::get('/rawatjalans/lab-permintaan/visitation/{visitationId}', [App\Http\Controllers\ERM\RawatJalanController::class, 'labPermintaanByVisitation'])->name('erm.rawatjalans.labpermintaan.visitation');
    Route::get('/rawatjalans/patients/{pasienId}/visit-history', [App\Http\Controllers\ERM\RawatJalanController::class, 'patientVisitHistory'])->name('erm.rawatjalans.patientVisitHistory');
    Route::post('/rawatjalans/create', [RawatJalanController::class, 'store'])->name('erm.rawatjalans.store');
    Route::get('/cek-antrian', [RawatJalanController::class, 'cekAntrian'])->name('erm.rawatjalans.cekAntrian');
    // AJAX: Get list of visitations by status for Rawat Jalan stats modal
    Route::get('/rawatjalans/list-by-status', [App\Http\Controllers\ERM\RawatJalanController::class, 'listByStatus']);
    // AJAX: Restore visitation status from dibatalkan (7) to tidak datang (0)
    Route::post('/rawatjalans/restore-status', [App\Http\Controllers\ERM\RawatJalanController::class, 'restoreStatus']);
    // AJAX: Permanently delete a visitation that is in 'dibatalkan' status (7)
    Route::post('/rawatjalans/force-destroy', [App\Http\Controllers\ERM\RawatJalanController::class, 'forceDestroy'])->name('erm.rawatjalans.forceDestroy');



    //Asesmen
    Route::get('asesmendokter/{visitation}/create', [AsesmenController::class, 'create'])->name('erm.asesmendokter.create');
    Route::post('asesmendokter/store', [AsesmenController::class, 'store'])->name('erm.asesmendokter.store');

    //asesmen perawat
    Route::get('asesmenperawat/{visitation}/create', [AsesmenPerawatController::class, 'create'])->name('erm.asesmenperawat.create');
    Route::post('asesmenperawat/store', [AsesmenPerawatController::class, 'store'])->name('erm.asesmenperawat.store');

    //screening batuk
    Route::post('screening/batuk/store', [RawatJalanController::class, 'storeScreeningBatuk'])->name('erm.screening.batuk.store');
    Route::get('screening/batuk/{visitation}', [RawatJalanController::class, 'getScreeningBatuk'])->name('erm.screening.batuk.get');
    Route::put('screening/batuk/update/{id}', [RawatJalanController::class, 'updateScreeningBatuk'])->name('erm.screening.batuk.update');

    //screening vaksin
    Route::post('screening/vaksin/store', [RawatJalanController::class, 'storeScreeningVaksin'])->name('erm.screening.vaksin.store');
    Route::get('screening/vaksin/{visitation}', [RawatJalanController::class, 'getScreeningVaksin'])->name('erm.screening.vaksin.get');
    Route::put('screening/vaksin/update/{id}', [RawatJalanController::class, 'updateScreeningVaksin'])->name('erm.screening.vaksin.update');

    //CPPT
    Route::get('cppt/{visitation_id}/create', [CPPTController::class, 'create'])->name('erm.cppt.create');
    Route::post('cppt/store', [CPPTController::class, 'store'])->name('erm.cppt.store');
    Route::post('cppt/{id}/mark-read', [CPPTController::class, 'markAsRead'])->name('erm.cppt.mark-read');
    Route::get('/cppt/history-json/{visitation}', [CPPTController::class, 'historyJson']);
    Route::post('cppt/{id}/update', [CPPTController::class, 'update']);
    Route::post('cppt/mark-all-read/{visitationId}', [CPPTController::class, 'markAllAsRead']);

    // E Resep Dokter
    Route::get('eresep/{visitation_id}/create', [EresepController::class, 'create'])->name('erm.eresep.create');
    Route::get('eresep/{visitation_id}/invoice-lock-status', [EresepController::class, 'invoiceLockStatus'])->name('erm.eresep.invoice-lock-status');
    // Dokter asks farmasi to transfer obat that are short in the resep gudang but available in another gudang
    Route::post('eresep/{visitation_id}/minta-transfer-stok', [EresepController::class, 'mintaTransferStok'])->name('erm.eresep.minta-transfer-stok');
    Route::post('/resep/non-racikan', [EresepController::class, 'storeNonRacikan'])->name('resep.nonracikan.store');
    Route::post('/resep/racikan', [EresepController::class, 'storeRacikan'])->name('resep.racikan.store');
    Route::delete('/resep/nonracikan/{id}', [EresepController::class, 'destroyNonRacikan'])->name('resep.nonracikan.destroy');
    Route::delete('/resep/racikan/{racikanKe}', [EresepController::class, 'destroyRacikan'])->name('resep.racikan.destroy');
    Route::put('resep/nonracikan/{id}', [EresepController::class, 'updateNonRacikan'])->name('resep.nonracikan.update');
    Route::put('/resep/racikan/{racikanKe}', [EresepController::class, 'updateRacikan'])->name('resep.racikan.update');

    // E Resep Farmasi
    Route::get('/eresepfarmasi', [EresepController::class, 'index'])->name('erm.eresepfarmasi.index');
    Route::get('eresepfarmasi/{visitation_id}/create', [EresepController::class, 'farmasicreate'])->name('erm.eresepfarmasi.create');
    Route::post('/resepfarmasi/non-racikan', [EresepController::class, 'farmasistoreNonRacikan'])->name('resepfarmasi.nonracikan.store');
    Route::post('/resepfarmasi/racikan', [EresepController::class, 'farmasistoreRacikan'])->name('resepfarmasi.racikan.store');
    Route::delete('/resepfarmasi/nonracikan/{id}', [EresepController::class, 'farmasidestroyNonRacikan'])->name('resepfarmasi.nonracikan.destroy');
    Route::delete('/resepfarmasi/racikan/{racikanKe}', [EresepController::class, 'farmasidestroyRacikan'])->name('resepfarmasi.racikan.destroy');
    Route::put('resepfarmasi/nonracikan/{id}', [EresepController::class, 'farmasiupdateNonRacikan'])->name('resepfarmasi.nonracikan.update');
    Route::put('/resepfarmasi/racikan/{racikanKe}', [EresepController::class, 'farmasiupdateRacikan'])->name('resepfarmasi.racikan.update');

    Route::get('/eresepfarmasi/{visitation_id}/json', [EresepController::class, 'getFarmasiResepJson'])->name('erm.eresepfarmasi.json');
    // Stok the visit's resep still lacks in the resep gudang (transfer / kosong / ED), shown before submit
    Route::get('/eresepfarmasi/{visitation_id}/cek-stok', [EresepController::class, 'cekStokResep'])->name('erm.eresepfarmasi.cek-stok');
    Route::post('/eresepfarmasi/{visitation_id}/copy-from-dokter', [EresepController::class, 'copyFromDokter'])->name('erm.eresepfarmasi.copyfromdokter');

    Route::post('/eresepfarmasi/{visitation_id}/selesai', [EresepController::class, 'markResepFarmasiSelesai'])->name('erm.eresepfarmasi.selesai');

    Route::get('/eresepfarmasi/{visitation_id}/print', [EresepController::class, 'printResep'])->name('erm.eresepfarmasi.print');

    Route::post('/eresepfarmasi/copy-from-history', [EresepController::class, 'copyFromHistoryFarmasi'])->name('erm.eresepfarmasi.copyfromhistory');
    Route::post('/eresep/copy-from-history', [EresepController::class, 'copyFromHistory'])->name('erm.eresep.copyfromhistory');
    
    // Notification Routes
    Route::get('/check-notifications', [NotificationController::class, 'checkNewNotifications'])->name('erm.check.notifications');
    Route::post('/notify-pasien-keluar', [NotificationController::class, 'notifyPasienKeluar'])->name('erm.notify.pasien.keluar');
    // Return old notifications (used by Farmasi "Old Notifications" modal)
    Route::get('/farmasi/notifications/old', [NotificationController::class, 'oldNotifications'])->name('erm.farmasi.notifications.old');
    // Return unread count (used by Farmasi "Old Notifications" button badge)
    Route::get('/farmasi/notifications/old-count', [NotificationController::class, 'oldNotificationsUnreadCount'])->name('erm.farmasi.notifications.old.count');
    // Mark single notification as read
    Route::post('/farmasi/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('erm.farmasi.notifications.markread');
    // Mark all notifications as read
    Route::post('/farmasi/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('erm.farmasi.notifications.markallread');
    
    // Paket Racikan Routes (picker in e-resep; master page is under /erm/master/paket-racikan)
    Route::get('/paket-racikan/list', [EresepController::class, 'getPaketRacikanList'])->name('erm.paket-racikan.list');
    Route::post('/paket-racikan/copy', [EresepController::class, 'copyFromPaketRacikan'])->name('erm.paket-racikan.copy');
    // Farmasi-specific copy endpoint: copy paket racikan into resep farmasi
    Route::post('/paket-racikan/copy-farmasi', [EresepController::class, 'copyFromPaketRacikanToFarmasi'])->name('erm.paket-racikan.copy.farmasi');
    Route::post('/paket-racikan/store', [EresepController::class, 'storePaketRacikan'])->name('erm.paket-racikan.store');
    Route::put('/paket-racikan/{id}', [EresepController::class, 'updatePaketRacikan'])->name('erm.paket-racikan.update');
    Route::delete('/paket-racikan/{id}', [EresepController::class, 'deletePaketRacikan'])->name('erm.paket-racikan.delete');
    
    Route::get('/eresepfarmasi/{visitation_id}/print-etiket', [EresepController::class, 'printEtiket'])->name('erm.eresepfarmasi.print-etiket');
    
    // Etiket Biru Routes
    Route::get('/eresepfarmasi/{visitation_id}/get-obat', [EresepController::class, 'getVisitationObat'])->name('erm.eresepfarmasi.get-visitation-obat');
    Route::post('/eresepfarmasi/etiket-biru/print', [EresepController::class, 'printEtiketBiru'])->name('erm.eresepfarmasi.etiket-biru.print');

    // Statistik Farmasi Routes
    Route::get('/statistic/summary', [StatisticController::class, 'summary'])->name('erm.statistic.summary');

    Route::post('/edukasi-obat/store', [EresepController::class, 'storeEdukasiObat'])->name('edukasi.obat.store');
    Route::get('/edukasi-obat/{visitationId}/data', [EresepController::class, 'getEdukasiObat'])->name('edukasi.obat.data');
    Route::get('/edukasi-obat/{visitationId}/print', [EresepController::class, 'printEdukasiObat'])->name('edukasi.obat.print');
    // Add these routes to your routes/web.php file
    Route::get('/resep/dokter/{visitationId}/get', [EresepController::class, 'getResepDokterByVisitation'])->name('resep.dokter.get');
    Route::get('/resep/farmasi/{pasienId}', [EresepController::class, 'getRiwayatFarmasi'])->name('resep.farmasi.get');
    // Riwayat Farmasi
    Route::get('/riwayat-resep/dokter/{pasienId}', [EresepController::class, 'getRiwayatDokter'])->name('resep.historydokter');
    Route::get('/riwayat-resep/farmasi/{pasienId}', [EresepController::class, 'getRiwayatFarmasi'])->name('resep.historyfarmasi');
    Route::post('/resep/catatan/store', [ResepCatatanController::class, 'store'])->name('resep.catatan.store');
    //Alergi
    Route::post('/pasiens/{visitation}/alergi', [AlergiController::class, 'store'])->name('erm.alergi.store');
    Route::get('/pasiens/{visitation}/alergi', [AlergiController::class, 'current'])->name('erm.alergi.current');
    Route::get('/alergi/zat-aktif/search', [AlergiController::class, 'searchZatAktif'])->name('erm.alergi.zataktif.search');

    //Radiologi
    Route::get('/eradiologi/{visitation_id}/create', [EradiologiController::class, 'create'])->name('erm.eradiologi.create');
    Route::post('/eradiologi/store', [EradiologiController::class, 'store'])->name('erm.eradiologi.store');
    Route::get('/eradiologi/tests/data', [EradiologiController::class, 'getRadiologiTestData'])->name('erm.eradiologi.tests.data');
    Route::get('/eradiologi/{visitation_id}/requests/data', [EradiologiController::class, 'getRadiologiPermintaanData'])->name('erm.eradiologi.requests.data');
    Route::delete('/eradiologi/permintaan/{id}', [EradiologiController::class, 'destroy'])->name('erm.eradiologi.destroy');
    Route::put('/eradiologi/permintaan/{id}/status', [EradiologiController::class, 'updateStatus'])->name('erm.eradiologi.update-status');
    Route::post('/eradiologi/permintaan/bulk-delete', [EradiologiController::class, 'bulkDelete'])->name('erm.eradiologi.bulk-delete');
    Route::post('/eradiologi/permintaan/bulk-update', [EradiologiController::class, 'bulkUpdate'])->name('erm.eradiologi.bulk-update');
    Route::post('/eradiologi/permintaan/sync', [EradiologiController::class, 'sync'])->name('erm.eradiologi.sync');
    Route::get('/eradiologi/patient/{pasien_id}/history', [EradiologiController::class, 'patientHistory'])->name('erm.eradiologi.patient.history');
    Route::get('/eradiologi/visitation/{visitation_id}/detail', [EradiologiController::class, 'visitationDetail'])->name('erm.eradiologi.visitation.detail');
    Route::get('/eradiologi/{visitation_id}/print', [EradiologiController::class, 'printPermintaan'])->name('erm.eradiologi.print');
    Route::get('/eradiologi/{visitation_id}/dokumen/data', [EradiologiController::class, 'getRadiologiDokumenData'])->name('erm.eradiologi.dokumen.data');
    Route::post('/eradiologi/hasil/upload', [EradiologiController::class, 'uploadRadiologiHasil'])->name('erm.eradiologi.hasil.upload');
    Route::get('/eradiologi/hasil/{id}', [EradiologiController::class, 'getRadiologiHasilDetails'])->name('erm.eradiologi.hasil.detail');
    Route::delete('/eradiologi/hasil/{id}', [EradiologiController::class, 'destroyRadiologiHasil'])->middleware('role:Admin')->name('erm.eradiologi.hasil.destroy');
    Route::put('/eradiologi/hasil/{id}/deskripsi', [EradiologiController::class, 'updateRadiologiHasilDescription'])->name('erm.eradiologi.hasil.update-deskripsi');
    
    //Lab
    Route::get('/elab/{visitation_id}/create', [ElabController::class, 'create'])->name('erm.elab.create');
    Route::post('/elab/store', [ElabController::class, 'store'])->name('erm.elab.store');  
    Route::get('/elab/{visitation_id}/requests/data', [ElabController::class, 'getLabPermintaanData'])->name('erm.elab.requests.data');
    Route::get('/elab/patient/{pasien_id}/history', [ElabController::class, 'getPatientLabHistory'])->name('erm.elab.patient.history');
    Route::get('/elab/visitation/{visitation_id}/detail', [ElabController::class, 'getVisitationLabDetail'])->name('erm.elab.visitation.detail');
    Route::delete('/elab/permintaan/{id}', [ElabController::class, 'destroy'])->name('erm.elab.destroy');
    Route::put('/elab/permintaan/{id}/status', [ElabController::class, 'updateStatus'])->name('erm.elab.update-status');
    Route::post('/elab/permintaan/bulk-update', [ElabController::class, 'bulkUpdate'])->name('erm.elab.bulk-update');
    Route::get('/elab/{visitation_id}/hasil-lis/data', [ElabController::class, 'getHasilLisData'])->name('erm.elab.hasil-lis.data');
    Route::get('/elab/hasil-lis/{visitation_id}', [ElabController::class, 'getHasilLisDetails'])->name('erm.elab.hasil-lis.detail');
    Route::get('/elab/hasil-lis/{visitation_id}/pdf', [ElabController::class, 'generateHasilLisPdf'])->name('erm.elab.hasil-lis.pdf');
    Route::get('/elab/lembar-monitoring/{pasien_id}/pdf', [ElabController::class, 'generateLembarMonitoringPdf'])->name('erm.elab.lembar-monitoring.pdf');
    Route::get('/elab/{visitation_id}/hasil-eksternal/data', [ElabController::class, 'getHasilEksternalData'])->name('erm.elab.hasil-eksternal.data');
    Route::get('/elab/hasil-eksternal/{id}', [ElabController::class, 'getHasilEksternalDetail'])->name('erm.elab.hasil-eksternal.detail');
    Route::post('/elab/hasil-eksternal/store', [ElabController::class, 'storeHasilEksternal'])->name('erm.elab.hasil-eksternal.store');
    Route::post('/elab/hasil-lis/store', [ElabController::class, 'storeHasilLis'])->name('erm.elab.hasil-lis.store');
    // Lab notifications (completed tests polling)
    Route::get('/elab/notifications/completed', [\App\Http\Controllers\API\LabNotificationController::class, 'completed'])->name('erm.elab.notifications.completed');

    //Tindakan & Inform Consent
    Route::get('/tindakan/{visitation_id}/create', [TindakanController::class, 'create'])->name('erm.tindakan.create');
    Route::get('/tindakan/data/{spesialisasi_id}', [TindakanController::class, 'getTindakanData'])->name('erm.tindakan.data');
    // Custom Tindakan creation (AJAX) route removed
    Route::get('/tindakan/inform-consent/{id}', [TindakanController::class, 'informConsent'])->name('erm.tindakan.inform-consent');
    Route::get('/tindakan/{id}/prices', [TindakanController::class, 'getPrices']);
    Route::get('/tindakan/{id}/multi-visit-status', [TindakanController::class, 'getMultiVisitStatus']);
    Route::get('/tindakan/{id}/exists-in-visitation', [TindakanController::class, 'existsInVisitation']);
    Route::post('/tindakan/inform-consent/save', [TindakanController::class, 'saveInformConsent'])->name('erm.tindakan.inform-consent.save');
    // Inform consent filled after the tindakan was added (no new riwayat / billing)
    Route::post('/tindakan/riwayat/{id}/inform-consent', [TindakanController::class, 'saveRiwayatInformConsent'])->name('erm.tindakan.riwayat.inform-consent');
    Route::post('/tindakan/riwayat/{id}/inform-consent/preview', [TindakanController::class, 'previewRiwayatInformConsent'])->name('erm.tindakan.riwayat.inform-consent.preview');
    Route::get('/tindakan/history/{visitation}', [TindakanController::class, 'getRiwayatTindakanHistory'])->name('tindakan.history');
    // Print detail riwayat tindakan (grouped by visitation for the same patient)
    Route::get('/tindakan/history/{visitation}/print-detail', [TindakanController::class, 'printHistoryDetail'])->name('erm.tindakan.history.print');

    Route::post('/tindakan/upload-foto/{id}', [TindakanController::class, 'uploadFoto'])->name('erm.tindakan.upload-foto');

    // Slimming
    Route::get('/slimming/{visitation_id}/create', [\App\Http\Controllers\ERM\SlimmingController::class, 'create'])->name('erm.slimming.create');
    Route::post('/slimming/store', [\App\Http\Controllers\ERM\SlimmingController::class, 'store'])->name('erm.slimming.store');
    Route::get('/slimming/{visitation_id}/data', [\App\Http\Controllers\ERM\SlimmingController::class, 'data'])->name('erm.slimming.data');
    Route::get('/slimming/cetak/{slimming}', [\App\Http\Controllers\ERM\SlimmingController::class, 'print'])->name('erm.slimming.print');
    Route::get('/slimming/{visitation_id}/rapor', [\App\Http\Controllers\ERM\SlimmingController::class, 'rapor'])->name('erm.slimming.rapor');
    Route::get('/slimming/{visitation_id}/riwayat-tindakan', [\App\Http\Controllers\ERM\SlimmingController::class, 'riwayatTindakan'])->name('erm.slimming.riwayat-tindakan');
    Route::delete('/slimming/data/{slimming}',[\App\Http\Controllers\ERM\SlimmingController::class, 'destroy'])->name('erm.slimming.destroy');
    Route::post('/slimming/pemakaian/{riwayat}', [\App\Http\Controllers\ERM\SlimmingController::class, 'updatePemakaian'])->name('erm.slimming.pemakaian');

    // Vaksin & MCU (pages not built yet)
    Route::get('/vaksin/{visitation_id}/create', [\App\Http\Controllers\ERM\VaksinController::class, 'create'])->name('erm.vaksin.create');
    Route::get('/mcu/{visitation_id}/create', [\App\Http\Controllers\ERM\McuController::class, 'create'])->name('erm.mcu.create');
    
    // SPK Routes (Old system - keep for backward compatibility)
    Route::get('/tindakan/spk/by-riwayat/{riwayat_id}', [TindakanController::class, 'getSpkDataByRiwayat'])->name('erm.tindakan.spk.byriwayat');
    Route::post('/tindakan/spk/save', [TindakanController::class, 'saveSpk'])->name('erm.tindakan.spk.save');
    Route::get('/spk/create', [TindakanController::class, 'spkCreate'])->name('erm.spk.create');
    Route::get('/spk/modal', [TindakanController::class, 'spkModal'])->name('erm.spk.modal');


    //Riwayat Kunjungan
    Route::get('/riwayat-kunjungan/{pasien}', [RiwayatKunjunganController::class, 'index'])->name('erm.riwayatkunjungan.index');

    Route::get('/resume-medis/{visitation}', [RiwayatKunjunganController::class, 'resumeMedis'])->name('resume.medis');
    Route::get('/riwayatkunjungan/{visitation}/get-data-diagnosis', [RiwayatKunjunganController::class, 'getDataDiagnosis']);
    Route::post('/riwayatkunjungan/store-surat-diagnosis', [RiwayatKunjunganController::class, 'storeSuratDiagnosis']);
    Route::get('/riwayatkunjungan/{visitation}/print-surat-diagnosis', [RiwayatKunjunganController::class, 'printSuratDiagnosis'])->name('riwayatkunjungan.print-surat-diagnosis');
        Route::get('/riwayatkunjungan/{pasien}/get-data-diagnosis-table', [RiwayatKunjunganController::class, 'getDataDiagnosisTable'])->name('riwayatkunjungan.get-data-diagnosis-table');
    Route::get('/riwayatkunjungan/{visitation}/print-surat-diagnosis-en', [RiwayatKunjunganController::class, 'printSuratDiagnosisEn'])->name('riwayatkunjungan.print-surat-diagnosis-en');


    //Antrian
    Route::get('/listantrian', [ListAntrianController::class, 'index']);
    Route::get('/api/patient-events', [ListAntrianController::class, 'getEvents']);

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
    Route::patch('/obat/{id}/toggle-wajib-stok', [ObatController::class, 'toggleWajibStok'])
        ->middleware('role:Admin|Farmasi')
        ->name('erm.obat.toggle-wajib-stok');
    Route::patch('/obat/{id}/stop-pengadaan', [ObatController::class, 'setStopPengadaan'])
        ->middleware('role:Admin|Farmasi')
        ->name('erm.obat.stop-pengadaan');
    Route::post('/obat', [ObatController::class, 'store'])->name('erm.obat.store');
    Route::get('/obat/{id}/edit', [ObatController::class, 'edit'])->name('erm.obat.edit');
    Route::get('/obat/{id}/forecast', [ObatController::class, 'forecast'])->name('erm.obat.forecast');
    Route::get('/obat/{id}/relations', [ObatController::class, 'relations'])->name('erm.obat.relations');
    // CSV import preview & import (AJAX)
    Route::post('/obat/import-csv-preview', [ObatController::class, 'importCsvPreview'])->name('erm.obat.import_csv_preview');
    Route::post('/obat/import-csv', [ObatController::class, 'importCsv'])->name('erm.obat.import_csv');
    Route::delete('/obat/{id}', [ObatController::class, 'destroy'])->name('erm.obat.destroy');

    // Surat Istirahat & Surat Mondok (Combined)
    Route::get('/surat/{pasien_id}', [SuratIstirahatController::class, 'index'])->name('erm.suratistirahat.index');
    Route::post('/surat', [SuratIstirahatController::class, 'store'])->name('erm.suratistirahat.store');
    Route::get('/surat-istirahat/{id}', [SuratIstirahatController::class, 'suratIstirahat'])->name('surat.istirahat');
    Route::delete('/surat-istirahat/{id}', [SuratIstirahatController::class, 'destroy'])->name('erm.suratistirahat.destroy');

    // Surat Mondok routes
    Route::get('/suratmondok-data/{pasien_id}', [SuratIstirahatController::class, 'getMondokData'])->name('erm.suratmondok.data');
    Route::post('/suratmondok', [SuratIstirahatController::class, 'storeMondok'])->name('erm.suratmondok.store');
    Route::get('/surat-mondok/{id}', [SuratIstirahatController::class, 'suratMondok'])->name('surat.mondok');
    Route::delete('/surat-mondok/{id}', [SuratIstirahatController::class, 'destroyMondok'])->name('erm.suratmondok.destroy');
    Route::get('/suratmondok/asesmen-data/{visitation_id}', [SuratIstirahatController::class, 'getAsesmenData'])->name('erm.suratmondok.asesmen-data');

    //Submit Billing Obat
    Route::post('/resepfarmasi/submit', [EResepController::class, 'submitResep'])->name('resepfarmasi.submit');

    Route::post('/rawatjalans/batalkan', [RawatJalanController::class, 'batalkan']);
    Route::post('/rawatjalans/edit-antrian', [RawatJalanController::class, 'editAntrian']);


    // Batalkan (delete) riwayat tindakan
    Route::delete('/tindakan/riwayat/{id}', [TindakanController::class, 'destroyRiwayatTindakan'])->name('erm.tindakan.riwayat.destroy');
    
    // SOP route
    Route::get('/tindakan/{id}/sop-list', [TindakanController::class, 'getSopList']);

    
    // Faktur Pembelian
    Route::get('/fakturpembelian', [\App\Http\Controllers\ERM\FakturBeliController::class, 'index'])->name('erm.fakturbeli.index')->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/select2', [\App\Http\Controllers\ERM\FakturBeliController::class, 'select2'])->name('erm.fakturbeli.select2');
    Route::get('/fakturpembelian/cari-by-no-permintaan', [\App\Http\Controllers\ERM\FakturBeliController::class, 'cariByNoPermintaan'])->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/form-data', [\App\Http\Controllers\ERM\FakturBeliController::class, 'formData'])->name('erm.fakturbeli.form-data')->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/create', [\App\Http\Controllers\ERM\FakturBeliController::class, 'create'])->name('erm.fakturbeli.create')->middleware('role:Admin|Farmasi');
    Route::post('/fakturpembelian', [\App\Http\Controllers\ERM\FakturBeliController::class, 'store'])->name('erm.fakturbeli.store')->middleware('role:Admin|Farmasi');
    Route::get('/fakturpembelian/{id}/edit', [\App\Http\Controllers\ERM\FakturBeliController::class, 'edit'])->name('erm.fakturbeli.edit')->middleware('role:Admin|Farmasi');
    Route::post('/fakturpembelian/{id}/update', [\App\Http\Controllers\ERM\FakturBeliController::class, 'update'])->name('erm.fakturbeli.update')->middleware('role:Admin|Farmasi');
    Route::delete('/fakturpembelian/{id}', [\App\Http\Controllers\ERM\FakturBeliController::class, 'destroy'])->name('erm.fakturbeli.destroy')->middleware('role:Admin|Farmasi');

    // Obat Hibah
    Route::get('/obat-hibah', [\App\Http\Controllers\ERM\ObatHibahController::class, 'index'])->name('erm.obat-hibah.index')->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::get('/obat-hibah/create', [\App\Http\Controllers\ERM\ObatHibahController::class, 'create'])->name('erm.obat-hibah.create')->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::post('/obat-hibah', [\App\Http\Controllers\ERM\ObatHibahController::class, 'store'])->name('erm.obat-hibah.store')->middleware('role:Admin|Farmasi|Beautician|Lab');
    Route::post('/obat-hibah/{id}/approve', [\App\Http\Controllers\ERM\ObatHibahController::class, 'approve'])->name('erm.obat-hibah.approve')->middleware('role:Admin|Farmasi');
    Route::post('/obat-hibah/{id}/reject', [\App\Http\Controllers\ERM\ObatHibahController::class, 'reject'])->name('erm.obat-hibah.reject')->middleware('role:Admin|Farmasi');
    
    Route::post('/fakturpembelian/{id}/approve', [\App\Http\Controllers\ERM\FakturBeliController::class, 'approveFaktur'])->middleware('role:Admin|Farmasi')->name('erm.fakturbeli.approveFaktur');
    Route::get('/fakturpembelian/{id}/approve-preview', [\App\Http\Controllers\ERM\FakturBeliController::class, 'approvePreview'])->middleware('role:Admin|Farmasi')->name('erm.fakturbeli.approve-preview');

    // Stok Opname Routes
    // Stok opname changes stok: stock-managing roles only (not every role of the surrounding group)
    Route::prefix('/stokopname')->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab'])->group(function () {
    Route::get('/', [\App\Http\Controllers\ERM\StokOpnameController::class, 'index'])->name('erm.stokopname.index');
    Route::post('/', [\App\Http\Controllers\ERM\StokOpnameController::class, 'store'])->name('erm.stokopname.store');
    Route::get('/{id}/create', [\App\Http\Controllers\ERM\StokOpnameController::class, 'create'])->name('erm.stokopname.create');
    Route::get('/{id}/download-excel', [\App\Http\Controllers\ERM\StokOpnameController::class, 'downloadExcel'])->name('erm.stokopname.downloadExcel');
    // Export stok opname results (items) to Excel
    Route::get('/{id}/export-results', [\App\Http\Controllers\ERM\StokOpnameController::class, 'exportResultsExcel'])->name('erm.stokopname.exportResults');
    // Export temuan (record-only temuan entries) to Excel
    Route::get('/{id}/export-temuan', [\App\Http\Controllers\ERM\StokOpnameController::class, 'exportTemuanExcel'])->name('erm.stokopname.exportTemuan');
    // AJAX: temuan list JSON for DataTable modal
    Route::get('/{id}/temuan-data', [\App\Http\Controllers\ERM\StokOpnameController::class, 'temuanData'])->name('erm.stokopname.temuanData');
    Route::post('/{id}/upload-excel/preview', [\App\Http\Controllers\ERM\StokOpnameController::class, 'previewExcel'])->name('erm.stokopname.previewExcel');
    Route::post('/{id}/upload-excel/simpan', [\App\Http\Controllers\ERM\StokOpnameController::class, 'simpanExcel'])->name('erm.stokopname.simpanExcel');
    // Stok Opname Items DataTable AJAX
    Route::get('/{id}/items-data', [\App\Http\Controllers\ERM\StokOpnameController::class, 'itemsData'])->name('erm.stokopname.itemsData');
    // Update catatan/notes for stok opname item
    Route::post('/item/{itemId}/update-notes', [\App\Http\Controllers\ERM\StokOpnameController::class, 'updateItemNotes'])->name('erm.stokopname.item.updateNotes');
    // Update status for stok opname (AJAX)
    Route::post('/{id}/update-status', [\App\Http\Controllers\ERM\StokOpnameController::class, 'updateStatus'])->name('erm.stokopname.updateStatus');
    // AJAX sync totals
    Route::get('/{id}/sync-totals', [\App\Http\Controllers\ERM\StokOpnameController::class, 'getStokTotals'])->name('erm.stokopname.syncTotals');
    
    // New multi-gudang stock opname routes
    Route::post('/{id}/generate-items', [\App\Http\Controllers\ERM\StokOpnameController::class, 'generateStokOpnameItems'])->name('erm.stokopname.generateItems');
    Route::post('/{id}/add-item', [\App\Http\Controllers\ERM\StokOpnameController::class, 'addItem'])->name('erm.stokopname.addItem');
    Route::get('/{id}/available-obats', [\App\Http\Controllers\ERM\StokOpnameController::class, 'getAvailableObats'])->name('erm.stokopname.availableObats');
    Route::get('/{id}/isi-nol-stok-sistem-nol', [\App\Http\Controllers\ERM\StokOpnameController::class, 'isiNolStokSistemNolPreview'])->name('erm.stokopname.isiNolStokSistemNolPreview');
    Route::post('/{id}/isi-nol-stok-sistem-nol',[\App\Http\Controllers\ERM\StokOpnameController::class, 'isiNolStokSistemNol'])->name('erm.stokopname.isiNolStokSistemNol');
    Route::get('/{id}/submit-check', [\App\Http\Controllers\ERM\StokOpnameController::class, 'submitCheck'])->name('erm.stokopname.submitCheck');
    Route::post('/{id}/update-stock-from-opname',[\App\Http\Controllers\ERM\StokOpnameController::class, 'updateStokFromOpname'])->name('erm.stokopname.updateStockFromOpname');
    Route::post('/generate-lembur-so', [\App\Http\Controllers\ERM\StokOpnameController::class, 'generateLemburSo'])->name('erm.stokopname.generateLemburSo');
    });

    Route::post('/rujuk', [App\Http\Controllers\ERM\VisitationController::class, 'storeRujuk'])->name('erm.rujuk.store');

});

// Merchandise: viewing follows the pages that have a Merchandise button (ERM + Billing)
Route::prefix('erm')->middleware('role:' . implode('|', \App\Services\ERM\MerchandiseStockService::VIEW_ROLES))->group(function () {
    Route::get('/merchandises/catalog', [\App\Http\Controllers\ERM\PasienMerchandiseController::class, 'catalog'])->name('erm.merchandises.catalog');
    Route::get('/merchandises/{id}/stock-history', [\App\Http\Controllers\ERM\PasienMerchandiseController::class, 'stockHistory'])->name('erm.merchandises.stock-history');
    Route::get('/pasien/{pasien}/merchandises', [RawatJalanController::class, 'getPasienMerchandises'])->name('erm.pasien.merchandises');
    Route::get('/pasiens/{id}/merchandises', [\App\Http\Controllers\ERM\PasienMerchandiseController::class, 'index'])->name('erm.pasiens.merchandises.index');
});

// Merchandise: giving to a patient and other stock out
Route::prefix('erm')->middleware('role:' . implode('|', \App\Services\ERM\MerchandiseStockService::GIVE_ROLES))->group(function () {
    Route::post('/pasiens/{id}/merchandises', [\App\Http\Controllers\ERM\PasienMerchandiseController::class, 'store'])->name('erm.pasiens.merchandises.store');
    Route::put('/pasiens/{id}/merchandises/{pmId}', [\App\Http\Controllers\ERM\PasienMerchandiseController::class, 'update'])->name('erm.pasiens.merchandises.update');
    Route::delete('/pasiens/{id}/merchandises/{pmId}', [\App\Http\Controllers\ERM\PasienMerchandiseController::class, 'destroy'])->name('erm.pasiens.merchandises.destroy');
    Route::post('/rawatjalans/merchandise-stock-out', [RawatJalanController::class, 'merchandiseStockOut'])->name('erm.rawatjalans.merchandise.stock-out');
});

// Aturan pakai suggestions (from resep history) used by resep dokter/farmasi forms.
Route::prefix('erm')->middleware('role:Dokter|Admin|Farmasi')->group(function () {
    Route::get('/aturan-pakai/list/suggest', [AturanPakaiController::class, 'suggest'])->name('erm.aturan-pakai.list.suggest');
});

// SPK Tindakan: jam mulai/selesai + petugas per tindakan (jasa medis)
Route::prefix('erm/spk-tindakan')->middleware(['auth', 'role:Dokter|Perawat|Beautician|Admin|Manager'])->group(function () {
    Route::get('/', [App\Http\Controllers\ERM\SpkController::class, 'index'])->name('erm.spk-tindakan.index');
    Route::get('/data', [App\Http\Controllers\ERM\SpkController::class, 'data'])->name('erm.spk-tindakan.data');
    // Per visit (one invoice): every paket tindakan of the visit in one form
    Route::get('/{visitation}', [App\Http\Controllers\ERM\SpkController::class, 'show'])->name('erm.spk-tindakan.show');
    Route::post('/{visitation}', [App\Http\Controllers\ERM\SpkController::class, 'save'])->name('erm.spk-tindakan.save');
});

// Jasa medis: tarif per tindakan (Admin / Finance) and the rekap per petugas (also HRD)
Route::prefix('erm/jasa-medis')->middleware('auth')->group(function () {
    Route::middleware('role:Admin|Finance|Hrd')->group(function () {
        Route::get('/rekap', [App\Http\Controllers\ERM\JasaMedisController::class, 'rekap'])->name('erm.jasa-medis.rekap');
        Route::get('/rekap/data', [App\Http\Controllers\ERM\JasaMedisController::class, 'rekapData'])->name('erm.jasa-medis.rekap.data');
        Route::get('/rekap/export', [App\Http\Controllers\ERM\JasaMedisController::class, 'rekapExport'])->name('erm.jasa-medis.rekap.export');
    });
    Route::middleware('role:Admin|Finance')->group(function () {
        Route::get('/', [App\Http\Controllers\ERM\JasaMedisController::class, 'index'])->name('erm.jasa-medis.index');
        Route::get('/data', [App\Http\Controllers\ERM\JasaMedisController::class, 'data'])->name('erm.jasa-medis.data');
        Route::get('/export', [App\Http\Controllers\ERM\JasaMedisController::class, 'export'])->name('erm.jasa-medis.export');
        Route::post('/import', [App\Http\Controllers\ERM\JasaMedisController::class, 'import'])->name('erm.jasa-medis.import');
        Route::post('/{kodeTindakan}', [App\Http\Controllers\ERM\JasaMedisController::class, 'save'])->name('erm.jasa-medis.save');
        Route::get('/{kodeTindakan}/riwayat', [App\Http\Controllers\ERM\JasaMedisController::class, 'riwayat'])->name('erm.jasa-medis.riwayat');
    });
});

// Master radiologi: pemeriksaan + kategori (same roles as Master Lab)
Route::prefix('erm/master-radiologi')->middleware(['auth', 'role:Lab|Admin'])->group(function () {
    Route::get('/', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'index'])->name('erm.radiologi-master.index');
    Route::get('/data', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'data'])->name('erm.radiologi-master.data');
    Route::post('/test', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'storeTest'])->name('erm.radiologi-master.test.store');
    Route::put('/test/{test}', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'updateTest'])->name('erm.radiologi-master.test.update');
    Route::delete('/test/{test}', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'destroyTest'])->name('erm.radiologi-master.test.destroy');
    Route::post('/kategori', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'storeKategori'])->name('erm.radiologi-master.kategori.store');
    Route::put('/kategori/{kategori}', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'updateKategori'])->name('erm.radiologi-master.kategori.update');
    Route::delete('/kategori/{kategori}', [App\Http\Controllers\ERM\RadiologiMasterController::class, 'destroyKategori'])->name('erm.radiologi-master.kategori.destroy');
});

Route::prefix('workdoc')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')->group(function () {
    Route::get('/', [WorkdocDashboardController::class, 'index'])->name('workdoc.dashboard');
    Route::get('/documents', [App\Http\Controllers\Workdoc\DocumentController::class, 'index'])->name('workdoc.documents.index');
    
    // AJAX route for folder contents
    Route::get('/documents/folder/{folder_id}/contents', [App\Http\Controllers\Workdoc\DocumentController::class, 'getFolderContents'])->name('documents.folder.contents');
    
    // File operations
    Route::post('/documents', [App\Http\Controllers\Workdoc\DocumentController::class, 'store'])->name('workdoc.documents.store');
    Route::get('/documents/{document}/download', [App\Http\Controllers\Workdoc\DocumentController::class, 'download'])->name('workdoc.documents.download');
    Route::delete('/documents/{document}', [App\Http\Controllers\Workdoc\DocumentController::class, 'destroy'])->name('workdoc.documents.destroy');
    
    // Folder operations
    Route::post('/folders', [App\Http\Controllers\Workdoc\FolderController::class, 'store'])->name('workdoc.folders.store');
    Route::get('/folders/{folder}/download', [App\Http\Controllers\Workdoc\DocumentController::class, 'downloadFolder'])->name('workdoc.folders.download');
    Route::put('/folders/{folder}', [App\Http\Controllers\Workdoc\FolderController::class, 'update'])->name('folders.update');
    Route::delete('/folders/{folder}', [App\Http\Controllers\Workdoc\FolderController::class, 'destroy'])->name('workdoc.folders.destroy');
    Route::put('/folders/{folder}', [App\Http\Controllers\Workdoc\FolderController::class, 'rename'])->name('workdoc.folders.rename');
    Route::put('/documents/{document}', [App\Http\Controllers\Workdoc\DocumentController::class, 'rename'])->name('documents.rename');
    // Optionally, add a preview route if you want to serve files securely
    // Route::get('/documents/{document}/preview', [App\Http\Controllers\Workdoc\DocumentController::class, 'preview'])->name('documents.preview');
    // Notulensi Rapat routes
    Route::get('/notulensi-rapat', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'index'])->name('workdoc.notulensi-rapat.index');
    Route::get('/notulensi-rapat/create', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'create'])->name('workdoc.notulensi-rapat.create');
    Route::post('/notulensi-rapat', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'store'])->name('workdoc.notulensi-rapat.store');
    Route::get('/notulensi-rapat/{id}', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'show'])->name('workdoc.notulensi-rapat.show');
    // To-Do routes for Notulensi Rapat
    Route::get('/notulensi-rapat/{id}/todos', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'todos'])->name('workdoc.notulensi-rapat.todos');
    Route::post('/notulensi-rapat/{id}/todos', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'storeTodo'])->name('workdoc.notulensi-rapat.todos.store');
    Route::delete('/notulensi-rapat/{notulensiId}/todos/{todoId}', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'deleteTodo'])->name('workdoc.notulensi-rapat.todos.delete');
    Route::post('/notulensi-rapat/{notulensiId}/todos/{todoId}/approve', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'approveTodo'])->name('workdoc.notulensi-rapat.todos.approve');
    // Update notulensi (AJAX)
    Route::put('/notulensi-rapat/{id}', [App\Http\Controllers\Workdoc\NotulensiRapatController::class, 'update'])->name('workdoc.notulensi-rapat.update');

    // Kemitraan (Workdoc) - CRUD via modal + DataTable
    Route::get('/kemitraan', [App\Http\Controllers\Workdoc\KemitraanController::class, 'index'])->name('workdoc.kemitraan.index');
    Route::get('/kemitraan/data', [App\Http\Controllers\Workdoc\KemitraanController::class, 'data'])->name('workdoc.kemitraan.data');
    Route::post('/kemitraan', [App\Http\Controllers\Workdoc\KemitraanController::class, 'store'])->name('workdoc.kemitraan.store');
    Route::get('/kemitraan/{id}', [App\Http\Controllers\Workdoc\KemitraanController::class, 'show'])->name('workdoc.kemitraan.show');
    Route::put('/kemitraan/{id}', [App\Http\Controllers\Workdoc\KemitraanController::class, 'update'])->name('workdoc.kemitraan.update');
    Route::delete('/kemitraan/{id}', [App\Http\Controllers\Workdoc\KemitraanController::class, 'destroy'])->name('workdoc.kemitraan.destroy');

    // Workdoc Memorandum routes
    Route::get('/memorandums', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'index'])->name('workdoc.memorandum.index');
    Route::get('/memorandums/create', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'create'])->name('workdoc.memorandum.create');
    Route::get('/memorandums/data', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'data'])->name('workdoc.memorandum.data');
    Route::get('/memorandums/generate-number', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'generateNumber'])->name('workdoc.memorandum.generate_number');
    Route::post('/memorandums', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'store'])->name('workdoc.memorandum.store');
    Route::get('/memorandums/{memorandum}', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'show'])->name('workdoc.memorandum.show');
    Route::get('/memorandums/{memorandum}/edit', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'edit'])->name('workdoc.memorandum.edit');
    Route::get('/memorandums/{memorandum}/print-pdf', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'printPdf'])->name('workdoc.memorandum.print_pdf');
    Route::put('/memorandums/{memorandum}', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'update'])->name('workdoc.memorandum.update');
    Route::delete('/memorandums/{memorandum}', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'destroy'])->name('workdoc.memorandum.destroy');
    // Dokumen pendukung
    Route::post('/memorandums/{memorandum}/dokumen', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'uploadDokumen'])->name('workdoc.memorandum.dokumen.upload');
    Route::get('/memorandums/{memorandum}/dokumen', [\App\Http\Controllers\Workdoc\MemorandumController::class, 'viewDokumen'])->name('workdoc.memorandum.dokumen.view');
    // Disposisi endpoints
    Route::get('/disposisi/divisions', [\App\Http\Controllers\Workdoc\DisposisiController::class, 'divisions'])->name('workdoc.disposisi.divisions');
    Route::post('/disposisi', [\App\Http\Controllers\Workdoc\DisposisiController::class, 'store'])->name('workdoc.disposisi.store');
    Route::put('/disposisi/{disposisi}', [\App\Http\Controllers\Workdoc\DisposisiController::class, 'update'])->name('workdoc.disposisi.update');
    Route::get('/disposisi/memorandums/{memorandum}/latest', [\App\Http\Controllers\Workdoc\DisposisiController::class, 'latestForMemorandum'])->name('workdoc.disposisi.latest');
    Route::get('/disposisi/{disposisi}/print-pdf', [\App\Http\Controllers\Workdoc\DisposisiController::class, 'printPdf'])->name('workdoc.disposisi.print_pdf');
});


Route::prefix('workdoc/akreditasi')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')->group(function () {
    // Single page: BAB/Standar list + EPs & documents of the selected Standar
    Route::get('/', [AkreditasiController::class, 'index'])->name('akreditasi.index');
    Route::get('/standar/{standar}', [AkreditasiController::class, 'showStandar'])->name('akreditasi.standar.detail');

    // Old standalone pages now open the single page
    Route::get('/bab', fn () => redirect()->route('akreditasi.index'));
    Route::get('/bab/{bab}/standars', fn () => redirect()->route('akreditasi.index'));
    Route::get('/standar/{standar}/eps', fn (\App\Models\Akreditasi\Standar $standar) => redirect()->route('akreditasi.standar.detail', $standar));
    Route::get('/ep/{ep}', fn (\App\Models\Akreditasi\Ep $ep) => redirect()->route('akreditasi.standar.detail', $ep->standar_id));

    // BAB
    Route::post('/bab', [AkreditasiController::class, 'storeBab'])->name('akreditasi.bab.store');
    Route::put('/bab/{bab}', [AkreditasiController::class, 'updateBab'])->name('akreditasi.bab.update');
    Route::delete('/bab/{bab}', [AkreditasiController::class, 'destroyBab'])->name('akreditasi.bab.destroy');

    // Standar
    Route::post('/bab/{bab}/standar', [AkreditasiController::class, 'storeStandar'])->name('akreditasi.standar.store');
    Route::put('/standar/{standar}', [AkreditasiController::class, 'updateStandar'])->name('akreditasi.standar.update');
    Route::delete('/standar/{standar}', [AkreditasiController::class, 'destroyStandar'])->name('akreditasi.standar.destroy');

    // EP
    Route::post('/standar/{standar}/ep', [AkreditasiController::class, 'storeEp'])->name('akreditasi.ep.store');
    Route::put('/ep/{ep}', [AkreditasiController::class, 'updateEp'])->name('akreditasi.ep.update');
    Route::delete('/ep/{ep}', [AkreditasiController::class, 'destroyEp'])->name('akreditasi.ep.destroy');

    // Documents
    Route::post('/ep/{ep}/document', [AkreditasiController::class, 'uploadDocument'])->name('akreditasi.ep.document.upload');
    Route::delete('/document/{document}', [AkreditasiController::class, 'destroyDocument'])->name('akreditasi.document.destroy');
});

// Layar Pelanggan: tablet facing the patient at the kasir desk. Login-free, the token is the key (CSRF-exempt in bootstrap/app.php).
Route::prefix('layar-pelanggan/{token}')->where(['token' => '[A-Za-z0-9]{20,64}'])->group(function () {
    Route::get('/', [\App\Http\Controllers\LayarPelangganDisplayController::class, 'show'])->name('layar-pelanggan.display');
    Route::get('/state', [\App\Http\Controllers\LayarPelangganDisplayController::class, 'state'])->middleware('throttle:layar-pelanggan-state')->name('layar-pelanggan.state');
    Route::post('/survey', [\App\Http\Controllers\LayarPelangganDisplayController::class, 'survey'])->middleware('throttle:layar-pelanggan-survey')->name('layar-pelanggan.survey');
});

Route::prefix('finance')->group(function () {
    // billing page panel: push the bill / survey to the patient's screen
    Route::middleware('role:Admin|Kasir|Finance')->group(function () {
        Route::get('/layar-pelanggan/kasir-list', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'kasirList'])->name('finance.layar-pelanggan.kasir-list');
        Route::post('/layar-pelanggan/{layar}/push', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'push'])->whereNumber('layar')->name('finance.layar-pelanggan.push');
    });
    // admin: manage the tablets
    Route::middleware('role:Admin')->group(function () {
        Route::get('/layar-pelanggan', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'index'])->name('finance.layar-pelanggan.index');
        Route::post('/layar-pelanggan', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'store'])->name('finance.layar-pelanggan.store');
        Route::put('/layar-pelanggan/{layar}', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'update'])->whereNumber('layar')->name('finance.layar-pelanggan.update');
        Route::post('/layar-pelanggan/{layar}/regenerate', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'regenerateToken'])->whereNumber('layar')->name('finance.layar-pelanggan.regenerate');
        Route::delete('/layar-pelanggan/{layar}', [\App\Http\Controllers\Finance\LayarPelangganController::class, 'destroy'])->whereNumber('layar')->name('finance.layar-pelanggan.destroy');
    });
    // survey report
    Route::middleware('role:Admin|Finance|Kasir|Manager|Head Manager|Ceo|Marketing')->group(function () {
        Route::get('/kepuasan-pasien', [\App\Http\Controllers\Finance\KepuasanPasienController::class, 'index'])->name('finance.kepuasan-pasien.index');
        Route::get('/kepuasan-pasien/summary', [\App\Http\Controllers\Finance\KepuasanPasienController::class, 'summary'])->name('finance.kepuasan-pasien.summary');
        Route::get('/kepuasan-pasien/data', [\App\Http\Controllers\Finance\KepuasanPasienController::class, 'data'])->name('finance.kepuasan-pasien.data');
    });
});

Route::prefix('finance')->middleware('role:Kasir|Admin|Farmasi|Finance|Employee|Manager|Head Manager|Hrd|Marketing')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('finance.billing.index');
    Route::middleware('role:Kasir|Admin|Farmasi|Finance|Employee|Manager|Head Manager|Hrd')->group(function () {
        // Riwayat Transaksi is a modal on the Billing page now; keep the old URL working
        Route::get('/transactions', fn () => redirect()->route('finance.billing.index', ['riwayat_transaksi' => 1]))->name('finance.transactions.index');
        Route::get('/transactions/data', [FinanceTransactionController::class, 'data'])->name('finance.transactions.data');
        Route::get('/transactions/stats', [FinanceTransactionController::class, 'stats'])->name('finance.transactions.stats');
        Route::get('/transactions/download', [FinanceTransactionController::class, 'downloadExcel'])->name('finance.transactions.download');
        Route::get('/transactions/backfill-change/preview', [FinanceTransactionController::class, 'previewBackfillChangeTransactions'])->name('finance.transactions.backfill.preview');
        Route::post('/transactions/backfill-change/process', [FinanceTransactionController::class, 'processBackfillChangeTransactions'])->name('finance.transactions.backfill.process');
        Route::middleware('role:Admin|Finance|Kasir')->group(function () {
            Route::get('/laporan-keuangan', [FinanceReportController::class, 'index'])->name('finance.laporan-keuangan.index');
            Route::post('/laporan-keuangan/cutoffs', [FinanceReportController::class, 'updateCutoffs'])->middleware('role:Admin|Finance')->name('finance.laporan-keuangan.cutoffs.update');
            Route::get('/laporan-keuangan/daily-data', [FinanceReportController::class, 'dailyData'])->name('finance.laporan-keuangan.daily-data');
            Route::get('/laporan-keuangan/monthly-data', [FinanceReportController::class, 'monthlyData'])->name('finance.laporan-keuangan.monthly-data');
            Route::get('/laporan-keuangan/detail-data', [FinanceReportController::class, 'detailData'])->name('finance.laporan-keuangan.detail-data');
        });
        Route::middleware('role:Admin|Finance')->group(function () {
            Route::get('/akun', [FinanceAkunController::class, 'index'])->name('finance.akun.index');
            Route::get('/akun/data', [FinanceAkunController::class, 'data'])->name('finance.akun.data');
            Route::post('/akun', [FinanceAkunController::class, 'store'])->name('finance.akun.store');
            Route::get('/akun/{akun}', [FinanceAkunController::class, 'show'])->name('finance.akun.show');
            Route::put('/akun/{akun}', [FinanceAkunController::class, 'update'])->name('finance.akun.update');
            Route::delete('/akun/{akun}', [FinanceAkunController::class, 'destroy'])->name('finance.akun.destroy');
            Route::get('/metode-bayar', [\App\Http\Controllers\Finance\MetodeBayarController::class, 'index'])->name('finance.metode-bayar.index');
            Route::get('/metode-bayar/data', [\App\Http\Controllers\Finance\MetodeBayarController::class, 'data'])->name('finance.metode-bayar.data');
            Route::post('/metode-bayar', [\App\Http\Controllers\Finance\MetodeBayarController::class, 'store'])->name('finance.metode-bayar.store');
            Route::get('/metode-bayar/{metodeBayar}', [\App\Http\Controllers\Finance\MetodeBayarController::class, 'show'])->name('finance.metode-bayar.show');
            Route::put('/metode-bayar/{metodeBayar}', [\App\Http\Controllers\Finance\MetodeBayarController::class, 'update'])->name('finance.metode-bayar.update');
            Route::delete('/metode-bayar/{metodeBayar}', [\App\Http\Controllers\Finance\MetodeBayarController::class, 'destroy'])->name('finance.metode-bayar.destroy');
            Route::get('/jurnal', [FinanceJurnalController::class, 'index'])->name('finance.jurnal.index');
            Route::get('/jurnal/data', [FinanceJurnalController::class, 'data'])->name('finance.jurnal.data');
            Route::post('/jurnal', [FinanceJurnalController::class, 'store'])->name('finance.jurnal.store');
            Route::get('/jurnal/{jurnal}', [FinanceJurnalController::class, 'show'])->name('finance.jurnal.show');
            Route::put('/jurnal/{jurnal}', [FinanceJurnalController::class, 'update'])->name('finance.jurnal.update');
            Route::delete('/jurnal/{jurnal}', [FinanceJurnalController::class, 'destroy'])->name('finance.jurnal.destroy');
            // Old Target Revenue page: targets are now set from Laporan Omset ("Atur Target")
            Route::get('/revenue-targets', [\App\Http\Controllers\Finance\FinanceRevenueTargetController::class, 'legacy'])->name('finance.revenue-targets.index');
        });
        });
        Route::get('/billing/create/{visitation_id}', [BillingController::class, 'create'])->name('finance.billing.create');
        Route::post('/billing/save', [BillingController::class, 'saveBilling'])->name('finance.billing.save');
        Route::post('/billing/create-invoice', [BillingController::class, 'createInvoice'])->name('finance.billing.createInvoice');
    Route::post('/billing/receive-payment', [BillingController::class, 'receivePayment'])->middleware('role:Admin|Kasir|Finance')->name('finance.billing.receivePayment');


        Route::post('/billing', [BillingController::class, 'store'])->name('finance.billing.store');
        Route::get('/billing/{id}/edit', [BillingController::class, 'edit'])->name('finance.billing.edit');
        Route::put('/billing/{id}', [BillingController::class, 'update'])->name('finance.billing.update');
        Route::delete('/billing/{id}', [BillingController::class, 'destroy'])->name('finance.billing.destroy');
    Route::post('/billing/{id}/restore', [BillingController::class, 'restore'])->name('finance.billing.restore');
    Route::delete('/billing/{id}/force', [BillingController::class, 'forceDelete'])->name('finance.billing.forceDelete');
    // Visitation-level bulk actions from index
    Route::post('/billing/visitation/{visitation_id}/trash', [BillingController::class, 'trashByVisitation'])->name('finance.billing.trashByVisitation');
    // Admin: void a processed payment but keep the billing / add forgotten items to a paid invoice
    Route::post('/billing/visitation/{visitation_id}/batal-bayar', [BillingController::class, 'batalBayarByVisitation'])->name('finance.billing.batalBayar');
    Route::get('/billing/visitation/{visitation_id}/tambah-item', [BillingController::class, 'tambahItemInfo'])->name('finance.billing.tambahItemInfo');
    Route::post('/billing/visitation/{visitation_id}/tambah-item', [BillingController::class, 'tambahItemSetelahLunas'])->name('finance.billing.tambahItem');
    Route::post('/billing/visitation/{visitation_id}/restore', [BillingController::class, 'restoreByVisitation'])->name('finance.billing.restoreByVisitation');
    Route::delete('/billing/visitation/{visitation_id}/force', [BillingController::class, 'forceDeleteByVisitation'])->name('finance.billing.forceDeleteByVisitation');
        Route::get('/billing/data', [BillingController::class, 'getVisitationsData'])->name('finance.billing.data');
        Route::get('/billing/tab-counts', [BillingController::class, 'getBillingTabCounts'])->name('finance.billing.tab-counts');
    // Billing -> Send notification to Farmasi
    Route::post('/send-notif-farmasi', [BillingController::class, 'sendNotifToFarmasi'])->middleware('auth');
    Route::get('/get-notif', [BillingController::class, 'getNotif'])->middleware('auth');
        // (routes duplicated above; keep single source of truth)
        Route::get('/billing/filters', [BillingController::class, 'filters'])->name('finance.billing.filters');
        // Lazy-loaded modal markup for billing index page
        Route::get('/billing/index-modals', function () {
            return view('finance.billing.partials.index-modals');
        })->name('finance.billing.index-modals');
        Route::get('/billing/gudang-data', [BillingController::class, 'getGudangData'])->name('finance.billing.gudang-data');
        // Lazy-loaded modal markup (loaded on-demand by billing create page)
        Route::get('/billing/stock-info-modal', [BillingController::class, 'stockInfoModal'])->name('finance.billing.stock-info-modal');
        // Stock modal (tindakan): load obat rows from riwayat tindakan pivot
        Route::get('/billing/riwayat-tindakan-obats', [BillingController::class, 'riwayatTindakanObats'])->name('finance.billing.riwayat-tindakan-obats');
        Route::get('/billing/tindakan-obats', [BillingController::class, 'tindakanObats'])->name('finance.billing.tindakan-obats');
        Route::get('/billing/lab-obats', [BillingController::class, 'labObats'])->name('finance.billing.lab-obats');

        // Invoice routes
        // Route::post('/billing/create-invoice', [BillingController::class, 'createInvoice'])->name('billing.createInvoice');
        Route::get('/invoice', [InvoiceController::class, 'index'])->middleware('role:Admin|Kasir|Finance|Farmasi')->name('finance.invoice.index');
        Route::get('/invoice/{id}', [InvoiceController::class, 'show'])->middleware('role:Admin|Kasir|Finance|Farmasi')->name('finance.invoice.show');
        Route::put('/invoice/{id}/status', [InvoiceController::class, 'updateStatus'])->middleware('role:Admin|Finance')->name('finance.invoice.updateStatus');
        // Admin edit of a processed invoice (prices / discounts only, logged with a reason)
        Route::middleware('role:Admin')->group(function () {
            Route::get('/invoice/{id}/admin-edit', [\App\Http\Controllers\Finance\InvoiceEditController::class, 'show'])->whereNumber('id')->name('finance.invoice.admin-edit.show');
            Route::put('/invoice/{id}/admin-edit', [\App\Http\Controllers\Finance\InvoiceEditController::class, 'update'])->whereNumber('id')->name('finance.invoice.admin-edit.update');
            Route::post('/invoice/{id}/admin-edit/refund', [\App\Http\Controllers\Finance\InvoiceEditController::class, 'confirmRefund'])->whereNumber('id')->name('finance.invoice.admin-edit.refund');
        });
        Route::get('/invoice/{id}/print', [InvoiceController::class, 'printInvoice'])->middleware('role:Admin|Kasir|Finance|Farmasi')->name('finance.invoice.print');
        Route::get('/invoice/{id}/print-nota', [InvoiceController::class, 'printNota'])->middleware('role:Admin|Kasir|Finance|Farmasi|Manager|Head Manager')->name('finance.invoice.print-nota');
        Route::get('/invoice/{id}/print-nota-v2', [InvoiceController::class, 'printNotaV2'])->middleware('role:Admin|Kasir|Finance|Farmasi|Manager|Head Manager')->name('finance.invoice.print-nota-v2');
        Route::middleware('role:Kasir|Admin|Farmasi|Finance|Employee|Manager|Head Manager|Hrd')->group(function () {
        // Rekap Penjualan / Invoice export: "Download Invoice" modal on the Billing page (old page URLs open it)
        Route::get('/rekap-penjualan', fn () => redirect()->route('finance.billing.index', ['download_invoice' => 1]))->name('finance.rekap-penjualan.form');
        Route::get('/rekap-penjualan/download', [BillingController::class, 'downloadRekapPenjualanExcel'])->name('finance.rekap-penjualan.download');
        Route::get('/rekap-penjualan/preview', [BillingController::class, 'previewRekapPenjualan'])->name('finance.rekap-penjualan.preview');
        Route::get('/invoice-export', fn () => redirect()->route('finance.billing.index', ['download_invoice' => 1]))->name('finance.invoice.export.form');
        Route::get('/invoice-export/download', [InvoiceController::class, 'downloadInvoiceExcel'])->name('finance.invoice.export.download');
        Route::get('/invoice-export/preview', [BillingController::class, 'previewInvoiceExport'])->name('finance.invoice.export.preview');
        Route::get('/rekap-penjualan/statistik', [BillingController::class, 'statistikPendapatanAjax'])->name('finance.rekap-penjualan.statistik');
        
        // Retur Pembelian routes
        Route::get('/retur-pembelian', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'index'])->name('finance.retur-pembelian.index');
        Route::post('/retur-pembelian', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'store'])->name('finance.retur-pembelian.store');
        Route::get('/retur-pembelian/pending-count', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'pendingCount'])->name('finance.retur-pembelian.pending-count');
        Route::post('/retur-pembelian/{id}/approve', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'approve'])->name('finance.retur-pembelian.approve');
        Route::post('/retur-pembelian/{id}/reject', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'reject'])->name('finance.retur-pembelian.reject');
        Route::post('/retur-pembelian/{id}/cancel', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'cancel'])->name('finance.retur-pembelian.cancel');
        Route::get('/retur-pembelian/{id}', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'show'])->name('finance.retur-pembelian.show');
        Route::get('/retur-pembelian/{id}/print', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'print'])->name('finance.retur-pembelian.print');
        Route::get('/retur-pembelian/invoices/filter', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'getInvoices'])->name('finance.retur-pembelian.invoices');
        Route::get('/retur-pembelian/invoice/{id}/items', [\App\Http\Controllers\Finance\ReturPembelianController::class, 'getInvoiceItems'])->name('finance.retur-pembelian.invoice-items');
        
    });
    }
);

// Laporan Omset (transacted invoices by transaction_date): Finance plus Manager / Ceo; outside the finance group above since that excludes Ceo
Route::prefix('finance')->middleware('role:Admin|Finance|Manager|Ceo')->group(function () {
    Route::get('/omset', [\App\Http\Controllers\Finance\OmsetController::class, 'index'])->name('finance.omset.index');
    Route::get('/omset/data', [\App\Http\Controllers\Finance\OmsetController::class, 'data'])->name('finance.omset.data');
    Route::get('/omset/invoices', [\App\Http\Controllers\Finance\OmsetController::class, 'invoices'])->name('finance.omset.invoices');
    Route::put('/omset/invoices/{id}/transaction-date', [\App\Http\Controllers\Finance\OmsetController::class, 'updateTransactionDate'])
        ->whereNumber('id')->middleware('role:Admin|Finance')->name('finance.omset.transaction-date');
    Route::put('/omset/returs/{id}/date', [\App\Http\Controllers\Finance\OmsetController::class, 'updateReturDate'])
        ->whereNumber('id')->middleware('role:Admin|Finance')->name('finance.omset.retur-date');
    // "Atur Target" modal: monthly revenue target per clinic (Manager / Ceo only see the achievement)
    Route::middleware('role:Admin|Finance')->group(function () {
        Route::get('/omset/targets', [\App\Http\Controllers\Finance\FinanceRevenueTargetController::class, 'index'])->name('finance.omset.targets');
        Route::post('/omset/targets', [\App\Http\Controllers\Finance\FinanceRevenueTargetController::class, 'store'])->name('finance.omset.targets.store');
    });
});

// Pengajuan Dana (company-wide fund request): same roles as the finance group above, plus Ceo
Route::prefix('finance')->middleware('role:Kasir|Admin|Farmasi|Finance|Employee|Manager|Head Manager|Hrd|Ceo')->group(function () {
    // Pengajuan paid history (AJAX DataTable)
    Route::get('/pengajuan/paid-data', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'paidData'])->name('finance.pengajuan.paid.data');

    // Pengajuan Dana (AJAX + DataTables)
    Route::get('/pengajuan-dana', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'index'])->name('finance.pengajuan.index');
    Route::get('/pengajuan-dana/data', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'data'])->name('finance.pengajuan.data');
    Route::get('/pengajuan-dana/generate-kode', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'generateKode'])->name('finance.pengajuan.generate_kode');
    Route::get('/pengajuan-dana/retur-options', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'returOptions'])->name('finance.pengajuan.retur_options');
    Route::post('/pengajuan-dana', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'store'])->name('finance.pengajuan.store');
    Route::get('/pengajuan-dana/{id}', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'show'])->name('finance.pengajuan.show');
    Route::get('/pengajuan-dana/{id}/download-bukti/{index}', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'downloadBukti'])->name('finance.pengajuan.download_bukti');
    Route::get('/pengajuan-dana/{id}/pdf', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'pdf'])->name('finance.pengajuan.pdf');
    Route::get('/pengajuan-dana/{id}/approvals', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'approvalsDetails'])->name('finance.pengajuan.approvals');
    Route::put('/pengajuan-dana/{id}', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'update'])->name('finance.pengajuan.update');
    Route::post('/pengajuan-dana/{id}/approve', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'approve'])->name('finance.pengajuan.approve');
    Route::post('/pengajuan-dana/bulk-approve', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'bulkApprove'])->name('finance.pengajuan.bulk_approve');
    Route::post('/pengajuan-dana/{id}/pay', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'markPaid'])->name('finance.pengajuan.pay');    Route::post('/pengajuan-dana/{id}/decline', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'decline'])->name('finance.pengajuan.decline');
    Route::post('/pengajuan-dana/{id}/upload-bukti', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'uploadBukti'])->name('finance.pengajuan.upload_bukti');
    Route::post('/pengajuan-dana/{id}/realisasi', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'submitRealisasi'])->name('finance.pengajuan.realisasi');
    Route::post('/pengajuan-dana/{id}/realisasi/confirm', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'confirmRealisasi'])->name('finance.pengajuan.realisasi_confirm');
    Route::delete('/pengajuan-dana/{id}', [\App\Http\Controllers\Finance\FinancePengajuanDanaController::class, 'destroy'])->name('finance.pengajuan.destroy');

    // Rekening management
    Route::get('/pengajuan-rekening', [\App\Http\Controllers\Finance\FinanceRekeningController::class, 'index'])->name('finance.rekening.index');
    Route::get('/pengajuan-rekening/data', [\App\Http\Controllers\Finance\FinanceRekeningController::class, 'data'])->name('finance.rekening.data');
    Route::post('/pengajuan-rekening', [\App\Http\Controllers\Finance\FinanceRekeningController::class, 'store'])->name('finance.rekening.store');
    Route::get('/pengajuan-rekening/{id}', [\App\Http\Controllers\Finance\FinanceRekeningController::class, 'show'])->name('finance.rekening.show');
    Route::put('/pengajuan-rekening/{id}', [\App\Http\Controllers\Finance\FinanceRekeningController::class, 'update'])->name('finance.rekening.update');
    Route::delete('/pengajuan-rekening/{id}', [\App\Http\Controllers\Finance\FinanceRekeningController::class, 'destroy'])->name('finance.rekening.destroy');

    // Approver management (Kelola Approver modal on the pengajuan page), Admin only
    Route::middleware('role:Admin')->group(function () {
        Route::get('/pengajuan-dana-approvers/data', [\App\Http\Controllers\Finance\FinanceApproverController::class, 'data'])->name('finance.pengajuan.approver.data');
        Route::post('/pengajuan-dana-approvers', [\App\Http\Controllers\Finance\FinanceApproverController::class, 'store'])->name('finance.pengajuan.approver.store');
        Route::get('/pengajuan-dana-approvers/{id}', [\App\Http\Controllers\Finance\FinanceApproverController::class, 'show'])->name('finance.pengajuan.approver.show');
        Route::put('/pengajuan-dana-approvers/{id}', [\App\Http\Controllers\Finance\FinanceApproverController::class, 'update'])->name('finance.pengajuan.approver.update');
        Route::delete('/pengajuan-dana-approvers/{id}', [\App\Http\Controllers\Finance\FinanceApproverController::class, 'destroy'])->name('finance.pengajuan.approver.destroy');
    });
});

Route::prefix('inventory')->middleware('role:Admin|Inventaris')->group(function () {
        // Existing Item routes
        Route::get('/item', [ItemController::class, 'index'])->name('inventory.item.index');
        Route::get('/item/create', [ItemController::class, 'create'])->name('inventory.item.create');
        Route::post('/item', [ItemController::class, 'store'])->name('inventory.item.store');
        Route::get('/item/{id}/edit', [ItemController::class, 'edit'])->name('inventory.item.edit');
        Route::put('/item/{id}', [ItemController::class, 'update'])->name('inventory.item.update');
        Route::delete('/item/{id}', [ItemController::class, 'destroy'])->name('inventory.item.destroy');
        
        // Master Inventory
        Route::resource('gedung', App\Http\Controllers\Inventory\GedungController::class);
        Route::resource('ruangan', App\Http\Controllers\Inventory\RuanganController::class);
        Route::resource('tipe-barang', App\Http\Controllers\Inventory\TipeBarangController::class);
        
    // Manajemen Barang
    // Select2 AJAX search for barang (must be declared before resource routes to avoid conflict with {barang} parameter)
    Route::get('/barang/search', [App\Http\Controllers\Inventory\BarangController::class, 'search'])->name('inventory.barang.search');
    Route::resource('barang', App\Http\Controllers\Inventory\BarangController::class);
        Route::post('barang/update-stok', [App\Http\Controllers\Inventory\BarangController::class, 'updateStok'])->name('inventory.barang.update-stok');
        
        // Kartu Stok
    Route::get('/kartu-stok', [App\Http\Controllers\Inventory\KartuStokController::class, 'index'])->name('inventory.kartustok.index');
    Route::get('/kartu-stok/data', [App\Http\Controllers\Inventory\KartuStokController::class, 'data'])->name('inventory.kartustok.data');
    Route::get('/kartu-stok/detail', [App\Http\Controllers\Inventory\KartuStokController::class, 'detail'])->name('inventory.kartustok.detail');
        
        // Pembelian Barang
        Route::resource('pembelian', App\Http\Controllers\Inventory\PembelianBarangController::class);
        
        // Maintenance Barang
        Route::resource('maintenance', App\Http\Controllers\Inventory\MaintenanceBarangController::class);
        Route::post('barang/alat-tindakan/massal', [App\Http\Controllers\Inventory\BarangController::class, 'tandaiAlatMassal'])->name('inventory.barang.alat-massal');
    }
);

// Hitung Harga Paket: modal paket (BHP + jasa + alat + biaya lain) → harga saran → pengajuan harga
Route::prefix('harga-paket')->middleware(['auth', 'role:' . implode('|', \App\Http\Controllers\ERM\HitungHargaController::ROLES)])->group(function () {
    $c = \App\Http\Controllers\ERM\HitungHargaController::class;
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
Route::prefix('marketing/harga-tindakan')->middleware(['auth', 'role:' . implode('|', \App\Http\Controllers\Marketing\HargaTindakanController::VIEWER_ROLES)])->group(function () {
    $c = App\Http\Controllers\Marketing\HargaTindakanController::class;
    Route::get('/', [$c, 'index'])->name('marketing.harga-tindakan.index');
    Route::get('/data', [$c, 'data'])->name('marketing.harga-tindakan.data');
    Route::get('/pengajuan', [$c, 'pengajuanData'])->name('marketing.harga-tindakan.pengajuan');
    Route::get('/tindakan/{tindakan}/riwayat', [$c, 'riwayat'])->name('marketing.harga-tindakan.riwayat');
    Route::post('/pengajuan', [$c, 'store'])->middleware('role:' . implode('|', \App\Http\Controllers\Marketing\HargaTindakanController::PENGAJU_ROLES))->name('marketing.harga-tindakan.store');
    // Anyone who can propose (here or from Hitung Harga Paket) may cancel; the controller allows only the pengaju or Admin
    Route::post('/pengajuan/{id}/batal', [$c, 'batal'])->name('marketing.harga-tindakan.batal');
    Route::post('/pengajuan/approve', [$c, 'approve'])->middleware('role:' . implode('|', \App\Http\Controllers\Marketing\HargaTindakanController::APPROVER_ROLES))->name('marketing.harga-tindakan.approve');
    Route::post('/pengajuan/{id}/reject', [$c, 'reject'])->middleware('role:' . implode('|', \App\Http\Controllers\Marketing\HargaTindakanController::APPROVER_ROLES))->name('marketing.harga-tindakan.reject');
});

// Profil Saya (topbar): any logged-in account. Data karyawan only when the account is linked to an employee;
// ganti password works for every account (dokter, kasir, ... included).
Route::prefix('hrd')->middleware('auth')->group(function () {
    Route::get('/profile', [EmployeeSelfServiceController::class, 'profile'])->name('hrd.employee.profile');
    Route::put('/profile', [EmployeeSelfServiceController::class, 'updateProfile'])->name('hrd.employee.profile.update');
    Route::put('/profile/password', [EmployeeSelfServiceController::class, 'updatePassword'])->name('hrd.employee.password.update');
    Route::get('/profile/kontrak/{contractId}/dokumen', [EmployeeSelfServiceController::class, 'contractDocument'])->name('hrd.employee.profile.contract-document');
});

// Jadwal viewer (sidebar / dashboard "Jadwal"): read-only data, print / download and "sudah dibaca"; Dokter too
Route::prefix('hrd')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin|Ceo|Dokter')->group(function () {
    Route::get('schedule/view-data', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'viewData'])->name('hrd.schedule.view_data');
    Route::get('dokter-schedule/view-data', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'viewData'])->name('hrd.dokter-schedule.view_data');
    Route::get('/schedule/print', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'print'])->name('hrd.schedule.print');
    Route::get('/dokter-schedule/print', [\App\Http\Controllers\HRD\DokterSchedulePrintController::class, 'print'])->name('hrd.dokter-schedule.print');
    Route::post('schedule/perubahan/baca', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'bacaPerubahan'])->name('hrd.schedule.baca_perubahan');
});

Route::prefix('hrd')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin|Ceo')->group(function () {
    Route::post('/dokter-schedule/delete/{id}', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'deleteJadwal']);

     // Jadwal Karyawan
     // ...existing code...
    Route::get('schedule', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'index'])->name('hrd.schedule.index');
    Route::post('schedule', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'store'])->name('hrd.schedule.store')->middleware('role:Hrd|Admin');
    Route::post('schedule/copy-week', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'copyWeek'])->name('hrd.schedule.copy_week')->middleware('role:Hrd|Admin');
    Route::post('schedule/delete', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'delete'])->name('hrd.schedule.delete')->middleware('role:Hrd|Admin');
    Route::get('schedule/rekap-hari-libur', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'rekapHariLibur'])->name('hrd.schedule.rekap_hari_libur')->middleware('role:Hrd|Admin');
    Route::get('schedule/hari-masuk-tersedia', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'hariMasukTersedia'])->name('hrd.schedule.hari_masuk_tersedia')->middleware('role:Hrd|Admin');
    Route::get('schedule/riwayat-jatah', [\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'riwayatJatah'])->name('hrd.schedule.riwayat_jatah');
    Route::get('schedule/logs',[\App\Http\Controllers\HRD\EmployeeScheduleController::class, 'scheduleLogs'])->name('hrd.schedule.logs')->middleware('role:Hrd|Admin');
        Route::post('/dokter-schedule/update-jam/{id}', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'updateJam']);
    // Jadwal Dokter
    Route::get('dokter-schedule', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'index'])->name('hrd.dokter-schedule.index');
    Route::get('dokter-schedule/get', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'getSchedules'])->name('hrd.dokter-schedule.get');
    Route::post('dokter-schedule/store-single', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'storeSingle'])->name('hrd.dokter-schedule.store_single');
    Route::post('dokter-schedule/move/{id}', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'moveJadwal'])->name('hrd.dokter-schedule.move');
    Route::post('dokter-schedule/store', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'store'])->name('hrd.dokter-schedule.store');
    Route::post('dokter-schedule/save-week', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'saveWeek'])->name('hrd.dokter-schedule.save_week');
    Route::post('dokter-schedule/copy-week',[\App\Http\Controllers\HRD\DokterScheduleController::class, 'copyWeek'])->name('hrd.dokter-schedule.copy_week');
    // Create or update doctor shifts (HRD)
    Route::post('dokter-shifts/store', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'storeShift'])->name('hrd.dokter-shifts.store');
    Route::post('dokter-shifts/update/{id}', [\App\Http\Controllers\HRD\DokterScheduleController::class, 'updateShift'])->name('hrd.dokter-shifts.update');
        // HRD Absensi Rekap routes

    // Absensi Rekap routes (no double prefix)
    Route::get('absensi-rekap', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'index'])->name('hrd.absensi_rekap.index');
    Route::post('absensi-rekap/upload', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'upload'])->name('hrd.absensi_rekap.upload');
    Route::get('absensi-rekap/data', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'data'])->name('hrd.absensi_rekap.data');
    Route::get('absensi-rekap/employee/{employee}/details', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'employeeDetails'])->name('hrd.absensi_rekap.employee_details');
    Route::get('absensi-rekap/statistics', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'statistics'])->name('hrd.absensi_rekap.statistics');
    Route::post('absensi-rekap/{id}/ignore-flags', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'updateIgnoreFlags'])->name('hrd.absensi_rekap.ignore_flags');
    Route::post('absensi-rekap/{id}/update', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'update'])->name('hrd.absensi_rekap.update');
    Route::get('absensi-rekap/sync-shifts', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'syncShiftData'])->name('hrd.absensi_rekap.sync_shifts');
    Route::get('absensi-rekap/debug-shifts', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'debugShiftData'])->name('hrd.absensi_rekap.debug_shifts');
    Route::get('absensi-rekap/test-cross-date', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'testCrossDateSelection'])->name('hrd.absensi_rekap.test_cross_date');

        // AJAX: Get schedule for employee and date
        Route::get('absensi-rekap/schedule', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'getSchedule']);
        // Store new absensi
        Route::post('absensi-rekap', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'store']);
        Route::post('absensi-rekap/submit-lateness-recap', [\App\Http\Controllers\HRD\AbsensiRekapController::class, 'submitLatenessRecap']);
        Route::get('lembur', [\App\Http\Controllers\HRD\PengajuanLemburController::class, 'index'])->name('hrd.lembur.index');
        Route::post('lembur', [\App\Http\Controllers\HRD\PengajuanLemburController::class, 'store'])->name('hrd.lembur.store');
        Route::get('lembur/{id}', [\App\Http\Controllers\HRD\PengajuanLemburController::class, 'show'])->name('hrd.lembur.show');
        Route::get('lembur/{id}/approval-status', [\App\Http\Controllers\HRD\PengajuanLemburController::class, 'getApprovalStatus']);
        Route::post('lembur/{id}/persetujuan-manager', [\App\Http\Controllers\HRD\PengajuanLemburController::class, 'persetujuanManager'])->name('hrd.lembur.persetujuan-manager');
        Route::post('lembur/{id}/persetujuan-hrd', [\App\Http\Controllers\HRD\PengajuanLemburController::class, 'persetujuanHRD'])->name('hrd.lembur.persetujuan-hrd');
        // Catatan Dosa routes
        Route::get('catatan-dosa', [\App\Http\Controllers\HRD\CatatanDosaController::class, 'index'])->name('hrd.catatan-dosa.index');
        Route::get('catatan-dosa/{id}', [\App\Http\Controllers\HRD\CatatanDosaController::class, 'show'])->name('hrd.catatan-dosa.show');
        Route::post('catatan-dosa', [\App\Http\Controllers\HRD\CatatanDosaController::class, 'store'])->name('hrd.catatan-dosa.store');
        Route::post('catatan-dosa/{id}', [\App\Http\Controllers\HRD\CatatanDosaController::class, 'update'])->name('hrd.catatan-dosa.update');
        Route::delete('catatan-dosa/{id}', [\App\Http\Controllers\HRD\CatatanDosaController::class, 'destroy'])->name('hrd.catatan-dosa.destroy');
        // Pengajuan Tidak Masuk (Sakit/Izin)
        Route::get('tidakmasuk', [\App\Http\Controllers\HRD\PengajuanTidakMasukController::class, 'index'])->name('hrd.tidakmasuk.index');
        Route::post('tidakmasuk', [\App\Http\Controllers\HRD\PengajuanTidakMasukController::class, 'store'])->name('hrd.tidakmasuk.store');
        Route::get('tidakmasuk/{id}', [\App\Http\Controllers\HRD\PengajuanTidakMasukController::class, 'show'])->name('hrd.tidakmasuk.show');
        Route::get('tidakmasuk/{id}/approval-status', [\App\Http\Controllers\HRD\PengajuanTidakMasukController::class, 'getApprovalStatus']);
        Route::put('tidakmasuk/{id}/manager', [\App\Http\Controllers\HRD\PengajuanTidakMasukController::class, 'persetujuanManager']);
        Route::put('tidakmasuk/{id}/hrd', [\App\Http\Controllers\HRD\PengajuanTidakMasukController::class, 'persetujuanHRD']);
        
        // Pengajuan Ganti Shift
        Route::get('gantishift/available-shifts', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'getAvailableShifts'])->name('hrd.gantishift.available-shifts');
        Route::get('gantishift/same-shift-employees', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'getEmployeesSameShift'])->name('hrd.gantishift.same-shift-employees');
        Route::get('gantishift', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'index'])->name('hrd.gantishift.index');
        Route::post('gantishift', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'store'])->name('hrd.gantishift.store');
        Route::get('gantishift/{id}', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'show'])->name('hrd.gantishift.show');
        Route::get('gantishift/{id}/approval-status', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'getApprovalStatus']);
        Route::put('gantishift/{id}/manager', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'persetujuanManager'])->name('hrd.gantishift.manager');
        Route::put('gantishift/{id}/hrd', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'persetujuanHRD'])->name('hrd.gantishift.hrd');
        Route::put('gantishift/{id}/target-approval', [\App\Http\Controllers\HRD\PengajuanGantiShiftController::class, 'targetEmployeeApproval'])->name('hrd.gantishift.target-approval');

        // Shift Management (used from Jadwal Karyawan page)
        Route::prefix('master/shift')->name('hrd.master.shift.')->middleware('role:Hrd|Admin')->group(function () {
            Route::post('/', [\App\Http\Controllers\HRD\ShiftController::class, 'store'])->name('store');
            Route::put('/{shift}', [\App\Http\Controllers\HRD\ShiftController::class, 'update'])->name('update');
            Route::delete('/{shift}', [\App\Http\Controllers\HRD\ShiftController::class, 'destroy'])->name('destroy');
        });
        
        // Master Data Routes
        // Division Management
        Route::prefix('master/division')->name('hrd.master.division.')->group(function () {
            Route::get('/', [App\Http\Controllers\HRD\DivisionMasterController::class, 'index'])->name('index');
            Route::get('/data', [App\Http\Controllers\HRD\DivisionMasterController::class, 'getData'])->name('data');
            Route::post('/', [App\Http\Controllers\HRD\DivisionMasterController::class, 'store'])->name('store');
            Route::get('/{id}', [App\Http\Controllers\HRD\DivisionMasterController::class, 'show'])->name('show');
            Route::put('/{id}', [App\Http\Controllers\HRD\DivisionMasterController::class, 'update'])->name('update');
            Route::delete('/{id}', [App\Http\Controllers\HRD\DivisionMasterController::class, 'destroy'])->name('destroy');
        });

        // Position Management
        Route::prefix('master/position')->name('hrd.master.position.')->group(function () {
            Route::get('/', [App\Http\Controllers\HRD\PositionMasterController::class, 'index'])->name('index');
            Route::get('/data', [App\Http\Controllers\HRD\PositionMasterController::class, 'getData'])->name('data');
            Route::get('/form-options', [App\Http\Controllers\HRD\PositionMasterController::class, 'formOptions'])->name('form-options');
            Route::post('/', [App\Http\Controllers\HRD\PositionMasterController::class, 'store'])->name('store');
            Route::get('/{id}', [App\Http\Controllers\HRD\PositionMasterController::class, 'show'])->name('show');
            Route::put('/{id}', [App\Http\Controllers\HRD\PositionMasterController::class, 'update'])->name('update');
            Route::delete('/{id}', [App\Http\Controllers\HRD\PositionMasterController::class, 'destroy'])->name('destroy');
        });

        // Libur Nasional (holidays earn jatah ganti libur when scheduled)
        Route::prefix('master/libur-nasional')->name('hrd.master.libur-nasional.')->middleware('role:Hrd|Admin')->group(function () {
            Route::get('/', [App\Http\Controllers\HRD\LiburNasionalController::class, 'index'])->name('index');
            Route::post('/', [App\Http\Controllers\HRD\LiburNasionalController::class, 'store'])->name('store');
            Route::put('/{id}', [App\Http\Controllers\HRD\LiburNasionalController::class, 'update'])->name('update');
            Route::delete('/{id}', [App\Http\Controllers\HRD\LiburNasionalController::class, 'destroy'])->name('destroy');
        });

        // Jatah Libur: HRD actions used from the schedule page (saldo & riwayat are shown there)
        Route::prefix('master/jatah-libur')->name('hrd.master.jatah-libur.')->middleware('role:Hrd|Admin')->group(function () {
            Route::post('/reset-annual', [App\Http\Controllers\HRD\JatahLiburController::class, 'resetAnnualLeave'])->name('reset_annual');
            Route::get('/leave-capacity', [App\Http\Controllers\HRD\JatahLiburController::class, 'getLeaveCapacity'])->name('leave_capacity.get');
            Route::post('/leave-capacity', [App\Http\Controllers\HRD\JatahLiburController::class, 'updateLeaveCapacity'])->name('leave_capacity.update');
            Route::post('/pasangkan-otomatis', [App\Http\Controllers\HRD\JatahLiburController::class, 'pasangkanOtomatis'])->name('pasangkan_otomatis');
            Route::post('/{employee}/jadikan-ganti-libur', [App\Http\Controllers\HRD\JatahLiburController::class, 'jadikanGantiLibur'])->name('jadikan_ganti_libur');
            Route::put('/{employee}/cuti',[App\Http\Controllers\HRD\JatahLiburController::class, 'updateCuti'])->name('cuti.update');
            Route::put('/{employee}/hari-masuk', [App\Http\Controllers\HRD\JatahLiburController::class, 'updateHariMasuk'])->name('hari-masuk.update');
        });

        // Employee Management Routes: Ceo / Head Manager may view (same audience as the "Data Pegawai" menu),
        // only Hrd / Admin may change data
        Route::middleware('role:Hrd|Admin|Ceo|Head Manager')->group(function () {
            Route::get('/employee', [EmployeeController::class, 'index'])->name('hrd.employee.index');
            Route::get('/employee/export', [EmployeeController::class, 'export'])->name('hrd.employee.export');
            Route::get('/employee/{id}/get-details', [EmployeeController::class, 'getDetails'])->name('hrd.employee.get-details');
            Route::get('/employee/{id}/logs', [EmployeeController::class, 'logs'])->name('hrd.employee.logs');
            Route::get('/employee/{employeeId}/contracts', [EmployeeContractController::class, 'index'])->name('hrd.employee.contracts.index');
            Route::get('/employee/{employeeId}/contracts/{contractId}/document', [EmployeeContractController::class, 'document'])->name('hrd.employee.contracts.document');
            Route::get('/employee/{employeeId}/contracts/{contractId}/cetak', [EmployeeContractController::class, 'printLetter'])->name('hrd.employee.contracts.print');
        });
        Route::middleware('role:Hrd|Admin')->group(function () {
            Route::get('/employee/create', [EmployeeController::class, 'create'])->name('hrd.employee.create');
            Route::post('/employee', [EmployeeController::class, 'store'])->name('hrd.employee.store');
            Route::get('/employee/{id}/edit', [EmployeeController::class, 'edit'])->name('hrd.employee.edit');
            Route::put('/employee/{id}', [EmployeeController::class, 'update'])->name('hrd.employee.update');
            Route::get('/employee/users-search', [EmployeeController::class, 'searchUsers'])->name('hrd.employee.users-search');
            // No delete: employees are referenced by absensi, slip gaji, jadwal, ...; status Tidak Aktif instead
            Route::post('/employee/{employeeId}/contracts', [EmployeeContractController::class, 'store'])->name('hrd.employee.contracts.store');
            Route::post('/employee/{employeeId}/contracts/{contractId}/terminate', [EmployeeContractController::class, 'terminate'])->name('hrd.employee.contracts.terminate');
            Route::post('/employee/{employeeId}/contracts/{contractId}/koreksi', [EmployeeContractController::class, 'correct'])->name('hrd.employee.contracts.correct');
            Route::post('/employee/{employeeId}/contracts/batal-nonaktif', [EmployeeContractController::class, 'cancelSchedule'])->name('hrd.employee.contracts.cancel-schedule');
            Route::post('/employee/{employeeId}/contracts/angkat-tetap', [EmployeeContractController::class, 'makePermanent'])->name('hrd.employee.contracts.permanent');
        });
        Route::get('/employee/{id}', [EmployeeController::class, 'show'])->name('hrd.employee.show'); // redirect to the list

        // Dokter Management: same access as Data Karyawan (Ceo / Head Manager view only)
        Route::middleware('role:Hrd|Admin|Ceo|Head Manager')->group(function () {
            Route::get('/dokters', [\App\Http\Controllers\ERM\DokterController::class, 'index'])->name('hrd.dokters.index');
            Route::get('/dokters/export', [\App\Http\Controllers\ERM\DokterController::class, 'export'])->name('hrd.dokters.export');
        });
        Route::middleware('role:Hrd|Admin')->group(function () {
            Route::get('/dokters/create', [\App\Http\Controllers\ERM\DokterController::class, 'create'])->name('hrd.dokters.create');
            Route::get('/dokters/{id}/edit', [\App\Http\Controllers\ERM\DokterController::class, 'edit'])->name('hrd.dokters.edit');
            Route::post('/dokters', [\App\Http\Controllers\ERM\DokterController::class, 'store'])->name('hrd.dokters.store');
            Route::post('/dokters/{id}/status', [\App\Http\Controllers\ERM\DokterController::class, 'updateStatus'])->name('hrd.dokters.status');
            Route::delete('/dokters/{id}', [\App\Http\Controllers\ERM\DokterController::class, 'destroy'])->name('hrd.dokters.destroy');
        });

        // Employee self service (Profil Saya) lives in its own auth-only group below: every account opens it

        // Division routes (for managers)
        Route::get('/my-division', [DivisionController::class, 'showMyDivision'])->name('hrd.division.mine');
        Route::get('/my-team', [DivisionController::class, 'showMyTeam'])->name('hrd.division.team');

        // JobList Module (CRUD via AJAX + Datatables)
        Route::get('/joblist', [JobListController::class, 'index'])->name('hrd.joblist.index');
        // New dashboard view for JobList stats
        Route::get('/joblist/dashboard', [JobListController::class, 'dashboard'])->name('hrd.joblist.dashboard');
        Route::get('/joblist/data', [JobListController::class, 'data'])->name('hrd.joblist.data');
        Route::get('/joblist/summary', [JobListController::class, 'summary'])->name('hrd.joblist.summary');
        // Serve uploaded joblist documents via controller to ensure proper access and avoid webserver forbidden errors
        Route::get('/joblist/{id}/document/{index}', [JobListController::class, 'downloadDocument'])->name('hrd.joblist.document');
        Route::post('/joblist/{id}/upload-documents', [JobListController::class, 'uploadDocuments'])->name('hrd.joblist.upload_documents');
        Route::post('/joblist/{id}/notes', [JobListController::class, 'saveNotes'])->name('hrd.joblist.save_notes');
        Route::post('/joblist', [JobListController::class, 'store'])->name('hrd.joblist.store');
        Route::get('/joblist/{id}', [JobListController::class, 'show'])->name('hrd.joblist.show');
        Route::post('/joblist/{id}', [JobListController::class, 'update'])->name('hrd.joblist.update');
        // Inline update (used by DataTable inline controls)
        Route::post('/joblist/{id}/inline-update', [JobListController::class, 'inlineUpdate'])->name('hrd.joblist.inline_update');
        Route::delete('/joblist/{id}', [JobListController::class, 'destroy'])->name('hrd.joblist.destroy');
        // Mark as read (dibaca)
        Route::post('/joblist/{id}/dibaca', [JobListController::class, 'markRead'])->name('hrd.joblist.mark_read');

        Route::prefix('libur')->name('hrd.libur.')->middleware(['auth'])->group(function () {
                Route::get('/', [PengajuanLiburController::class, 'index'])->name('index');
                Route::post('/', [PengajuanLiburController::class, 'store'])->name('store');
                // Must be registered before /{id}, otherwise "check-capacity" is captured as an id
                Route::get('/check-capacity', [PengajuanLiburController::class, 'checkCapacity'])->name('check_capacity');
                Route::get('/hari-masuk-tersedia', [PengajuanLiburController::class, 'hariMasukTersedia'])->name('hari_masuk_tersedia');
                Route::get('/{id}', [PengajuanLiburController::class, 'show'])->name('show');
                Route::get('/{id}/approval-status', [PengajuanLiburController::class, 'getApprovalStatus'])->name('approval.status');
                Route::put('/{id}/manager', [PengajuanLiburController::class, 'persetujuanManager'])->name('manager.approve');
                Route::put('/{id}/hrd', [PengajuanLiburController::class, 'persetujuanHRD'])->name('hrd.approve');
            });

    }
);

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

    // Marketing Events moved to the Events module (main menu)
    Route::get('/events', fn () => redirect()->route('events.index'))->name('marketing.events.index');

    // Content Plan: status list modal data endpoint
    Route::get('/content-plan/status-list', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'statusList'])
        ->name('marketing.content-plan.status_list');

    // Master Merchandise (Marketing)
    Route::get('/master-merchandise', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'index'])->name('marketing.master_merchandise.index');
    Route::get('/master-merchandise/data', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'data'])->name('marketing.master_merchandise.data');
    Route::get('/master-merchandise/{id}/stock-history', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'stockHistory'])->name('marketing.master_merchandise.stock_history');
    Route::middleware('role:' . implode('|', \App\Services\ERM\MerchandiseStockService::MANAGE_ROLES))->group(function () {
        Route::post('/master-merchandise', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'store'])->name('marketing.master_merchandise.store');
        Route::post('/master-merchandise/opname', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'opname'])->name('marketing.master_merchandise.opname');
        Route::get('/master-merchandise/{id}/pembelian', [\App\Http\Controllers\Marketing\MerchandisePembelianController::class, 'index'])->name('marketing.master_merchandise.pembelian.index');
        Route::post('/master-merchandise/{id}/pembelian', [\App\Http\Controllers\Marketing\MerchandisePembelianController::class, 'store'])->name('marketing.master_merchandise.pembelian.store');
        Route::put('/master-merchandise/pembelian/{id}', [\App\Http\Controllers\Marketing\MerchandisePembelianController::class, 'update'])->name('marketing.master_merchandise.pembelian.update');
        Route::post('/master-merchandise/kartu/{id}/lengkapi', [\App\Http\Controllers\Marketing\MerchandisePembelianController::class, 'complete'])->name('marketing.master_merchandise.pembelian.complete');
        Route::post('/master-merchandise/{id}/toggle-active', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'toggleActive'])->name('marketing.master_merchandise.toggle_active');
        Route::get('/master-merchandise/{id}/edit', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'edit']);
        Route::put('/master-merchandise/{id}', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'update']);
        Route::delete('/master-merchandise/{id}', [\App\Http\Controllers\Marketing\MasterMerchandiseController::class, 'destroy']);
    });
    Route::get('/biaya-konsultasi', [\App\Http\Controllers\Marketing\KonsultasiMasterController::class, 'index'])->name('marketing.konsultasi.index');
    Route::post('/biaya-konsultasi', [\App\Http\Controllers\Marketing\KonsultasiMasterController::class, 'store'])->name('marketing.konsultasi.store');
    Route::put('/biaya-konsultasi/{konsultasi}', [\App\Http\Controllers\Marketing\KonsultasiMasterController::class, 'update'])->name('marketing.konsultasi.update');
    Route::delete('/biaya-konsultasi/{konsultasi}', [\App\Http\Controllers\Marketing\KonsultasiMasterController::class, 'destroy'])->name('marketing.konsultasi.destroy');
    // AJAX search for kode tindakan (for Select2 in tindakan modal)
    Route::get('kodetindakan/search', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'search'])->name('marketing.kode_tindakan.search');

    // Kode Tindakan CRUD & DataTable
    Route::get('/kodetindakan', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'index'])->name('marketing.kode_tindakan.index');
    Route::get('/kodetindakan/data', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'data'])->name('marketing.kode_tindakan.data');
    Route::post('/kodetindakan', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'store']);
    Route::post('/kodetindakan/{id}/toggle-active', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'toggleActive'])->name('marketing.kode_tindakan.toggle');
    Route::get('/kodetindakan/{id}', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'show']);
    Route::put('/kodetindakan/{id}', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'update']);
    Route::delete('/kodetindakan/{id}', [\App\Http\Controllers\Marketing\KodeTindakanController::class, 'destroy']);
    // AJAX: Get obats for kode tindakan (for tindakan modal)
    Route::get('/kodetindakan/{id}/obats', [App\Http\Controllers\Marketing\KodeTindakanController::class, 'getObats']);

    
    
    // Patient data management
    Route::get('/pasien-data', [MarketingController::class, 'pasienData'])->name('marketing.pasien.data');
    Route::get('pasien/{pasien}/riwayat-rm', [MarketingController::class, 'riwayatRM']);

    // Before After Gallery
    Route::get('/before-after-gallery', [App\Http\Controllers\Marketing\BeforeAfterGalleryController::class, 'index'])->name('marketing.before_after_gallery.index');
    Route::get('/before-after-gallery/search', [App\Http\Controllers\Marketing\BeforeAfterGalleryController::class, 'search'])->name('marketing.before_after_gallery.search');
    Route::get('/before-after-gallery/pasien/search', [App\Http\Controllers\Marketing\BeforeAfterGalleryController::class, 'pasienSearch'])->name('marketing.before_after_gallery.pasien.search');
    
    // Tindakan Management
    Route::get('/tindakan', [App\Http\Controllers\Marketing\TindakanController::class, 'index'])->name('marketing.tindakan.index');
    Route::get('/tindakan/data', [App\Http\Controllers\Marketing\TindakanController::class, 'getTindakanData'])->name('marketing.tindakan.data');
    // Import, bulk status and delete are Admin-only (the page only shows them to Admin)
    Route::post('/tindakan/import', [App\Http\Controllers\Marketing\TindakanController::class, 'importCsv'])->middleware('role:Admin');
    Route::post('/tindakan', [App\Http\Controllers\Marketing\TindakanController::class, 'store'])->name('marketing.tindakan.store');
    Route::post('/tindakan/import-relations', [App\Http\Controllers\Marketing\TindakanController::class, 'importRelationsCsv'])->middleware('role:Admin');
    Route::post('/tindakan/action/bulk-set-active', [App\Http\Controllers\Marketing\TindakanController::class, 'bulkSetActive'])->middleware('role:Admin');
    Route::get('/tindakan/{id}', [App\Http\Controllers\Marketing\TindakanController::class, 'getTindakan']);
    Route::delete('/tindakan/{id}', [App\Http\Controllers\Marketing\TindakanController::class, 'destroy'])->middleware('role:Admin');

    // Toggle single tindakan active state
    Route::post('/tindakan/{id}/toggle-active', [App\Http\Controllers\Marketing\TindakanController::class, 'toggleActive']);

    
    
    // Harga Paket Tindakan routes: see the 'marketing/harga-tindakan' group below (outside this group so Manager can enter)

    Route::get('/pasien-data', [App\Http\Controllers\Marketing\MarketingController::class, 'pasienData'])->name('marketing.pasien-data');

    // Content Plan Management
    Route::get('content-plan', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'index'])->name('marketing.content-plan.index');
    Route::get('content-plan/week', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'week'])->name('marketing.content-plan.week');
    Route::get('content-plan/search', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'search'])->name('marketing.content-plan.search');
    Route::get('content-plan/{id}', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'show'])->name('marketing.content-plan.show');
    Route::post('content-plan', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'store'])->name('marketing.content-plan.store');
    Route::put('content-plan/{id}', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'update'])->name('marketing.content-plan.update');
    // Drag & drop on the board (schedule dates only)
    Route::post('content-plan/{id}/inline-update', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'inlineUpdate'])->name('marketing.content-plan.inline-update');
    // Workflow step: produksi, review, approve, revisi, publish, batal
    Route::post('content-plan/{id}/transition', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'transition'])->name('marketing.content-plan.transition');
    Route::delete('content-plan/{id}', [\App\Http\Controllers\Marketing\ContentPlanController::class, 'destroy'])->name('marketing.content-plan.destroy');

    // Analisa Konten: performance of published content per period (from the daily Instagram snapshots)
    Route::get('content-analytics', [\App\Http\Controllers\Marketing\ContentAnalyticsController::class, 'index'])->name('marketing.content-analytics.index');
    Route::get('content-analytics/data', [\App\Http\Controllers\Marketing\ContentAnalyticsController::class, 'data'])->name('marketing.content-analytics.data');
    Route::get('content-analytics/best-time', [\App\Http\Controllers\Marketing\ContentAnalyticsController::class, 'bestTime'])->name('marketing.content-analytics.best-time');

    // Instagram insights: connected accounts, "Update insight" (daily snapshot) and the series of one content
    Route::prefix('content-insight')->name('marketing.content-insight.')->controller(\App\Http\Controllers\Marketing\ContentInsightController::class)->group(function () {
        Route::get('/accounts', 'accounts')->name('accounts');
        Route::post('/accounts', 'connect')->name('connect');
        Route::post('/accounts/{id}', 'updateAccount')->whereNumber('id')->name('update');
        Route::delete('/accounts/{id}', 'disconnect')->whereNumber('id')->name('disconnect');
        Route::post('/sync', 'sync')->name('sync');
        Route::get('/check-link', 'checkLink')->name('check-link');
        Route::get('/plan/{planId}', 'series')->whereNumber('planId')->name('series');
    });

    // Konten rutin (made once, uploaded every day / on fixed days): definition + the daily upload
    Route::prefix('content-routine')->name('marketing.content-routine.')->controller(\App\Http\Controllers\Marketing\ContentRoutineController::class)->group(function () {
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
    Route::get('content-list/list', [\App\Http\Controllers\Marketing\ContentListController::class, 'list'])->name('marketing.content-list.list');
    Route::get('content-list/stats', [\App\Http\Controllers\Marketing\ContentListController::class, 'stats'])->name('marketing.content-list.stats');
    Route::get('content-list/{id}', [\App\Http\Controllers\Marketing\ContentListController::class, 'show'])->name('marketing.content-list.show');
    Route::get('content-list/{id}/schedule-payload', [\App\Http\Controllers\Marketing\ContentListController::class, 'schedulePayload'])->name('marketing.content-list.schedule-payload');
    Route::post('content-list', [\App\Http\Controllers\Marketing\ContentListController::class, 'store'])->name('marketing.content-list.store');
    Route::put('content-list/{id}', [\App\Http\Controllers\Marketing\ContentListController::class, 'update'])->name('marketing.content-list.update');
    Route::post('content-list/{id}/approve', [\App\Http\Controllers\Marketing\ContentListController::class, 'approve'])->name('marketing.content-list.approve');
    Route::delete('content-list/{id}', [\App\Http\Controllers\Marketing\ContentListController::class, 'destroy'])->name('marketing.content-list.destroy');

    // Content Report
    Route::get('content-report', [\App\Http\Controllers\Marketing\ContentReportController::class, 'index'])->name('marketing.content-report.index');
    Route::post('content-report', [\App\Http\Controllers\Marketing\ContentReportController::class, 'store'])->name('marketing.content-report.store');
    Route::get('content-report/by-plan/{id}', [\App\Http\Controllers\Marketing\ContentReportController::class, 'byPlan'])->name('marketing.content-report.by-plan');
    Route::get('content-report/{id}', [\App\Http\Controllers\Marketing\ContentReportController::class, 'show'])->name('marketing.content-report.show');
    Route::put('content-report/{id}', [\App\Http\Controllers\Marketing\ContentReportController::class, 'update'])->name('marketing.content-report.update');

    // Hari Penting (Important Days) Calendar
    Route::get('hari-penting', [\App\Http\Controllers\Marketing\HariPentingController::class, 'index'])->name('marketing.hari-penting.index');
    Route::get('hari-penting/events', [\App\Http\Controllers\Marketing\HariPentingController::class, 'events'])->name('marketing.hari-penting.events');
    Route::get('hari-penting/upcoming', [\App\Http\Controllers\Marketing\HariPentingController::class, 'upcoming'])->name('marketing.hari-penting.upcoming');
    Route::get('hari-penting/preset', [\App\Http\Controllers\Marketing\HariPentingController::class, 'preset'])->name('marketing.hari-penting.preset');
    Route::post('hari-penting/preset', [\App\Http\Controllers\Marketing\HariPentingController::class, 'storePreset'])->name('marketing.hari-penting.preset.store');
    Route::post('hari-penting/store', [\App\Http\Controllers\Marketing\HariPentingController::class, 'store'])->name('marketing.hari-penting.store');
    Route::put('hari-penting/{id}', [\App\Http\Controllers\Marketing\HariPentingController::class, 'update'])->whereNumber('id')->name('marketing.hari-penting.update');
    Route::delete('hari-penting/{id}', [\App\Http\Controllers\Marketing\HariPentingController::class, 'destroy'])->whereNumber('id')->name('marketing.hari-penting.destroy');

    // Catatan Keluhan Customer
    Route::get('catatan-keluhan', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'index'])->name('marketing.catatan-keluhan.index');
    Route::post('catatan-keluhan', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'store'])->name('marketing.catatan-keluhan.store');
    Route::get('catatan-keluhan/{id}', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'show'])->name('marketing.catatan-keluhan.show');
    Route::put('catatan-keluhan/{id}', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'update'])->name('marketing.catatan-keluhan.update');
    Route::delete('catatan-keluhan/{id}', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'destroy'])->name('marketing.catatan-keluhan.destroy');
    Route::get('catatan-keluhan/{id}/print', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'print'])->name('marketing.catatan-keluhan.print');
    // AJAX pasien search for select2
    Route::get('catatan-keluhan-pasien-search', [\App\Http\Controllers\Marketing\CatatanKeluhanController::class, 'pasienSearch'])->name('marketing.catatan-keluhan.pasien-search');

    // Follow Up Customer routes
    Route::get('followup/pasien-search', [\App\Http\Controllers\Marketing\FollowUpController::class, 'pasienSearch'])->name('marketing.followup.pasien-search');
    // Perlu Follow Up: pasien suggested from visit data (before followup/{id})
    Route::get('followup/saran', [\App\Http\Controllers\Marketing\FollowUpController::class, 'saran'])->name('marketing.followup.saran');
    Route::get('followup/saran-count', [\App\Http\Controllers\Marketing\FollowUpController::class, 'saranCount'])->name('marketing.followup.saran-count');
    Route::get('followup', [\App\Http\Controllers\Marketing\FollowUpController::class, 'index'])->name('marketing.followup.index');
    Route::post('followup', [\App\Http\Controllers\Marketing\FollowUpController::class, 'store'])->name('marketing.followup.store');
    Route::get('followup/count-today', [\App\Http\Controllers\Marketing\FollowUpController::class, 'countToday'])->name('marketing.followup.count-today');
    Route::get('followup/{id}', [\App\Http\Controllers\Marketing\FollowUpController::class, 'show'])->name('marketing.followup.show');
    Route::put('followup/{id}', [\App\Http\Controllers\Marketing\FollowUpController::class, 'update'])->name('marketing.followup.update');
    Route::patch('followup/{id}/respon', [\App\Http\Controllers\Marketing\FollowUpController::class, 'updateRespon'])->name('marketing.followup.update-respon');
    Route::delete('followup/{id}', [\App\Http\Controllers\Marketing\FollowUpController::class, 'destroy'])->name('marketing.followup.destroy');
    // Route::get('followup/count-today', [\App\Http\Controllers\Marketing\FollowUpController::class, 'countToday'])->name('marketing.followup.count-today');
    // AJAX: Riwayat RM by pasien
    Route::get('pasien/{pasien}/riwayat-rm', [\App\Http\Controllers\Marketing\MarketingController::class, 'riwayatRM']);

    // Content Briefs - store via AJAX from modal
    Route::post('content-brief', [\App\Http\Controllers\Marketing\ContentBriefController::class, 'store'])->name('marketing.content-brief.store');
    Route::get('content-brief/by-plan/{id}', [\App\Http\Controllers\Marketing\ContentBriefController::class, 'latestByPlan'])->name('marketing.content-brief.latest-by-plan');
    
    // Kunjungan Marketing CRUD
    Route::get('/kunjungan', [\App\Http\Controllers\Marketing\KunjunganMarketingController::class, 'index'])->name('marketing.kunjungan.index');
    Route::get('/kunjungan/data', [\App\Http\Controllers\Marketing\KunjunganMarketingController::class, 'data'])->name('marketing.kunjungan.data');
    Route::post('/kunjungan', [\App\Http\Controllers\Marketing\KunjunganMarketingController::class, 'store'])->name('marketing.kunjungan.store');
    Route::get('/kunjungan/{id}', [\App\Http\Controllers\Marketing\KunjunganMarketingController::class, 'show'])->name('marketing.kunjungan.show');
    Route::put('/kunjungan/{id}', [\App\Http\Controllers\Marketing\KunjunganMarketingController::class, 'update'])->name('marketing.kunjungan.update');
    Route::delete('/kunjungan/{id}', [\App\Http\Controllers\Marketing\KunjunganMarketingController::class, 'destroy'])->name('marketing.kunjungan.destroy');
    
    // Promo management (Marketing)
    Route::get('/promo', [PromoController::class, 'index'])->name('marketing.promo.index');
    Route::get('/promo/data', [PromoController::class, 'data'])->name('marketing.promo.data');
    Route::get('/promo/check-item-conflict', [PromoController::class, 'checkItemConflict'])->name('marketing.promo.check-item-conflict');
    Route::post('/promo', [PromoController::class, 'store'])->name('marketing.promo.store');
    Route::get('/promo/{promo}', [PromoController::class, 'show']);
    Route::put('/promo/{promo}', [PromoController::class, 'update'])->name('marketing.promo.update');
    Route::delete('/promo/{promo}', [PromoController::class, 'destroy'])->name('marketing.promo.destroy');
});


Route::prefix('workdoc/insiden')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')->group(function () {

    Route::get('laporan_insiden/division-select2', [LaporanInsidenController::class, 'divisionSelect2'])->name('insiden.laporan_insiden.division-select2');
    Route::get('laporan_insiden', [LaporanInsidenController::class, 'index'])->name('insiden.laporan_insiden.index');
    Route::get('laporan_insiden/data', [LaporanInsidenController::class, 'data'])->name('insiden.laporan_insiden.data');
    Route::get('laporan_insiden/create', [LaporanInsidenController::class, 'create'])->name('insiden.laporan_insiden.create');
    Route::post('laporan_insiden', [LaporanInsidenController::class, 'upsert'])->name('insiden.laporan_insiden.store');
    Route::get('laporan_insiden/{id}/edit', [LaporanInsidenController::class, 'edit'])->name('insiden.laporan_insiden.edit');
    Route::put('laporan_insiden/{id}', [LaporanInsidenController::class, 'upsert'])->name('insiden.laporan_insiden.update');
    // AJAX pasien search for Select2
    Route::get('laporan_insiden/pasien-search', [LaporanInsidenController::class, 'searchPasien'])->name('insiden.laporan_insiden.pasien-search');
    Route::delete('laporan_insiden/{id}', [LaporanInsidenController::class, 'destroy'])->name('insiden.laporan_insiden.destroy');
    Route::post('laporan_insiden/{id}/diterima', [LaporanInsidenController::class, 'diterima'])->name('insiden.laporan_insiden.diterima');
});
// (moved) HRD Libur capacity check route is defined under the HRD libur group below
Route::prefix('indicator')->name('indicator.')->middleware(['auth', 'role:Employee|Manager|Hrd|Ceo|Head Manager|Admin'])->group(function () {
    Route::get('/', [IndicatorController::class, 'index'])->name('index');
    Route::get('/meta', [IndicatorController::class, 'meta'])->name('meta');

    Route::get('/categories/data', [IndicatorController::class, 'categoryData'])->name('categories.data');
    Route::get('/categories/total', [IndicatorController::class, 'categoryTotal'])->name('categories.total');
    Route::post('/categories', [IndicatorController::class, 'storeCategory'])->name('categories.store');
    Route::get('/categories/{category}', [IndicatorController::class, 'showCategory'])->name('categories.show');
    Route::get('/categories/{category}/shared-indicators', [IndicatorController::class, 'sharedIndicators'])->name('categories.shared-indicators');
    Route::post('/categories/{category}/shared-indicators', [IndicatorController::class, 'sharedIndicatorsSave'])->name('categories.shared-indicators.save');
    Route::put('/categories/{category}', [IndicatorController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [IndicatorController::class, 'destroyCategory'])->name('categories.destroy');

    Route::get('/indicators/data', [IndicatorController::class, 'indicatorData'])->name('indicators.data');
    Route::get('/indicators/reset-preview', [IndicatorController::class, 'resetIndicatorsPreview'])->middleware('role:Hrd|Admin')->name('indicators.reset-preview');
    Route::post('/indicators/reset', [IndicatorController::class, 'resetIndicators'])->middleware('role:Hrd|Admin')->name('indicators.reset');
    Route::post('/indicators', [IndicatorController::class, 'storeIndicator'])->name('indicators.store');
    Route::get('/indicators/{indicator}', [IndicatorController::class, 'showIndicator'])->name('indicators.show');
    Route::put('/indicators/{indicator}', [IndicatorController::class, 'updateIndicator'])->name('indicators.update');
    Route::delete('/indicators/{indicator}', [IndicatorController::class, 'destroyIndicator'])->name('indicators.destroy');
    Route::get('/positions/{position}/editor', [IndicatorController::class, 'positionEditor'])->name('positions.editor');
    Route::get('/positions/{position}/mappings', [IndicatorController::class, 'positionMappings'])->name('positions.mappings');
    Route::post('/positions/{position}/mappings', [IndicatorController::class, 'positionMappingsUpdate'])->name('positions.mappings.update');
    Route::post('/positions/{position}/mappings/bulk', [IndicatorController::class, 'positionMappingsBulkUpdate'])->name('positions.mappings.bulk-update');
    Route::post('/positions/{position}/indicators', [IndicatorController::class, 'positionIndicatorsSave'])->name('positions.indicators.save');
    Route::get('/positions/data', [IndicatorController::class, 'positionData'])->name('positions.data');
    Route::post('/import/preview', [IndicatorController::class, 'importPreview'])->name('import.preview');
    Route::post('/import/commit', [IndicatorController::class, 'importCommit'])->name('import.commit');
});

// KPI Periods
Route::prefix('kpi/periods')->name('kpi.periods.')->middleware(['auth', 'role:Employee|Manager|Hrd|Ceo|Head Manager|Admin'])->group(function () {
    Route::get('/', [KpiPeriodController::class, 'index'])->name('index');
    Route::get('/data', [KpiPeriodController::class, 'data'])->name('data');
    Route::get('/{period}', [KpiPeriodController::class, 'show'])->name('show');
    Route::post('/', [KpiPeriodController::class, 'store'])->name('store');
    Route::put('/{period}', [KpiPeriodController::class, 'update'])->name('update');
    Route::delete('/{period}', [KpiPeriodController::class, 'destroy'])->name('destroy');
    Route::get('/{period}/start/preview', [KpiPeriodController::class, 'previewStart'])->name('start.preview');
    Route::get('/{period}/details', [KpiPeriodController::class, 'details'])->name('details');
    Route::post('/{period}/start', [KpiPeriodController::class, 'startAssessment'])->name('start');
    Route::post('/{period}/sync', [KpiPeriodController::class, 'syncAssessment'])->name('sync');
    Route::post('/{period}/open', [KpiPeriodController::class, 'openPeriod'])->name('open');
    Route::post('/{period}/close', [KpiPeriodController::class, 'closePeriod'])->name('close');
});

// My evaluatees - list pending assessments for logged-in employee
Route::get('/kpi/evaluatees', [\App\Http\Controllers\KPI\EvaluateeController::class, 'index'])
    ->name('kpi.evaluatees.index')
    ->middleware(['auth']);
Route::get('/kpi/evaluatees/data', [\App\Http\Controllers\KPI\EvaluateeController::class, 'data'])
    ->name('kpi.evaluatees.data')
    ->middleware(['auth']);

// KPI assessments (KPI module) - fill and submit routes (used by Evaluatees modal)
Route::get('/kpi/assessments/{assessment}', [\App\Http\Controllers\KPI\KpiAssessmentController::class, 'fill'])
    ->name('kpi.kpi_assessments.fill')
    ->middleware(['auth']);
Route::post('/kpi/assessments/{assessment}/submit', [\App\Http\Controllers\KPI\KpiAssessmentController::class, 'submit'])
    ->name('kpi.kpi_assessments.submit')
    ->middleware(['auth']);
Route::post('/kpi/assessments/{assessment}/apply-siblings', [\App\Http\Controllers\KPI\KpiAssessmentController::class, 'applyToSiblings'])
    ->name('kpi.kpi_assessments.apply_siblings')
    ->middleware(['auth']);

Route::prefix('admin')->middleware(['auth', 'role:Admin'])->group(function () {
// Route::prefix('admin')->group(
    // function () {
        //User Management
        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/create', fn () => redirect()->route('admin.users.index'));
        Route::get('/users/{id}/edit', fn () => redirect()->route('admin.users.index'));
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id')->name('admin.users.show');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('admin.users.update');
        Route::post('/users/{id}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle_active');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('admin.users.destroy');

        // ICD10 management
        Route::get('/icd10', [\App\Http\Controllers\Admin\Icd10Controller::class, 'index'])->name('admin.icd10.index');
        Route::post('/icd10', [\App\Http\Controllers\Admin\Icd10Controller::class, 'store'])->name('admin.icd10.store');
        Route::get('/icd10/{id}', [\App\Http\Controllers\Admin\Icd10Controller::class, 'show'])->name('admin.icd10.show');
        Route::put('/icd10/{id}', [\App\Http\Controllers\Admin\Icd10Controller::class, 'update'])->name('admin.icd10.update');
        Route::delete('/icd10/{id}', [\App\Http\Controllers\Admin\Icd10Controller::class, 'destroy'])->name('admin.icd10.destroy');

        // Klinik settings
        Route::get('/klinik-settings', [\App\Http\Controllers\Admin\KlinikSettingController::class, 'index'])->name('admin.klinik_settings.index');
        Route::post('/klinik-settings', [\App\Http\Controllers\Admin\KlinikSettingController::class, 'store'])->name('admin.klinik_settings.store');
        Route::get('/klinik-settings/{id}', [\App\Http\Controllers\Admin\KlinikSettingController::class, 'show'])->name('admin.klinik_settings.show');
        Route::put('/klinik-settings/{id}', [\App\Http\Controllers\Admin\KlinikSettingController::class, 'update'])->name('admin.klinik_settings.update');
        Route::delete('/klinik-settings/{id}', [\App\Http\Controllers\Admin\KlinikSettingController::class, 'destroy'])->name('admin.klinik_settings.destroy');

        // Kop & Logo of the PDFs (per klinik, perusahaan, lab)
        Route::get('/pdf-kop', [\App\Http\Controllers\Admin\PdfKopController::class, 'show'])->name('admin.pdf_kop.show');
        Route::post('/pdf-kop/upload', [\App\Http\Controllers\Admin\PdfKopController::class, 'upload'])->name('admin.pdf_kop.upload');
        Route::post('/pdf-kop/hapus', [\App\Http\Controllers\Admin\PdfKopController::class, 'hapus'])->name('admin.pdf_kop.hapus');
        Route::post('/pdf-kop/teks', [\App\Http\Controllers\Admin\PdfKopController::class, 'teks'])->name('admin.pdf_kop.teks');
        Route::get('/pdf-kop/contoh', [\App\Http\Controllers\Admin\PdfKopController::class, 'contoh'])->name('admin.pdf_kop.contoh');
        Route::get('/pdf-kop/template/{jenis}', [\App\Http\Controllers\Admin\PdfKopController::class, 'template'])->name('admin.pdf_kop.template');

        // Referral Marketing: which visit referrals count as Marketing & Sales (dashboard widget)
        Route::get('/referral-marketing', [\App\Http\Controllers\Admin\ReferralMappingController::class, 'index'])->name('admin.referral_mapping.index');
        Route::post('/referral-marketing', [\App\Http\Controllers\Admin\ReferralMappingController::class, 'update'])->name('admin.referral_mapping.update');

        // Akses Mutasi Stok: who may request / approve Penyesuaian Stok and Transfer Antar Gudang, per role per gudang
        Route::get('/akses-mutasi-stok', [\App\Http\Controllers\Admin\MutasiAksesController::class, 'index'])->name('admin.mutasi_akses.index');
        Route::post('/akses-mutasi-stok', [\App\Http\Controllers\Admin\MutasiAksesController::class, 'update'])->name('admin.mutasi_akses.update');

        // Obat & Gudang Mapping (CRUD endpoints remain under erm.obat-mapping.* / erm.gudang-mapping.*)
        Route::get('/obat-gudang-mapping', [\App\Http\Controllers\Admin\ObatGudangMappingController::class, 'index'])->name('admin.obat_gudang_mapping.index');

        //Role Management
        Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('admin.roles.destroy');
            // Admin dashboard
            Route::get('/', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index'])->name('admin.dashboard');
            // Activity data for dashboard chart
            Route::get('/activity-data', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'activityData'])->name('admin.activity.data');
    });

// Get Master Data
Route::get('/get-provinces', [AddressController::class, 'getProvinces']);
Route::get('/get-regencies/{province_id}', [AddressController::class, 'getRegencies']);
Route::get('/get-districts/{regency_id}', [AddressController::class, 'getDistricts']);
Route::get('/get-villages/{district_id}', [AddressController::class, 'getVillages']);
Route::get('/search-villages', [AddressController::class, 'searchVillages']);
Route::get('/address-form', [AddressController::class, 'index']);
Route::get('/icd10/search', [Icd10Controller::class, 'search'])->name('icd10.search');
// IC Pendaftaran (signature -> generate PDF)
Route::post('/erm/ic-pendaftaran/store', [IcPendaftaranController::class, 'store'])->name('erm.ic_pendaftaran.store');
// Batch check and PDF render for IC
Route::post('/erm/ic-pendaftaran/check', [IcPendaftaranController::class, 'check'])->name('erm.ic_pendaftaran.check');
Route::get('/erm/ic-pendaftaran/{pasien}/pdf', [IcPendaftaranController::class, 'pdf'])->name('erm.ic_pendaftaran.pdf');
Route::get('/obat/search', [ObatController::class, 'search'])->name('obat.search');
// Obat with kandungan in common with a chosen obat (E-Resep recommendations)
Route::get('/obat/alternatif', [ObatController::class, 'alternatif'])->name('obat.alternatif');
// Stok of obat in the gudangs other than the resep gudang (E-Resep "+N gudang lain")
Route::get('/obat/stok-gudang-lain', [ObatController::class, 'stokGudangLain'])->name('obat.stok-gudang-lain');
// Import CSV to update obat by ID (handled inside ERM route group)
Route::get('/wadah/search', [EresepController::class, 'search'])->name('wadah.search');
Route::get('/keluhan-utama/search', [KeluhanUtamaController::class, 'search'])->name('keluhan-utama.search');
Route::get('/get-dokters/{klinik_id}', [VisitationController::class, 'getDoktersByKlinik'])->name('erm.get-dokters');
// AJAX: list of users with role Beautician for print selection
Route::get('/erm/beauticians', function() {
    try {
        $users = \App\Models\User::whereHas('roles', function($q){ $q->where('name', 'Beautician'); })->select('id','name')->orderBy('name')->get();
        return response()->json(['success' => true, 'data' => $users]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'data' => []]);
    }
});
Route::get('/get-apotekers', [EresepController::class, 'getApotekers'])->name('erm.get-apotekers');
Route::get('/tindakan/search', [App\Http\Controllers\Marketing\TindakanController::class, 'searchTindakan'])->name('marketing.tindakan.search');
Route::get('/generate-missing-resep-details', [App\Http\Controllers\ERM\VisitationController::class, 'generateMissingResepDetails']);


Route::get('/erm/dashboard/most-frequent-patient', [\App\Http\Controllers\ERMDashboardAjaxController::class, 'mostFrequentPatient'])->name('erm.dashboard.most-frequent-patient');

// AJAX route for visitation count (dashboard box)
Route::get('/erm/dashboard/visitation-count', [App\Http\Controllers\ERMDashboardController::class, 'visitationCount'])->name('erm.dashboard.visitation-count');

// AJAX route for visitation detail modal
Route::get('/erm/dashboard/visitation-detail', [App\Http\Controllers\ERMDashboardController::class, 'visitationDetail'])->name('erm.dashboard.visitation-detail');
Route::get('/labtest/search', [\App\Http\Controllers\ERM\LabTestController::class, 'search'])->name('labtest.search');
Route::get('/konsultasi/search', [\App\Http\Controllers\ERM\KonsultasiController::class, 'search'])->name('konsultasi.search');
// Hasil Skincheck - standalone upload endpoint (store image + decoded url)
Route::post('/erm/hasil-skincheck', [\App\Http\Controllers\ERM\HasilSkincheckController::class, 'store'])->name('erm.hasil_skincheck.store');
// Decode-only endpoint: accepts image, attempts server-side decode, returns decoded_text/url (no DB save)
Route::post('/erm/hasil-skincheck/decode', [\App\Http\Controllers\ERM\HasilSkincheckController::class, 'decode'])->name('erm.hasil_skincheck.decode');
// Riwayat (pasien) - return last records as JSON for AJAX DataTable
Route::get('/erm/hasil-skincheck/riwayat', [\App\Http\Controllers\ERM\HasilSkincheckController::class, 'riwayat'])->name('erm.hasil_skincheck.riwayat');

// ===================== MASTER LAB TEST & KATEGORI (AJAX CRUD) =====================
// Dedicated group restricted to Lab & Admin roles only
Route::prefix('erm')->middleware('role:Lab|Admin')->group(function () {
    // Index page (single page containing both tables & modals)
    Route::get('/master-lab', [\App\Http\Controllers\ERM\LabTestController::class, 'index'])->name('erm.labtests.master');

    // Data endpoints for DataTables
    Route::get('/lab-tests/data', [\App\Http\Controllers\ERM\LabTestController::class, 'data'])->name('erm.labtests.data');
    Route::get('/lab-tests/list', [\App\Http\Controllers\ERM\LabTestController::class, 'list'])->name('erm.labtests.list');
    Route::get('/lab-kategories/data', [\App\Http\Controllers\ERM\LabKategoriController::class, 'data'])->name('erm.labkategories.data');
    Route::get('/lab-pakets/data', [LabPaketController::class, 'data'])->name('erm.labpakets.data');
    // Export master lab tests to Excel
    Route::get('/lab-tests/export', [\App\Http\Controllers\ERM\LabTestController::class, 'export'])->name('erm.labtests.export');

    // Lab Kategori CRUD
    Route::post('/lab-kategories', [\App\Http\Controllers\ERM\LabKategoriController::class, 'store'])->name('erm.labkategories.store');
    Route::put('/lab-kategories/{id}', [\App\Http\Controllers\ERM\LabKategoriController::class, 'update'])->name('erm.labkategories.update');
    Route::delete('/lab-kategories/{id}', [\App\Http\Controllers\ERM\LabKategoriController::class, 'destroy'])->name('erm.labkategories.destroy');

    // Lab Test CRUD
    // Show single lab test (used by edit modal)
    Route::get('/lab-tests/{id}', [\App\Http\Controllers\ERM\LabTestController::class, 'show'])->name('erm.labtests.show');
    Route::post('/lab-tests', [\App\Http\Controllers\ERM\LabTestController::class, 'store'])->name('erm.labtests.store');
    Route::put('/lab-tests/{id}', [\App\Http\Controllers\ERM\LabTestController::class, 'update'])->name('erm.labtests.update');
    Route::delete('/lab-tests/{id}', [\App\Http\Controllers\ERM\LabTestController::class, 'destroy'])->name('erm.labtests.destroy');
    Route::get('/lab-pakets/{id}', [LabPaketController::class, 'show'])->name('erm.labpakets.show');
    Route::post('/lab-pakets', [LabPaketController::class, 'store'])->name('erm.labpakets.store');
    Route::put('/lab-pakets/{id}', [LabPaketController::class, 'update'])->name('erm.labpakets.update');
    Route::delete('/lab-pakets/{id}', [LabPaketController::class, 'destroy'])->name('erm.labpakets.destroy');
    // Toggle availability
    Route::post('/lab-tests/{id}/toggle-availability', [\App\Http\Controllers\ERM\LabTestController::class, 'toggleAvailability'])->name('erm.labtests.toggle_availability');
});
// ================================================================================

// AJAX route for riwayat tindakan detail modal (obat substitution)
Route::get('/erm/riwayat-tindakan/{id}/detail', [App\Http\Controllers\ERM\TindakanController::class, 'getRiwayatDetail']);
// AJAX: get batch list for a stok opname item (shows batch, stok, expiration)
Route::get('/erm/stokopname-item/{itemId}/batches', [\App\Http\Controllers\ERM\StokOpnameController::class, 'getItemBatches'])->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab'])->name('erm.stokopname.item.batches');
// POST route for saving substituted obat
Route::post('/erm/riwayat-tindakan/{id}/obat', [App\Http\Controllers\ERM\TindakanController::class, 'updateRiwayatObat']);

// AJAX: Get ruangan by gedung for filter (move to RuanganController for consistency)
Route::get('/inventory/ruangan/by-gedung/{gedungId}', [App\Http\Controllers\Inventory\RuanganController::class, 'getRuanganByGedung']);

Route::get('/api/hrd/employees', [App\Http\Controllers\HRD\EmployeeController::class, 'searchForSelect2'])->middleware('auth');

// Select2 AJAX for pemasok

// Select2 AJAX for pemasok
Route::get('/get-pemasok-select2', [\App\Http\Controllers\ERM\FakturBeliController::class, 'getPemasokSelect2'])->name('get-pemasok-select2')->middleware(['auth', 'role:Admin|Farmasi']);
// Select2 AJAX for obat
Route::get('/get-obat-select2', [\App\Http\Controllers\ERM\FakturBeliController::class, 'getObatSelect2'])->name('get-obat-select2')->middleware(['auth', 'role:Admin|Farmasi']);
// Select2 AJAX for gudang
Route::get('/get-gudang-select2', [\App\Http\Controllers\ERM\FakturBeliController::class, 'getGudangSelect2'])->name('get-gudang-select2')->middleware(['auth', 'role:Admin|Farmasi']);
    // AJAX spesialisasi select2
    Route::get('/erm/spesialisasi-select2', [\App\Http\Controllers\Insiden\LaporanInsidenController::class, 'spesialisasiSelect2'])->name('erm.spesialisasi.select2');
    // AJAX division select2 (unit penyebab)
    Route::get('/erm/division-select2', [\App\Http\Controllers\Insiden\LaporanInsidenController::class, 'divisionSelect2'])->name('erm.division.select2');

    // Payroll Master Routes
Route::prefix('hrd/payroll/master')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/gajipokok', [App\Http\Controllers\HRD\PayrollMasterController::class, 'datatableGajiPokok']);
    Route::post('/gajipokok', [App\Http\Controllers\HRD\PayrollMasterController::class, 'storeGajiPokok']);
    Route::put('/gajipokok/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'updateGajiPokok']);
    Route::delete('/gajipokok/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'destroyGajiPokok']);

    Route::get('/tunjangan-jabatan', [App\Http\Controllers\HRD\PayrollMasterController::class, 'datatableTunjanganJabatan']);
    Route::post('/tunjangan-jabatan', [App\Http\Controllers\HRD\PayrollMasterController::class, 'storeTunjanganJabatan']);
    Route::put('/tunjangan-jabatan/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'updateTunjanganJabatan']);
    Route::delete('/tunjangan-jabatan/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'destroyTunjanganJabatan']);

    Route::get('/tunjangan-lain', [App\Http\Controllers\HRD\PayrollMasterController::class, 'datatableTunjanganLain']);
    Route::post('/tunjangan-lain', [App\Http\Controllers\HRD\PayrollMasterController::class, 'storeTunjanganLain']);
    Route::put('/tunjangan-lain/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'updateTunjanganLain']);
    Route::delete('/tunjangan-lain/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'destroyTunjanganLain']);

    Route::get('/benefit', [App\Http\Controllers\HRD\PayrollMasterController::class, 'datatableBenefit']);
    Route::post('/benefit', [App\Http\Controllers\HRD\PayrollMasterController::class, 'storeBenefit']);
    Route::put('/benefit/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'updateBenefit']);
    Route::delete('/benefit/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'destroyBenefit']);

    Route::get('/potongan', [App\Http\Controllers\HRD\PayrollMasterController::class, 'datatablePotongan']);
    Route::post('/potongan', [App\Http\Controllers\HRD\PayrollMasterController::class, 'storePotongan']);
    Route::put('/potongan/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'updatePotongan']);
    Route::delete('/potongan/{id}', [App\Http\Controllers\HRD\PayrollMasterController::class, 'destroyPotongan']);

    Route::get('/', [App\Http\Controllers\HRD\PayrollMasterController::class, 'index'])->name('hrd.payroll.master.index');
});

// Payroll Insentif Omset Routes
Route::prefix('hrd/payroll/insentif-omset')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/', [App\Http\Controllers\HRD\PrInsentifOmsetController::class, 'index'])->name('hrd.payroll.insentif_omset.index');
    Route::get('/data', [App\Http\Controllers\HRD\PrInsentifOmsetController::class, 'data'])->name('hrd.payroll.insentif_omset.data');
    Route::post('/', [App\Http\Controllers\HRD\PrInsentifOmsetController::class, 'store'])->name('hrd.payroll.insentif_omset.store');
    Route::put('/{id}', [App\Http\Controllers\HRD\PrInsentifOmsetController::class, 'update'])->name('hrd.payroll.insentif_omset.update');
    Route::delete('/{id}', [App\Http\Controllers\HRD\PrInsentifOmsetController::class, 'destroy'])->name('hrd.payroll.insentif_omset.destroy');
});

// Payroll KPI Routes
Route::prefix('hrd/payroll/kpi')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/', [App\Http\Controllers\HRD\PrKpiController::class, 'index'])->name('hrd.payroll.kpi.index');
    Route::get('/data', [App\Http\Controllers\HRD\PrKpiController::class, 'data'])->name('hrd.payroll.kpi.data');
    Route::post('/', [App\Http\Controllers\HRD\PrKpiController::class, 'store'])->name('hrd.payroll.kpi.store');
    Route::put('/{id}', [App\Http\Controllers\HRD\PrKpiController::class, 'update'])->name('hrd.payroll.kpi.update');
    Route::delete('/{id}', [App\Http\Controllers\HRD\PrKpiController::class, 'destroy'])->name('hrd.payroll.kpi.destroy');
});

// Add personal slip gaji route before the admin routes
Route::match(['get', 'post'], 'hrd/payroll/slip-gaji/my-slip', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'mySlip'])
    ->middleware(['auth'])
    ->name('hrd.payroll.slip_gaji.my_slip');

Route::get('hrd/payroll/slip-gaji/download/{id}', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'downloadSlip'])
    ->middleware(['auth'])
    ->name('hrd.payroll.slip_gaji.download');

// Serve jasmed file (secure)
Route::get('hrd/payroll/slip-gaji/jasmed/{id}', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'serveJasmed'])
    ->middleware(['auth'])
    ->name('hrd.payroll.slip_gaji.jasmed');

// Employee slip history page & data (after password verification user will be redirected here)
Route::get('hrd/payroll/slip-gaji/history', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'historyPage'])
    ->middleware(['auth'])
    ->name('hrd.payroll.slip_gaji.history');

Route::get('hrd/payroll/slip-gaji/history/data', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'historyData'])
    ->middleware(['auth'])
    ->name('hrd.payroll.slip_gaji.history.data');

// Payroll Slip Gaji Routes (admin only; employees use my-slip / history / download above)
Route::prefix('hrd/payroll/slip-gaji')->middleware(['auth', 'role:Manager|Head Manager|Hrd|Admin|Ceo'])->group(function () {
    Route::get('/', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'index'])->name('hrd.payroll.slip_gaji.index');
    Route::get('/data', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'data'])->name('hrd.payroll.slip_gaji.data');
    Route::get('/detail/{id}', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'detail'])->name('hrd.payroll.slip_gaji.detail');
    Route::put('/status/{id}', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'changeStatus'])->name('hrd.payroll.slip_gaji.status');
    Route::post('/update/{id}', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'update'])->name('hrd.payroll.slip_gaji.update');
    Route::post('/bulk-status', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'bulkStatus'])
        ->middleware(['role:Hrd|Admin|Manager|Head Manager|Ceo'])
        ->name('hrd.payroll.slip_gaji.bulk_status');
    Route::post('/sync', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'sync'])->name('hrd.payroll.slip_gaji.sync');
    Route::get('/export', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'export'])->name('hrd.payroll.slip_gaji.export');
    Route::get('/print/{id}', [\App\Http\Controllers\HRD\PrSlipGajiController::class, 'print']);
});

// Omset Bulanan, Buat Slip, KPI tools for Slip Gaji (payroll operators only)
Route::middleware(['auth', 'role:Hrd|Admin|Manager'])->group(function () {
    Route::get('hrd/payroll/slip-gaji/omset-bulanan', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'getOmsetInputs']);
    Route::post('hrd/payroll/slip-gaji/omset-bulanan', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'storeOmsetBulanan']);
    Route::get('hrd/payroll/slip-gaji/omset-bulanan-total', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'getTotal']);
    Route::post('hrd/payroll/slip-gaji/store-all', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'storeAll']);

    // KPI summary route
    Route::get('hrd/payroll/slip-gaji/kpi-summary', [\App\Http\Controllers\HRD\PrSlipGajiController::class, 'getKpiSummary']);
    // Generate Uang KPI for all employees in selected month
    Route::post('hrd/payroll/slip-gaji/generate-uang-kpi', [App\Http\Controllers\HRD\PrSlipGajiController::class, 'generateUangKpi'])->name('hrd.payroll.slip_gaji.generate_uang_kpi');
    // KPI simulation preview route for HRD
    Route::post('/hrd/payroll/slip_gaji/simulate-kpi', [\App\Http\Controllers\HRD\PrSlipGajiController::class, 'simulateKpiPreview'])->name('hrd.payroll.slip_gaji.simulate_kpi');
});
// Public (auth) endpoint for Farmasi clients to poll finance notifications
Route::get('/finance/get-notif', [App\Http\Controllers\Finance\BillingController::class, 'getNotif'])->middleware('auth');
// Finance notifications endpoints (used by Finance UI to show old notifications)
Route::get('/finance/notifications/old', [\App\Http\Controllers\ERM\NotificationController::class, 'oldNotifications'])->middleware('auth')->name('finance.notifications.old');
Route::post('/finance/notifications/{id}/mark-read', [\App\Http\Controllers\ERM\NotificationController::class, 'markAsRead'])->middleware('auth')->name('finance.notifications.markread');
// Dokter's own slip history (password-verified via my-slip; must be registered before the /{id} admin routes)
Route::prefix('hrd/payroll/slip-gaji-dokter/my')->middleware(['auth'])->group(function () {
    Route::get('/', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'myHistoryPage'])->name('hrd.payroll.slip_gaji_dokter.my');
    Route::get('/data', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'myHistoryData'])->name('hrd.payroll.slip_gaji_dokter.my.data');
    Route::get('/download/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'myDownload'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.my.download');
});

// Payroll Slip Gaji Dokter (standalone slips for Dokter)
Route::prefix('hrd/payroll/slip-gaji-dokter')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'index'])->name('hrd.payroll.slip_gaji_dokter.index');
    Route::get('/data', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'data'])->name('hrd.payroll.slip_gaji_dokter.data');
    Route::get('/export', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'export'])->name('hrd.payroll.slip_gaji_dokter.export');
    Route::post('/store', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'store'])->name('hrd.payroll.slip_gaji_dokter.store');
    // Approval flow: draft/rejected -> submitted (HRD), submitted -> approved/rejected (CEO), approved -> paid (HRD), paid -> draft (Admin "Unpaid")
    Route::post('/status/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'changeStatus'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.status');
    Route::post('/bulk-submit', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'bulkSubmit'])->name('hrd.payroll.slip_gaji_dokter.bulk_submit');
    Route::get('/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'show'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.show');
    Route::post('/update/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'update'])->name('hrd.payroll.slip_gaji_dokter.update');
    Route::delete('/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'destroy'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.destroy');
    Route::get('/print/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'print'])->name('hrd.payroll.slip_gaji_dokter.print');
    // AJAX: get dokter info (klinik) to adjust form fields in create/edit modal
    Route::get('/dokter/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'dokterInfo']);
    // Serve lampiran (jasmed) through auth instead of a public /storage link
    Route::get('/jasmed/{id}', [\App\Http\Controllers\HRD\PrSlipGajiDokterController::class, 'serveJasmed'])->name('hrd.payroll.slip_gaji_dokter.jasmed');
});

// Obat KFA mapping (index + AJAX endpoints)
// Moved under satusehat prefix so URL becomes `/satusehat/obat-kfa`.
Route::prefix('satusehat')->middleware(['auth','role:SatuSehat|Admin'])->group(function () {
    Route::get('/obat-kfa', [\App\Http\Controllers\ERM\ObatKfaController::class, 'index'])->name('erm.obat_kfa.index');
    Route::match(['get','post'], '/obat-kfa/data', [\App\Http\Controllers\ERM\ObatKfaController::class, 'data'])->name('erm.obat_kfa.data');
    Route::post('/obat-kfa', [\App\Http\Controllers\ERM\ObatKfaController::class, 'store'])->name('erm.obat_kfa.store');
});

// Process temuan record (apply to stok gudang)
Route::post('/erm/stokopname-temuan/{id}/process', [\App\Http\Controllers\ERM\StokOpnameController::class, 'processTemuanRecord'])->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab']);
// Bulk process temuan records
Route::post('/erm/stokopname-temuan/bulk-process', [\App\Http\Controllers\ERM\StokOpnameController::class, 'processTemuanBulk'])->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab']);
// Delete temuan record
Route::post('/erm/stokopname-temuan/{id}/delete', [\App\Http\Controllers\ERM\StokOpnameController::class, 'deleteTemuanRecord'])->middleware(['auth', 'role:Admin|Farmasi|Beautician|Lab']);

// Obat Mapping UI (Farmasi/Admin)
Route::prefix('erm')->middleware('role:Farmasi|Admin')->group(function () {
    Route::get('/obat-mapping', [ObatMappingController::class, 'index'])->name('erm.obat-mapping.index');
    Route::get('/obat-mapping/{id}', [ObatMappingController::class, 'show']);
    Route::post('/obat-mapping', [ObatMappingController::class, 'store'])->name('erm.obat-mapping.store');
    Route::put('/obat-mapping/{id}', [ObatMappingController::class, 'update'])->name('erm.obat-mapping.update');
    Route::delete('/obat-mapping/{id}', [ObatMappingController::class, 'destroy'])->name('erm.obat-mapping.destroy');

    // Master Data - Paket Racikan
    Route::get('/master/paket-racikan', [\App\Http\Controllers\ERM\PaketRacikanController::class, 'index'])->name('erm.paket-racikan.index');
    Route::post('/master/paket-racikan', [\App\Http\Controllers\ERM\PaketRacikanController::class, 'store'])->name('erm.paket-racikan.master.store');
    Route::get('/master/paket-racikan/{id}', [\App\Http\Controllers\ERM\PaketRacikanController::class, 'show'])->name('erm.paket-racikan.master.show');
    Route::put('/master/paket-racikan/{id}', [\App\Http\Controllers\ERM\PaketRacikanController::class, 'update'])->name('erm.paket-racikan.master.update');
    Route::post('/master/paket-racikan/{id}/toggle', [\App\Http\Controllers\ERM\PaketRacikanController::class, 'toggle'])->name('erm.paket-racikan.master.toggle');
    Route::delete('/master/paket-racikan/{id}', [\App\Http\Controllers\ERM\PaketRacikanController::class, 'destroy'])->name('erm.paket-racikan.master.destroy');
});

// Workdoc - Surat Keluar
Route::prefix('workdoc')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')->group(function () {
    Route::get('/surat-keluar', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'index'])->name('workdoc.surat-keluar.index');
    Route::get('/surat-keluar/list', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'list'])->name('workdoc.surat-keluar.list');
    // generator route (role-protected) - placed before parameterized routes
    Route::get('/surat-keluar/generate-number', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'generateNumber'])->name('workdoc.surat-keluar.generate_number');
    // jenis surat list for select2 / select
    Route::get('/surat-jenis/list', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'jenisList'])->name('workdoc.surat-jenis.list');
    Route::get('/surat-diajukan-for/list', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'diajukanForList'])->name('workdoc.surat-diajukan-for.list');
    Route::post('/surat-keluar', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'store'])->name('workdoc.surat-keluar.store');
    Route::post('/surat-keluar/{id}/done', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'done'])->name('workdoc.surat-keluar.done');
    Route::get('/surat-keluar/{id}', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'show'])->name('workdoc.surat-keluar.show');
    Route::put('/surat-keluar/{id}', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'update'])->name('workdoc.surat-keluar.update');
    Route::delete('/surat-keluar/{id}', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'destroy'])->name('workdoc.surat-keluar.destroy');
    Route::get('/surat-keluar/{id}/download', [App\Http\Controllers\Workdoc\SuratKeluarController::class, 'download'])->name('workdoc.surat-keluar.download');
});



// Lab config: select active Dokter for Lembar Monitoring (only dokters with Spesialisasi 'Laboratorium')
Route::prefix('erm')->middleware('role:Lab|Admin')->group(function () {
    Route::get('/lab-config', [\App\Http\Controllers\ERM\LabConfigController::class, 'getConfig'])->name('erm.labconfig.get');
    Route::get('/lab-config/dokters', [\App\Http\Controllers\ERM\LabConfigController::class, 'listDokters'])->name('erm.labconfig.dokters');
    Route::post('/lab-config/save', [\App\Http\Controllers\ERM\LabConfigController::class, 'save'])->name('erm.labconfig.save');
});



// ===================== MASTER SATUAN =====================
// Options for satuan stok & dosis obat and sediaan produk R&D (rows store the satuan as text)
Route::prefix('erm/master/satuan')->middleware(['auth', 'role:Admin'])->name('erm.satuan.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ERM\SatuanController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\ERM\SatuanController::class, 'store'])->name('store');
    Route::put('/{satuan}', [\App\Http\Controllers\ERM\SatuanController::class, 'update'])->name('update');
    Route::delete('/{satuan}', [\App\Http\Controllers\ERM\SatuanController::class, 'destroy'])->name('destroy');
});

// Laporan Slimming: own roles (the ERM visit group above leaves out Marketing)
Route::prefix('erm')->middleware('role:' . implode('|', \App\Http\Controllers\ERM\SlimmingController::LAPORAN_ROLES))->group(function () {
    Route::get('/slimming/laporan', [\App\Http\Controllers\ERM\SlimmingController::class, 'laporan'])->name('erm.slimming.laporan');
});
