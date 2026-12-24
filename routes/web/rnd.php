<?php

use App\Http\Controllers\RndMasterController;
use App\Http\Controllers\RndProdukController;
use App\Http\Controllers\RndSertifikasiController;
use Illuminate\Support\Facades\Route;

/*
| Produk R&D.
*/

Route::middleware('auth')->group(function () {
    // Brand, Kemasan & Vendor are managed from the Produk R&D page ("Kelola ..." buttons)
    Route::redirect('/rnd', '/rnd/produk')->name('rnd.dashboard');
});

Route::prefix('rnd')->middleware(['auth', 'role:Admin|Rnd'])->group(function () {
    Route::get('/produk', [RndProdukController::class, 'index'])->name('rnd.products.index');
    Route::get('/produk/data', [RndProdukController::class, 'data'])->name('rnd.products.data');
    Route::get('/produk/options', [RndProdukController::class, 'options'])->name('rnd.products.options');
    Route::get('/produk/export', [RndProdukController::class, 'export'])->name('rnd.products.export');
    Route::get('/produk/user-search', [RndProdukController::class, 'userSearch'])->name('rnd.products.user-search');
    Route::put('/produk/timelines/{timeline}', [RndProdukController::class, 'updateProdukTimeline'])->name('rnd.products.timelines.update');
    Route::delete('/produk/timelines/{timeline}', [RndProdukController::class, 'destroyProdukTimeline'])->name('rnd.products.timelines.destroy');

    // Legalitas & sertifikasi (Notifikasi BPOM, Uji Cemaran, Halal, ...)
    Route::post('/produk/{produk}/sertifikasi', [RndSertifikasiController::class, 'store'])->name('rnd.sertifikasi.store');
    Route::put('/sertifikasi/{sertifikasi}', [RndSertifikasiController::class, 'update'])->name('rnd.sertifikasi.update');
    Route::delete('/sertifikasi/{sertifikasi}', [RndSertifikasiController::class, 'destroy'])->name('rnd.sertifikasi.destroy');
    Route::get('/sertifikasi/{sertifikasi}/dokumen', [RndSertifikasiController::class, 'document'])->name('rnd.sertifikasi.document');
    Route::get('/produk/timeline-data', [RndProdukController::class, 'timelineData'])->name('rnd.products.timeline-data');
    Route::put('/produk/sample-log/{sampleLog}', [RndProdukController::class, 'updateSampleLog'])->name('rnd.products.sample-log.update');
    Route::delete('/produk/sample-log/{sampleLog}', [RndProdukController::class, 'destroySampleLog'])->name('rnd.products.sample-log.destroy');
    Route::get('/produk/documents/{document}', [RndProdukController::class, 'viewProdukDocument'])->name('rnd.products.documents.show');
    Route::delete('/produk/documents/{document}', [RndProdukController::class, 'destroyProdukDocument'])->name('rnd.products.documents.destroy');

    // Rilis ke Master Obat (static path first so it is not taken as {produk})
    Route::get('/produk/obat-search', [RndProdukController::class, 'obatSearch'])->name('rnd.products.obat-search');
    Route::get('/produk/{produk}/rilis', [RndProdukController::class, 'releaseForm'])->name('rnd.products.release.form');
    Route::post('/produk/{produk}/rilis', [RndProdukController::class, 'release'])->name('rnd.products.release');
    Route::delete('/produk/{produk}/rilis', [RndProdukController::class, 'unrelease'])->name('rnd.products.release.destroy');
    Route::get('/produk/{produk}', [RndProdukController::class, 'show'])->name('rnd.products.show');
    Route::post('/produk/{produk}/notes', [RndProdukController::class, 'storeProdukNote'])->name('rnd.products.notes.store');
    Route::post('/produk/{produk}/timelines', [RndProdukController::class, 'storeProdukTimeline'])->name('rnd.products.timelines.store');
    Route::post('/produk/{produk}/documents', [RndProdukController::class, 'uploadProdukDocuments'])->name('rnd.products.documents.upload');
    Route::post('/produk', [RndProdukController::class, 'store'])->name('rnd.products.store');
    Route::put('/produk/{produk}', [RndProdukController::class, 'update'])->name('rnd.products.update');
    Route::delete('/produk/{produk}', [RndProdukController::class, 'destroy'])->name('rnd.products.destroy');
    Route::get('/masters/{master}/data', [RndMasterController::class, 'data'])->name('rnd.masters.data');
    Route::get('/masters/{master}/{id}', [RndMasterController::class, 'show'])->name('rnd.masters.show');
    Route::post('/masters/{master}', [RndMasterController::class, 'store'])->name('rnd.masters.store');
    Route::put('/masters/{master}/{id}', [RndMasterController::class, 'update'])->name('rnd.masters.update');
    Route::delete('/masters/{master}/{id}', [RndMasterController::class, 'destroy'])->name('rnd.masters.destroy');
});
