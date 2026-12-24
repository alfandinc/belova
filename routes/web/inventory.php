<?php

use App\Http\Controllers\Inventory\BarangController;
use App\Http\Controllers\Inventory\GedungController;
use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\Inventory\KartuStokController;
use App\Http\Controllers\Inventory\MaintenanceBarangController;
use App\Http\Controllers\Inventory\PembelianBarangController;
use App\Http\Controllers\Inventory\RuanganController;
use App\Http\Controllers\Inventory\TipeBarangController;
use Illuminate\Support\Facades\Route;

/*
| Inventaris barang (non-obat).
*/

Route::prefix('inventory')->middleware('role:Admin|Inventaris')->group(function () {
    // Existing Item routes
    Route::get('/item', [ItemController::class, 'index'])->name('inventory.item.index');
    Route::get('/item/create', [ItemController::class, 'create'])->name('inventory.item.create');
    Route::post('/item', [ItemController::class, 'store'])->name('inventory.item.store');
    Route::get('/item/{item}/edit', [ItemController::class, 'edit'])->name('inventory.item.edit');
    Route::put('/item/{item}', [ItemController::class, 'update'])->name('inventory.item.update');
    Route::delete('/item/{item}', [ItemController::class, 'destroy'])->name('inventory.item.destroy');

    // Master Inventory
    Route::resource('gedung', GedungController::class)->except(['create', 'show', 'update']);
    Route::resource('ruangan', RuanganController::class)->except(['create', 'show', 'update']);
    Route::resource('tipe-barang', TipeBarangController::class)->except(['create', 'show', 'update']);

    // Manajemen Barang
    // Select2 AJAX search for barang (must be declared before resource routes to avoid conflict with {barang} parameter)
    Route::get('/barang/search', [BarangController::class, 'search'])->name('inventory.barang.search');
    Route::resource('barang', BarangController::class)->except(['create', 'show', 'update']);
    Route::post('barang/update-stok', [BarangController::class, 'updateStok'])->name('inventory.barang.update-stok');

    // Kartu Stok
    Route::get('/kartu-stok', [KartuStokController::class, 'index'])->name('inventory.kartustok.index');
    Route::get('/kartu-stok/data', [KartuStokController::class, 'data'])->name('inventory.kartustok.data');
    Route::get('/kartu-stok/detail', [KartuStokController::class, 'detail'])->name('inventory.kartustok.detail');

    // Pembelian Barang
    Route::resource('pembelian', PembelianBarangController::class)->except(['create', 'show', 'update']);

    // Maintenance Barang
    Route::resource('maintenance', MaintenanceBarangController::class)->except(['create', 'show', 'update']);
    Route::post('barang/alat-tindakan/massal', [BarangController::class, 'tandaiAlatMassal'])->name('inventory.barang.alat-massal');
});

// AJAX: Get ruangan by gedung for filter (move to RuanganController for consistency)
Route::get('/inventory/ruangan/by-gedung/{gedungId}', [RuanganController::class, 'getRuanganByGedung'])->middleware('auth');
