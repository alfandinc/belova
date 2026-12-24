<?php

use App\Http\Controllers\HRD\PayrollMasterController;
use App\Http\Controllers\HRD\PrInsentifOmsetController;
use App\Http\Controllers\HRD\PrKpiController;
use App\Http\Controllers\HRD\PrSlipGajiController;
use App\Http\Controllers\HRD\PrSlipGajiDokterController;
use Illuminate\Support\Facades\Route;

/*
| Payroll (/hrd/payroll): master, KPI, insentif omset, slip gaji karyawan & dokter.
| The employee's own pages (my-slip, history, my) come before the admin ones.
*/

// Payroll Master Routes
Route::prefix('hrd/payroll/master')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/gajipokok', [PayrollMasterController::class, 'datatableGajiPokok']);
    Route::post('/gajipokok', [PayrollMasterController::class, 'storeGajiPokok']);
    Route::put('/gajipokok/{id}', [PayrollMasterController::class, 'updateGajiPokok']);
    Route::delete('/gajipokok/{id}', [PayrollMasterController::class, 'destroyGajiPokok']);

    Route::get('/tunjangan-jabatan', [PayrollMasterController::class, 'datatableTunjanganJabatan']);
    Route::post('/tunjangan-jabatan', [PayrollMasterController::class, 'storeTunjanganJabatan']);
    Route::put('/tunjangan-jabatan/{id}', [PayrollMasterController::class, 'updateTunjanganJabatan']);
    Route::delete('/tunjangan-jabatan/{id}', [PayrollMasterController::class, 'destroyTunjanganJabatan']);

    Route::get('/tunjangan-lain', [PayrollMasterController::class, 'datatableTunjanganLain']);
    Route::post('/tunjangan-lain', [PayrollMasterController::class, 'storeTunjanganLain']);
    Route::put('/tunjangan-lain/{id}', [PayrollMasterController::class, 'updateTunjanganLain']);
    Route::delete('/tunjangan-lain/{id}', [PayrollMasterController::class, 'destroyTunjanganLain']);

    Route::get('/benefit', [PayrollMasterController::class, 'datatableBenefit']);
    Route::post('/benefit', [PayrollMasterController::class, 'storeBenefit']);
    Route::put('/benefit/{id}', [PayrollMasterController::class, 'updateBenefit']);
    Route::delete('/benefit/{id}', [PayrollMasterController::class, 'destroyBenefit']);

    Route::get('/potongan', [PayrollMasterController::class, 'datatablePotongan']);
    Route::post('/potongan', [PayrollMasterController::class, 'storePotongan']);
    Route::put('/potongan/{id}', [PayrollMasterController::class, 'updatePotongan']);
    Route::delete('/potongan/{id}', [PayrollMasterController::class, 'destroyPotongan']);

    Route::get('/', [PayrollMasterController::class, 'index'])->name('hrd.payroll.master.index');
});

// Payroll Insentif Omset Routes
Route::prefix('hrd/payroll/insentif-omset')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/', [PrInsentifOmsetController::class, 'index'])->name('hrd.payroll.insentif_omset.index');
    Route::get('/data', [PrInsentifOmsetController::class, 'data'])->name('hrd.payroll.insentif_omset.data');
    Route::post('/', [PrInsentifOmsetController::class, 'store'])->name('hrd.payroll.insentif_omset.store');
    Route::put('/{id}', [PrInsentifOmsetController::class, 'update'])->name('hrd.payroll.insentif_omset.update');
    Route::delete('/{id}', [PrInsentifOmsetController::class, 'destroy'])->name('hrd.payroll.insentif_omset.destroy');
});

// Payroll KPI Routes
Route::prefix('hrd/payroll/kpi')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/', [PrKpiController::class, 'index'])->name('hrd.payroll.kpi.index');
    Route::get('/data', [PrKpiController::class, 'data'])->name('hrd.payroll.kpi.data');
    Route::post('/', [PrKpiController::class, 'store'])->name('hrd.payroll.kpi.store');
    Route::put('/{id}', [PrKpiController::class, 'update'])->name('hrd.payroll.kpi.update');
    Route::delete('/{id}', [PrKpiController::class, 'destroy'])->name('hrd.payroll.kpi.destroy');
});

Route::middleware('auth')->group(function () {
    // Add personal slip gaji route before the admin routes
    Route::match(['get', 'post'], 'hrd/payroll/slip-gaji/my-slip', [PrSlipGajiController::class, 'mySlip'])->name('hrd.payroll.slip_gaji.my_slip');

    Route::get('hrd/payroll/slip-gaji/download/{id}', [PrSlipGajiController::class, 'downloadSlip'])->name('hrd.payroll.slip_gaji.download');

    // Serve jasmed file (secure)
    Route::get('hrd/payroll/slip-gaji/jasmed/{id}', [PrSlipGajiController::class, 'serveJasmed'])->name('hrd.payroll.slip_gaji.jasmed');

    // Employee slip history page & data (after password verification user will be redirected here)
    Route::get('hrd/payroll/slip-gaji/history', [PrSlipGajiController::class, 'historyPage'])->name('hrd.payroll.slip_gaji.history');

    Route::get('hrd/payroll/slip-gaji/history/data', [PrSlipGajiController::class, 'historyData'])->name('hrd.payroll.slip_gaji.history.data');
});

// Payroll Slip Gaji Routes (admin only; employees use my-slip / history / download above)
Route::prefix('hrd/payroll/slip-gaji')->middleware(['auth', 'role:Manager|Head Manager|Hrd|Admin|Ceo'])->group(function () {
    Route::get('/', [PrSlipGajiController::class, 'index'])->name('hrd.payroll.slip_gaji.index');
    Route::get('/data', [PrSlipGajiController::class, 'data'])->name('hrd.payroll.slip_gaji.data');
    Route::get('/detail/{id}', [PrSlipGajiController::class, 'detail'])->name('hrd.payroll.slip_gaji.detail');
    Route::put('/status/{id}', [PrSlipGajiController::class, 'changeStatus'])->name('hrd.payroll.slip_gaji.status');
    Route::post('/update/{id}', [PrSlipGajiController::class, 'update'])->name('hrd.payroll.slip_gaji.update');
    Route::post('/bulk-status', [PrSlipGajiController::class, 'bulkStatus'])
        ->middleware(['role:Hrd|Admin|Manager|Head Manager|Ceo'])
        ->name('hrd.payroll.slip_gaji.bulk_status');
    Route::post('/sync', [PrSlipGajiController::class, 'sync'])->name('hrd.payroll.slip_gaji.sync');
    Route::get('/export', [PrSlipGajiController::class, 'export'])->name('hrd.payroll.slip_gaji.export');
    Route::get('/print/{id}', [PrSlipGajiController::class, 'print']);
});

// Omset Bulanan, Buat Slip, KPI tools for Slip Gaji (payroll operators only)
Route::middleware(['auth', 'role:Hrd|Admin|Manager'])->group(function () {
    Route::get('hrd/payroll/slip-gaji/omset-bulanan', [PrSlipGajiController::class, 'getOmsetInputs']);
    Route::post('hrd/payroll/slip-gaji/omset-bulanan', [PrSlipGajiController::class, 'storeOmsetBulanan']);
    Route::get('hrd/payroll/slip-gaji/omset-bulanan-total', [PrSlipGajiController::class, 'getTotal']);
    Route::post('hrd/payroll/slip-gaji/store-all', [PrSlipGajiController::class, 'storeAll']);

    // Generate Uang KPI for all employees in selected month
    Route::post('hrd/payroll/slip-gaji/generate-uang-kpi', [PrSlipGajiController::class, 'generateUangKpi'])->name('hrd.payroll.slip_gaji.generate_uang_kpi');
    // KPI simulation preview route for HRD
    Route::post('/hrd/payroll/slip_gaji/simulate-kpi', [PrSlipGajiController::class, 'simulateKpiPreview'])->name('hrd.payroll.slip_gaji.simulate_kpi');
});

// Dokter's own slip history (password-verified via my-slip; must be registered before the /{id} admin routes)
Route::prefix('hrd/payroll/slip-gaji-dokter/my')->middleware(['auth'])->group(function () {
    Route::get('/', [PrSlipGajiDokterController::class, 'myHistoryPage'])->name('hrd.payroll.slip_gaji_dokter.my');
    Route::get('/data', [PrSlipGajiDokterController::class, 'myHistoryData'])->name('hrd.payroll.slip_gaji_dokter.my.data');
    Route::get('/download/{id}', [PrSlipGajiDokterController::class, 'myDownload'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.my.download');
});

// Payroll Slip Gaji Dokter (standalone slips for Dokter)
Route::prefix('hrd/payroll/slip-gaji-dokter')->middleware(['auth', 'role:Hrd|Admin|Manager|Head Manager|Ceo'])->group(function () {
    Route::get('/', [PrSlipGajiDokterController::class, 'index'])->name('hrd.payroll.slip_gaji_dokter.index');
    Route::get('/data', [PrSlipGajiDokterController::class, 'data'])->name('hrd.payroll.slip_gaji_dokter.data');
    Route::get('/export', [PrSlipGajiDokterController::class, 'export'])->name('hrd.payroll.slip_gaji_dokter.export');
    Route::post('/store', [PrSlipGajiDokterController::class, 'store'])->name('hrd.payroll.slip_gaji_dokter.store');
    // Approval flow: draft/rejected -> submitted (HRD), submitted -> approved/rejected (CEO), approved -> paid (HRD), paid -> draft (Admin "Unpaid")
    Route::post('/status/{id}', [PrSlipGajiDokterController::class, 'changeStatus'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.status');
    Route::post('/bulk-submit', [PrSlipGajiDokterController::class, 'bulkSubmit'])->name('hrd.payroll.slip_gaji_dokter.bulk_submit');
    Route::get('/{id}', [PrSlipGajiDokterController::class, 'show'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.show');
    Route::post('/update/{id}', [PrSlipGajiDokterController::class, 'update'])->name('hrd.payroll.slip_gaji_dokter.update');
    Route::delete('/{id}', [PrSlipGajiDokterController::class, 'destroy'])->whereNumber('id')->name('hrd.payroll.slip_gaji_dokter.destroy');
    Route::get('/print/{id}', [PrSlipGajiDokterController::class, 'print'])->name('hrd.payroll.slip_gaji_dokter.print');
    // AJAX: get dokter info (klinik) to adjust form fields in create/edit modal
    Route::get('/dokter/{id}', [PrSlipGajiDokterController::class, 'dokterInfo']);
    // Serve lampiran (jasmed) through auth instead of a public /storage link
    Route::get('/jasmed/{id}', [PrSlipGajiDokterController::class, 'serveJasmed'])->name('hrd.payroll.slip_gaji_dokter.jasmed');
});
