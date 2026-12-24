<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\ERM\EresepController;
use App\Http\Controllers\ERM\Icd10Controller;
use App\Http\Controllers\ERM\KeluhanUtamaController;
use App\Http\Controllers\ERM\KonsultasiController;
use App\Http\Controllers\ERM\LabTestController;
use App\Http\Controllers\ERM\ObatController;
use App\Http\Controllers\ERM\VisitationController;
use App\Http\Controllers\Marketing\TindakanController;
use Illuminate\Support\Facades\Route;

/*
| Shared lookups (select2 / autocomplete) used by forms of several modules. Login required.
*/

Route::middleware('auth')->group(function () {
    Route::get('/get-provinces', [AddressController::class, 'getProvinces']);
    Route::get('/get-regencies/{province_id}', [AddressController::class, 'getRegencies']);
    Route::get('/get-districts/{regency_id}', [AddressController::class, 'getDistricts']);
    Route::get('/get-villages/{district_id}', [AddressController::class, 'getVillages']);
    Route::get('/search-villages', [AddressController::class, 'searchVillages']);
    Route::get('/icd10/search', [Icd10Controller::class, 'search'])->name('icd10.search');
    Route::get('/obat/search', [ObatController::class, 'search'])->name('obat.search');

    // Obat with kandungan in common with a chosen obat (E-Resep recommendations)
    Route::get('/obat/alternatif', [ObatController::class, 'alternatif'])->name('obat.alternatif');

    // Stok of obat in the gudangs other than the resep gudang (E-Resep "+N gudang lain")
    Route::get('/obat/stok-gudang-lain', [ObatController::class, 'stokGudangLain'])->name('obat.stok-gudang-lain');
    Route::get('/wadah/search', [EresepController::class, 'search'])->name('wadah.search');
    Route::get('/keluhan-utama/search', [KeluhanUtamaController::class, 'search'])->name('keluhan-utama.search');
    Route::get('/get-dokters/{klinik_id}', [VisitationController::class, 'getDoktersByKlinik'])->name('erm.get-dokters');
    Route::get('/get-apotekers', [EresepController::class, 'getApotekers'])->name('erm.get-apotekers');
    Route::get('/tindakan/search', [TindakanController::class, 'searchTindakan'])->name('marketing.tindakan.search');
    Route::get('/labtest/search', [LabTestController::class, 'search'])->name('labtest.search');
    Route::get('/konsultasi/search', [KonsultasiController::class, 'search'])->name('konsultasi.search');
});
