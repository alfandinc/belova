<?php

use App\Http\Controllers\ERM\ObatKfaController;
use App\Http\Controllers\SatusehatClinicController;
use App\Http\Controllers\Satusehat\DokterMappingController;
use App\Http\Controllers\Satusehat\LocationController;
use App\Http\Controllers\Satusehat\PasienController;
use Illuminate\Support\Facades\Route;

/*
| SatuSehat.
*/

// SatuSehat lives in the Admin Panel; klinik configs are edited in Admin > Klinik Setting (tab SatuSehat)
Route::get('/satusehat', fn () => redirect()->route('admin.klinik_settings.index'))->middleware(['auth', 'role:SatuSehat|Admin'])->name('satusehat.index');

Route::prefix('satusehat')->middleware(['auth', 'role:SatuSehat|Admin'])->group(function () {
    Route::get('/clinics/{any?}', fn () => redirect()->route('admin.klinik_settings.index'))->where('any', '.*')->name('satusehat.clinics.index');
    Route::post('/clinics/{clinicConfig}/link', [SatusehatClinicController::class, 'link'])->name('satusehat.clinics.link');
    Route::delete('/clinics/{clinicConfig}', [SatusehatClinicController::class, 'destroy'])->name('satusehat.clinics.destroy');
    Route::post('/clinics/{clinicConfig}/token', [SatusehatClinicController::class, 'requestToken'])->name('satusehat.clinics.token');

    // SatuSehat Locations CRUD
    // Locations are edited per klinik in Admin > Klinik Setting (tab SatuSehat)
    Route::get('/locations/{any?}', fn () => redirect()->route('admin.klinik_settings.index'))->where('any', '.*')->name('satusehat.locations.index');
    Route::post('/locations/{location}/link', [LocationController::class, 'link'])->name('satusehat.locations.link');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('satusehat.locations.destroy');

    // Dokter Mapping (SatuSehat)
    Route::get('/mapping-dokter', [DokterMappingController::class, 'index'])->name('satusehat.dokter_mapping.index');
    Route::match(['get','post'], '/mapping-dokter/data', [DokterMappingController::class, 'data'])->name('satusehat.dokter_mapping.data');
    Route::post('/mapping-dokter', [DokterMappingController::class, 'store'])->name('satusehat.dokter_mapping.store');
});

Route::middleware(['auth', 'role:SatuSehat|Admin'])->group(function () {
    // Satusehat - Pasien (index + AJAX data for today's visitations)
    Route::get('/satusehat/pasiens', [PasienController::class, 'index'])->name('satusehat.pasiens.index');
    Route::get('/satusehat/pasiens/data', [PasienController::class, 'data'])->name('satusehat.pasiens.data');
    Route::get('/satusehat/pasiens/{visitation}/get-data', [PasienController::class, 'getKemkesPatient'])->name('satusehat.pasiens.get_kemkes');
    Route::post('/satusehat/pasiens/{visitation}/create-encounter', [PasienController::class, 'createKemkesEncounter'])->name('satusehat.pasiens.create_encounter');
    Route::post('/satusehat/pasiens/{visitation}/send-condition', [PasienController::class, 'createKemkesCondition'])->name('satusehat.pasiens.send_condition');
    Route::post('/satusehat/pasiens/{visitation}/update-encounter', [PasienController::class, 'updateKemkesEncounter'])->name('satusehat.pasiens.update_encounter');
    Route::post('/satusehat/pasiens/{visitation}/finish-encounter', [PasienController::class, 'finishKemkesEncounter'])->name('satusehat.pasiens.finish_encounter');
    Route::post('/satusehat/pasiens/{visitation}/send-medication', [PasienController::class, 'sendKemkesMedication'])->name('satusehat.pasiens.send_medication');
});

// Obat KFA mapping (index + AJAX endpoints)
// Moved under satusehat prefix so URL becomes `/satusehat/obat-kfa`.
Route::prefix('satusehat')->middleware(['auth', 'role:SatuSehat|Admin'])->group(function () {
    Route::get('/obat-kfa', [ObatKfaController::class, 'index'])->name('erm.obat_kfa.index');
    Route::match(['get','post'], '/obat-kfa/data', [ObatKfaController::class, 'data'])->name('erm.obat_kfa.data');
    Route::post('/obat-kfa', [ObatKfaController::class, 'store'])->name('erm.obat_kfa.store');
});
