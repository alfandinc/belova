<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\Icd10Controller;
use App\Http\Controllers\Admin\KlinikSettingController;
use App\Http\Controllers\Admin\MutasiAksesController;
use App\Http\Controllers\Admin\ObatGudangMappingController;
use App\Http\Controllers\Admin\PdfKopController;
use App\Http\Controllers\Admin\ReferralMappingController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitationImportController;
use Illuminate\Support\Facades\Route;

/*
| Admin Panel.
*/

Route::middleware(['auth', 'role:Admin'])->group(function () {
    // Admin: visitation CSV import (dashboard form posts here)
    Route::post('/admin/visitations/import', [VisitationImportController::class, 'import'])->name('admin.visitations.import');

    // Preview CSV before import (returns JSON preview)
    Route::post('/admin/visitations/preview', [VisitationImportController::class, 'preview'])->name('admin.visitations.preview');
});

Route::prefix('admin')->middleware(['auth', 'role:Admin'])->group(function () {
    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/users/create', fn () => redirect()->route('admin.users.index'));
    Route::get('/users/{id}/edit', fn () => redirect()->route('admin.users.index'));
    Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id')->name('admin.users.show');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('admin.users.update');
    Route::post('/users/{id}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle_active');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('admin.users.destroy');

    // ICD10 management
    Route::get('/icd10', [Icd10Controller::class, 'index'])->name('admin.icd10.index');
    Route::post('/icd10', [Icd10Controller::class, 'store'])->name('admin.icd10.store');
    Route::get('/icd10/{id}', [Icd10Controller::class, 'show'])->name('admin.icd10.show');
    Route::put('/icd10/{id}', [Icd10Controller::class, 'update'])->name('admin.icd10.update');
    Route::delete('/icd10/{id}', [Icd10Controller::class, 'destroy'])->name('admin.icd10.destroy');

    // Klinik settings
    Route::get('/klinik-settings', [KlinikSettingController::class, 'index'])->name('admin.klinik_settings.index');
    Route::post('/klinik-settings', [KlinikSettingController::class, 'store'])->name('admin.klinik_settings.store');
    Route::get('/klinik-settings/{id}', [KlinikSettingController::class, 'show'])->name('admin.klinik_settings.show');
    Route::put('/klinik-settings/{id}', [KlinikSettingController::class, 'update'])->name('admin.klinik_settings.update');
    Route::delete('/klinik-settings/{id}', [KlinikSettingController::class, 'destroy'])->name('admin.klinik_settings.destroy');

    // Kop & Logo of the PDFs (per klinik, perusahaan, lab)
    Route::get('/pdf-kop', [PdfKopController::class, 'show'])->name('admin.pdf_kop.show');
    Route::post('/pdf-kop/upload', [PdfKopController::class, 'upload'])->name('admin.pdf_kop.upload');
    Route::post('/pdf-kop/hapus', [PdfKopController::class, 'hapus'])->name('admin.pdf_kop.hapus');
    Route::post('/pdf-kop/teks', [PdfKopController::class, 'teks'])->name('admin.pdf_kop.teks');
    Route::get('/pdf-kop/contoh', [PdfKopController::class, 'contoh'])->name('admin.pdf_kop.contoh');
    Route::get('/pdf-kop/template/{jenis}', [PdfKopController::class, 'template'])->name('admin.pdf_kop.template');

    // Referral Marketing: which visit referrals count as Marketing & Sales (dashboard widget)
    Route::get('/referral-marketing', [ReferralMappingController::class, 'index'])->name('admin.referral_mapping.index');
    Route::post('/referral-marketing', [ReferralMappingController::class, 'update'])->name('admin.referral_mapping.update');

    // Akses Mutasi Stok: who may request / approve Penyesuaian Stok and Transfer Antar Gudang, per role per gudang
    Route::get('/akses-mutasi-stok', [MutasiAksesController::class, 'index'])->name('admin.mutasi_akses.index');
    Route::post('/akses-mutasi-stok', [MutasiAksesController::class, 'update'])->name('admin.mutasi_akses.update');

    // Obat & Gudang Mapping (CRUD endpoints remain under erm.obat-mapping.* / erm.gudang-mapping.*)
    Route::get('/obat-gudang-mapping', [ObatGudangMappingController::class, 'index'])->name('admin.obat_gudang_mapping.index');

    // Role Management
    Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('admin.roles.destroy');
    // Admin dashboard
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    // Activity data for dashboard chart
    Route::get('/activity-data', [AdminDashboardController::class, 'activityData'])->name('admin.activity.data');
});
