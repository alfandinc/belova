<?php

use App\Http\Controllers\ERM\NotificationController;
use App\Http\Controllers\FinanceDashboardController;
use App\Http\Controllers\Finance\BillingController;
use App\Http\Controllers\Finance\FinanceAkunController;
use App\Http\Controllers\Finance\FinanceApproverController;
use App\Http\Controllers\Finance\FinanceJurnalController;
use App\Http\Controllers\Finance\FinancePengajuanDanaController;
use App\Http\Controllers\Finance\FinanceRekeningController;
use App\Http\Controllers\Finance\FinanceReportController;
use App\Http\Controllers\Finance\FinanceRevenueTargetController;
use App\Http\Controllers\Finance\FinanceTransactionController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Finance\InvoiceEditController;
use App\Http\Controllers\Finance\KepuasanPasienController;
use App\Http\Controllers\Finance\LayarPelangganController;
use App\Http\Controllers\Finance\MetodeBayarController;
use App\Http\Controllers\Finance\OmsetController;
use App\Http\Controllers\Finance\PiutangController;
use App\Http\Controllers\Finance\ReturPembelianController;
use App\Http\Controllers\LayarPelangganDisplayController;
use Illuminate\Support\Facades\Route;

/*
| Finance: billing, invoice, laporan, pengajuan dana, Layar Pelanggan.
*/

Route::middleware('auth')->group(function () {
    Route::get('/finance', [FinanceDashboardController::class, 'index'])->middleware('role:Kasir|Admin|Finance|Marketing')->name('finance.dashboard');

    // Piutang routes
    Route::middleware(['role:Kasir|Admin|Finance'])->prefix('finance')->group(function () {
        Route::get('piutang', [PiutangController::class, 'index'])->name('finance.piutang.index');
        Route::get('piutang/data', [PiutangController::class, 'data'])->name('finance.piutang.data');
        Route::post('piutang/{id}/receive', [PiutangController::class, 'receivePayment'])->name('finance.piutang.receive');
    });
});

// Layar Pelanggan: tablet facing the patient at the kasir desk. Login-free, the token is the key (CSRF-exempt in bootstrap/app.php).
Route::prefix('layar-pelanggan/{token}')->where(['token' => '[A-Za-z0-9]{20,64}'])->group(function () {
    Route::get('/', [LayarPelangganDisplayController::class, 'show'])->name('layar-pelanggan.display');
    Route::get('/state', [LayarPelangganDisplayController::class, 'state'])->middleware('throttle:layar-pelanggan-state')->name('layar-pelanggan.state');
    Route::post('/survey', [LayarPelangganDisplayController::class, 'survey'])->middleware('throttle:layar-pelanggan-survey')->name('layar-pelanggan.survey');
});

Route::prefix('finance')->group(function () {
    // billing page panel: push the bill / survey to the patient's screen
    Route::middleware('role:Admin|Kasir|Finance')->group(function () {
        Route::get('/layar-pelanggan/kasir-list', [LayarPelangganController::class, 'kasirList'])->name('finance.layar-pelanggan.kasir-list');
        Route::post('/layar-pelanggan/{layar}/push', [LayarPelangganController::class, 'push'])->whereNumber('layar')->name('finance.layar-pelanggan.push');
    });
    // admin: manage the tablets
    Route::middleware('role:Admin')->group(function () {
        Route::get('/layar-pelanggan', [LayarPelangganController::class, 'index'])->name('finance.layar-pelanggan.index');
        Route::post('/layar-pelanggan', [LayarPelangganController::class, 'store'])->name('finance.layar-pelanggan.store');
        Route::put('/layar-pelanggan/{layar}', [LayarPelangganController::class, 'update'])->whereNumber('layar')->name('finance.layar-pelanggan.update');
        Route::post('/layar-pelanggan/{layar}/regenerate', [LayarPelangganController::class, 'regenerateToken'])->whereNumber('layar')->name('finance.layar-pelanggan.regenerate');
        Route::delete('/layar-pelanggan/{layar}', [LayarPelangganController::class, 'destroy'])->whereNumber('layar')->name('finance.layar-pelanggan.destroy');
    });
    // survey report
    Route::middleware('role:Admin|Finance|Kasir|Manager|Head Manager|Ceo|Marketing')->group(function () {
        Route::get('/kepuasan-pasien', [KepuasanPasienController::class, 'index'])->name('finance.kepuasan-pasien.index');
        Route::get('/kepuasan-pasien/summary', [KepuasanPasienController::class, 'summary'])->name('finance.kepuasan-pasien.summary');
        Route::get('/kepuasan-pasien/data', [KepuasanPasienController::class, 'data'])->name('finance.kepuasan-pasien.data');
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
            Route::get('/metode-bayar', [MetodeBayarController::class, 'index'])->name('finance.metode-bayar.index');
            Route::get('/metode-bayar/data', [MetodeBayarController::class, 'data'])->name('finance.metode-bayar.data');
            Route::post('/metode-bayar', [MetodeBayarController::class, 'store'])->name('finance.metode-bayar.store');
            Route::get('/metode-bayar/{metodeBayar}', [MetodeBayarController::class, 'show'])->name('finance.metode-bayar.show');
            Route::put('/metode-bayar/{metodeBayar}', [MetodeBayarController::class, 'update'])->name('finance.metode-bayar.update');
            Route::delete('/metode-bayar/{metodeBayar}', [MetodeBayarController::class, 'destroy'])->name('finance.metode-bayar.destroy');
            Route::get('/jurnal', [FinanceJurnalController::class, 'index'])->name('finance.jurnal.index');
            Route::get('/jurnal/data', [FinanceJurnalController::class, 'data'])->name('finance.jurnal.data');
            Route::post('/jurnal', [FinanceJurnalController::class, 'store'])->name('finance.jurnal.store');
            Route::get('/jurnal/{jurnal}', [FinanceJurnalController::class, 'show'])->name('finance.jurnal.show');
            Route::put('/jurnal/{jurnal}', [FinanceJurnalController::class, 'update'])->name('finance.jurnal.update');
            Route::delete('/jurnal/{jurnal}', [FinanceJurnalController::class, 'destroy'])->name('finance.jurnal.destroy');
            // Old Target Revenue page: targets are now set from Laporan Omset ("Atur Target")
            Route::get('/revenue-targets', [FinanceRevenueTargetController::class, 'legacy'])->name('finance.revenue-targets.index');
        });
    });
    Route::get('/billing/create/{visitation_id}', [BillingController::class, 'create'])->name('finance.billing.create');
    Route::post('/billing/save', [BillingController::class, 'saveBilling'])->name('finance.billing.save');
    // promo code entered in the billing (throttled: codes can't be tried out one by one); before /billing/{id}
    Route::post('/billing/kode-promo', [BillingController::class, 'pakaiKodePromo'])->middleware('throttle:30,1')->name('finance.billing.kode-promo');
    Route::delete('/billing/kode-promo', [BillingController::class, 'lepasKodePromo'])->name('finance.billing.kode-promo.lepas');
    Route::post('/billing/create-invoice', [BillingController::class, 'createInvoice'])->name('finance.billing.createInvoice');
    Route::post('/billing/receive-payment', [BillingController::class, 'receivePayment'])->middleware('role:Admin|Kasir|Finance')->name('finance.billing.receivePayment');

    Route::delete('/billing/{id}', [BillingController::class, 'destroy'])->name('finance.billing.destroy');
    Route::post('/billing/{id}/restore', [BillingController::class, 'restore'])->name('finance.billing.restore');
    Route::delete('/billing/{id}/force', [BillingController::class, 'forceDelete'])->name('finance.billing.forceDelete');
    // Visitation-level bulk actions from index
    Route::post('/billing/visitation/{visitation_id}/trash', [BillingController::class, 'trashByVisitation'])->name('finance.billing.trashByVisitation');
    // Admin: void a processed payment but keep the billing / add forgotten items to a paid invoice
    Route::post('/billing/visitation/{visitation_id}/batal-bayar', [BillingController::class, 'batalBayarByVisitation'])->name('finance.billing.batalBayar');
    // Asked right before a payment: resep / rekam medis / biaya konsultasi that are still missing
    Route::get('/billing/visitation/{visitation_id}/cek-layanan', [BillingController::class, 'cekLayanan'])->name('finance.billing.cekLayanan');
    Route::get('/billing/visitation/{visitation_id}/tambah-item', [BillingController::class, 'tambahItemInfo'])->name('finance.billing.tambahItemInfo');
    Route::post('/billing/visitation/{visitation_id}/tambah-item', [BillingController::class, 'tambahItemSetelahLunas'])->name('finance.billing.tambahItem');
    Route::post('/billing/visitation/{visitation_id}/restore', [BillingController::class, 'restoreByVisitation'])->name('finance.billing.restoreByVisitation');
    Route::delete('/billing/visitation/{visitation_id}/force', [BillingController::class, 'forceDeleteByVisitation'])->name('finance.billing.forceDeleteByVisitation');
    Route::get('/billing/data', [BillingController::class, 'getVisitationsData'])->name('finance.billing.data');
    Route::get('/billing/tab-counts', [BillingController::class, 'getBillingTabCounts'])->name('finance.billing.tab-counts');
    // Billing -> Send notification to Farmasi
    Route::post('/send-notif-farmasi', [BillingController::class, 'sendNotifToFarmasi'])->middleware('auth');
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
    Route::get('/invoice', [InvoiceController::class, 'index'])->middleware('role:Admin|Kasir|Finance|Farmasi')->name('finance.invoice.index');
    Route::get('/invoice/{id}', [InvoiceController::class, 'show'])->middleware('role:Admin|Kasir|Finance|Farmasi')->name('finance.invoice.show');
    Route::put('/invoice/{id}/status', [InvoiceController::class, 'updateStatus'])->middleware('role:Admin|Finance')->name('finance.invoice.updateStatus');
    // Admin edit of a processed invoice (prices / discounts only, logged with a reason)
    Route::middleware('role:Admin')->group(function () {
        Route::get('/invoice/{id}/admin-edit', [InvoiceEditController::class, 'show'])->whereNumber('id')->name('finance.invoice.admin-edit.show');
        Route::put('/invoice/{id}/admin-edit', [InvoiceEditController::class, 'update'])->whereNumber('id')->name('finance.invoice.admin-edit.update');
        Route::post('/invoice/{id}/admin-edit/refund', [InvoiceEditController::class, 'confirmRefund'])->whereNumber('id')->name('finance.invoice.admin-edit.refund');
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
        Route::get('/retur-pembelian', [ReturPembelianController::class, 'index'])->name('finance.retur-pembelian.index');
        Route::post('/retur-pembelian', [ReturPembelianController::class, 'store'])->name('finance.retur-pembelian.store');
        Route::get('/retur-pembelian/pending-count', [ReturPembelianController::class, 'pendingCount'])->name('finance.retur-pembelian.pending-count');
        Route::post('/retur-pembelian/{id}/approve', [ReturPembelianController::class, 'approve'])->name('finance.retur-pembelian.approve');
        Route::post('/retur-pembelian/{id}/reject', [ReturPembelianController::class, 'reject'])->name('finance.retur-pembelian.reject');
        Route::post('/retur-pembelian/{id}/cancel', [ReturPembelianController::class, 'cancel'])->name('finance.retur-pembelian.cancel');
        Route::get('/retur-pembelian/{id}', [ReturPembelianController::class, 'show'])->name('finance.retur-pembelian.show');
        Route::get('/retur-pembelian/{id}/print', [ReturPembelianController::class, 'print'])->name('finance.retur-pembelian.print');
        Route::get('/retur-pembelian/invoices/filter', [ReturPembelianController::class, 'getInvoices'])->name('finance.retur-pembelian.invoices');
        Route::get('/retur-pembelian/invoice/{id}/items', [ReturPembelianController::class, 'getInvoiceItems'])->name('finance.retur-pembelian.invoice-items');
    });
});

// Laporan Omset (transacted invoices by transaction_date): Finance plus Manager / Ceo; outside the finance group above since that excludes Ceo
Route::prefix('finance')->middleware('role:Admin|Finance|Manager|Ceo')->group(function () {
    Route::get('/omset', [OmsetController::class, 'index'])->name('finance.omset.index');
    Route::get('/omset/data', [OmsetController::class, 'data'])->name('finance.omset.data');
    Route::get('/omset/invoices', [OmsetController::class, 'invoices'])->name('finance.omset.invoices');
    Route::put('/omset/invoices/{id}/transaction-date', [OmsetController::class, 'updateTransactionDate'])
        ->whereNumber('id')->middleware('role:Admin|Finance')->name('finance.omset.transaction-date');
    Route::put('/omset/returs/{id}/date', [OmsetController::class, 'updateReturDate'])
        ->whereNumber('id')->middleware('role:Admin|Finance')->name('finance.omset.retur-date');
    // "Atur Target" modal: monthly revenue target per clinic (Manager / Ceo only see the achievement)
    Route::middleware('role:Admin|Finance')->group(function () {
        Route::get('/omset/targets', [FinanceRevenueTargetController::class, 'index'])->name('finance.omset.targets');
        Route::post('/omset/targets', [FinanceRevenueTargetController::class, 'store'])->name('finance.omset.targets.store');
    });
});

// Pengajuan Dana (company-wide fund request): same roles as the finance group above, plus Ceo
Route::prefix('finance')->middleware('role:Kasir|Admin|Farmasi|Finance|Employee|Manager|Head Manager|Hrd|Ceo')->group(function () {
    // Pengajuan paid history (AJAX DataTable)
    Route::get('/pengajuan/paid-data', [FinancePengajuanDanaController::class, 'paidData'])->name('finance.pengajuan.paid.data');

    // Pengajuan Dana (AJAX + DataTables)
    Route::get('/pengajuan-dana', [FinancePengajuanDanaController::class, 'index'])->name('finance.pengajuan.index');
    Route::get('/pengajuan-dana/data', [FinancePengajuanDanaController::class, 'data'])->name('finance.pengajuan.data');
    Route::get('/pengajuan-dana/generate-kode', [FinancePengajuanDanaController::class, 'generateKode'])->name('finance.pengajuan.generate_kode');
    Route::get('/pengajuan-dana/retur-options', [FinancePengajuanDanaController::class, 'returOptions'])->name('finance.pengajuan.retur_options');
    Route::post('/pengajuan-dana', [FinancePengajuanDanaController::class, 'store'])->name('finance.pengajuan.store');
    Route::get('/pengajuan-dana/{id}', [FinancePengajuanDanaController::class, 'show'])->name('finance.pengajuan.show');
    Route::get('/pengajuan-dana/{id}/download-bukti/{index}', [FinancePengajuanDanaController::class, 'downloadBukti'])->name('finance.pengajuan.download_bukti');
    Route::get('/pengajuan-dana/{id}/pdf', [FinancePengajuanDanaController::class, 'pdf'])->name('finance.pengajuan.pdf');
    Route::get('/pengajuan-dana/{id}/approvals', [FinancePengajuanDanaController::class, 'approvalsDetails'])->name('finance.pengajuan.approvals');
    Route::put('/pengajuan-dana/{id}', [FinancePengajuanDanaController::class, 'update'])->name('finance.pengajuan.update');
    Route::post('/pengajuan-dana/{id}/approve', [FinancePengajuanDanaController::class, 'approve'])->name('finance.pengajuan.approve');
    Route::post('/pengajuan-dana/bulk-approve', [FinancePengajuanDanaController::class, 'bulkApprove'])->name('finance.pengajuan.bulk_approve');
    Route::post('/pengajuan-dana/{id}/pay', [FinancePengajuanDanaController::class, 'markPaid'])->name('finance.pengajuan.pay');    Route::post('/pengajuan-dana/{id}/decline', [FinancePengajuanDanaController::class, 'decline'])->name('finance.pengajuan.decline');
    Route::post('/pengajuan-dana/{id}/upload-bukti', [FinancePengajuanDanaController::class, 'uploadBukti'])->name('finance.pengajuan.upload_bukti');
    Route::post('/pengajuan-dana/{id}/realisasi', [FinancePengajuanDanaController::class, 'submitRealisasi'])->name('finance.pengajuan.realisasi');
    Route::post('/pengajuan-dana/{id}/realisasi/confirm', [FinancePengajuanDanaController::class, 'confirmRealisasi'])->name('finance.pengajuan.realisasi_confirm');
    Route::delete('/pengajuan-dana/{id}', [FinancePengajuanDanaController::class, 'destroy'])->name('finance.pengajuan.destroy');

    // Rekening management
    Route::get('/pengajuan-rekening/data', [FinanceRekeningController::class, 'data'])->name('finance.rekening.data');
    Route::post('/pengajuan-rekening', [FinanceRekeningController::class, 'store'])->name('finance.rekening.store');
    Route::get('/pengajuan-rekening/{id}', [FinanceRekeningController::class, 'show'])->name('finance.rekening.show');
    Route::put('/pengajuan-rekening/{id}', [FinanceRekeningController::class, 'update'])->name('finance.rekening.update');
    Route::delete('/pengajuan-rekening/{id}', [FinanceRekeningController::class, 'destroy'])->name('finance.rekening.destroy');

    // Approver management (Kelola Approver modal on the pengajuan page), Admin only
    Route::middleware('role:Admin')->group(function () {
        Route::get('/pengajuan-dana-approvers/data', [FinanceApproverController::class, 'data'])->name('finance.pengajuan.approver.data');
        Route::post('/pengajuan-dana-approvers', [FinanceApproverController::class, 'store'])->name('finance.pengajuan.approver.store');
        Route::get('/pengajuan-dana-approvers/{id}', [FinanceApproverController::class, 'show'])->name('finance.pengajuan.approver.show');
        Route::put('/pengajuan-dana-approvers/{id}', [FinanceApproverController::class, 'update'])->name('finance.pengajuan.approver.update');
        Route::delete('/pengajuan-dana-approvers/{id}', [FinanceApproverController::class, 'destroy'])->name('finance.pengajuan.approver.destroy');
    });
});

Route::middleware('auth')->group(function () {
    // Public (auth) endpoint for Farmasi clients to poll finance notifications
    Route::get('/finance/get-notif', [BillingController::class, 'getNotif']);

    // Finance notifications endpoints (used by Finance UI to show old notifications)
    Route::get('/finance/notifications/old', [NotificationController::class, 'oldNotifications'])->name('finance.notifications.old');
    Route::post('/finance/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('finance.notifications.markread');
});
