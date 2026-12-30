<?php

use App\Http\Controllers\Akuntansi\AkunController;
use App\Http\Controllers\Akuntansi\CekController;
use App\Http\Controllers\Akuntansi\JurnalController;
use App\Http\Controllers\Akuntansi\KasController;
use App\Http\Controllers\Akuntansi\PengaturanController;
use App\Http\Controllers\Akuntansi\PeriodeController;
use App\Http\Controllers\Akuntansi\SaldoAwalController;
use App\Http\Controllers\Akuntansi\TutupKasirController;
use Illuminate\Support\Facades\Route;

/*
| Books per company. Finance fills them in; Admin approves, reverses, closes months and manages the companies.
| Run `php artisan route:cache` after editing: the routes are cached.
*/
Route::middleware(['auth', 'role:Admin|Finance'])->prefix('akuntansi')->name('akuntansi.')->group(function () {
    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
    Route::post('/kas-bank', [PengaturanController::class, 'simpanKasBank'])->name('kas-bank.store');
    Route::put('/kas-bank/{kasBank}', [PengaturanController::class, 'simpanKasBank'])->name('kas-bank.update');
    Route::delete('/kas-bank/{kasBank}', [PengaturanController::class, 'hapusKasBank'])->name('kas-bank.destroy');
    Route::get('/pemetaan', [PengaturanController::class, 'pemetaan'])->name('pemetaan');
    Route::post('/pemetaan', [PengaturanController::class, 'simpanPemetaan'])->name('pemetaan.store');

    Route::get('/saldo-awal/{badanUsaha}', [SaldoAwalController::class, 'show'])->name('saldo-awal.show');
    Route::post('/saldo-awal/{badanUsaha}', [SaldoAwalController::class, 'store'])->name('saldo-awal.store');
    Route::get('/rincian-awal/{badanUsaha}', [SaldoAwalController::class, 'rincian'])->name('rincian-awal.show');
    Route::post('/rincian-awal/{badanUsaha}', [SaldoAwalController::class, 'simpanRincian'])->name('rincian-awal.store');
    Route::get('/periode/{badanUsaha}', [PeriodeController::class, 'index'])->name('periode');

    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::get('/akun/data', [AkunController::class, 'data'])->name('akun.data');
    Route::post('/akun/standar', [AkunController::class, 'standar'])->name('akun.standar');
    Route::post('/akun', [AkunController::class, 'simpan'])->name('akun.store');
    Route::put('/akun/{akun}', [AkunController::class, 'simpan'])->name('akun.update');
    Route::delete('/akun/{akun}', [AkunController::class, 'hapus'])->name('akun.destroy');

    Route::get('/jurnal', [JurnalController::class, 'index'])->name('jurnal');
    Route::get('/jurnal/data', [JurnalController::class, 'data'])->name('jurnal.data');
    Route::get('/jurnal/{jurnal}', [JurnalController::class, 'show'])->whereNumber('jurnal')->name('jurnal.show');
    Route::post('/jurnal', [JurnalController::class, 'simpan'])->name('jurnal.store');
    Route::put('/jurnal/{jurnal}', [JurnalController::class, 'simpan'])->name('jurnal.update');
    Route::delete('/jurnal/{jurnal}', [JurnalController::class, 'hapus'])->name('jurnal.destroy');
    Route::post('/jurnal/{jurnal}/ajukan', [JurnalController::class, 'ajukan'])->name('jurnal.ajukan');

    Route::get('/kas', [KasController::class, 'index'])->name('kas');
    Route::get('/kas/{badanUsaha}/ringkas', [KasController::class, 'ringkas'])->name('kas.ringkas');
    Route::get('/kas/{kasBank}/mutasi', [KasController::class, 'mutasi'])->name('kas.mutasi');
    Route::get('/kas/lampiran/{jurnal}', [KasController::class, 'lampiran'])->name('kas.lampiran');
    Route::post('/kas', [KasController::class, 'simpan'])->name('kas.store');
    Route::post('/kas/ubah/{jurnal}', [KasController::class, 'simpan'])->name('kas.update'); // POST: it carries a file
    Route::post('/kas/transfer', [KasController::class, 'transfer'])->name('kas.transfer');
    Route::post('/kas/cair', [KasController::class, 'cairkan'])->name('kas.cair');
    Route::post('/proses', [KasController::class, 'proses'])->name('proses');

    Route::get('/perlu-dicek', [CekController::class, 'index'])->name('cek');
    Route::get('/perlu-dicek/data', [CekController::class, 'data'])->name('cek.data');
    Route::get('/perlu-dicek/banding', [CekController::class, 'banding'])->name('cek.banding');

    Route::middleware('role:Admin')->group(function () {
        Route::post('/kas/setujui', [KasController::class, 'setujui'])->name('kas.setujui');
        Route::post('/perlu-dicek/{cek}/terima', [CekController::class, 'terima'])->name('cek.terima');
        Route::post('/tutup-kasir/{tutupKasir}/setujui', [TutupKasirController::class, 'setujui'])->name('tutup-kasir.setujui');
        Route::post('/badan-usaha', [PengaturanController::class, 'simpanBadanUsaha'])->name('badan-usaha.store');
        Route::put('/badan-usaha/{badanUsaha}', [PengaturanController::class, 'simpanBadanUsaha'])->name('badan-usaha.update');
        Route::delete('/badan-usaha/{badanUsaha}', [PengaturanController::class, 'hapusBadanUsaha'])->name('badan-usaha.destroy');
        Route::post('/unit', [PengaturanController::class, 'simpanUnit'])->name('unit.store');
        Route::put('/unit/{unit}', [PengaturanController::class, 'simpanUnit'])->name('unit.update');
        Route::delete('/unit/{unit}', [PengaturanController::class, 'hapusUnit'])->name('unit.destroy');
        Route::post('/periode/{periode}/tutup', [PeriodeController::class, 'tutup'])->name('periode.tutup');
        Route::post('/periode/{periode}/buka', [PeriodeController::class, 'buka'])->name('periode.buka');
        Route::post('/jurnal/{jurnal}/setujui', [JurnalController::class, 'setujui'])->name('jurnal.setujui');
        Route::post('/jurnal/{jurnal}/tolak', [JurnalController::class, 'tolak'])->name('jurnal.tolak');
        Route::post('/jurnal/{jurnal}/balik', [JurnalController::class, 'balik'])->name('jurnal.balik');
    });
});

// The kasir counts the till of their own clinic; that is all they see of the books
Route::middleware(['auth', 'role:Admin|Finance|Kasir'])->prefix('akuntansi/tutup-kasir')->name('akuntansi.tutup-kasir')->group(function () {
    Route::get('/', [TutupKasirController::class, 'index']);
    Route::get('/{kasBank}', [TutupKasirController::class, 'show'])->whereNumber('kasBank')->name('.show');
    Route::post('/{kasBank}', [TutupKasirController::class, 'simpan'])->whereNumber('kasBank')->name('.store');
    Route::post('/{tutupKasir}/jelaskan', [TutupKasirController::class, 'jelaskan'])->name('.jelaskan');
});

// Addresses of the old manual pages
Route::redirect('/finance/akun', '/akuntansi/akun');
Route::redirect('/finance/jurnal', '/akuntansi/jurnal');
