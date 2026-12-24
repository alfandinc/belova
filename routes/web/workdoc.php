<?php

use App\Http\Controllers\AkreditasiController;
use App\Http\Controllers\Insiden\LaporanInsidenController;
use App\Http\Controllers\WorkdocDashboardController;
use App\Http\Controllers\Workdoc\DisposisiController;
use App\Http\Controllers\Workdoc\DocumentController;
use App\Http\Controllers\Workdoc\FolderController;
use App\Http\Controllers\Workdoc\KemitraanController;
use App\Http\Controllers\Workdoc\MemorandumController;
use App\Http\Controllers\Workdoc\NotulensiRapatController;
use App\Http\Controllers\Workdoc\SuratKeluarController;
use Illuminate\Support\Facades\Route;

/*
| Dokumen Kerja: dokumen, notulensi, memorandum, surat keluar, akreditasi, insiden.
*/

Route::middleware('auth')->group(function () {
    // Akreditasi has been merged into Dokumen Kerja (Workdoc); keep old links working
    Route::get('/akreditasi/{path?}', function ($path = null) {
        return redirect('/workdoc/akreditasi' . ($path ? '/' . $path : ''));
    })->where('path', '.*')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin');

    // Laporan Insiden has been merged into Dokumen Kerja (Workdoc); keep old links working
    Route::get('/insiden/{path?}', function ($path = null) {
        return redirect('/workdoc/insiden/laporan_insiden' . ($path && $path !== 'laporan_insiden' ? '/' . preg_replace('#^laporan_insiden/#', '', $path) : ''));
    })->where('path', '.*')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin');
});

Route::prefix('workdoc')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')->group(function () {
    Route::get('/', [WorkdocDashboardController::class, 'index'])->name('workdoc.dashboard');
    Route::get('/documents', [DocumentController::class, 'index'])->name('workdoc.documents.index');

    // AJAX route for folder contents
    Route::get('/documents/folder/{folder_id}/contents', [DocumentController::class, 'getFolderContents'])->name('documents.folder.contents');

    // File operations
    Route::post('/documents', [DocumentController::class, 'store'])->name('workdoc.documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('workdoc.documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('workdoc.documents.destroy');

    // Folder operations
    Route::post('/folders', [FolderController::class, 'store'])->name('workdoc.folders.store');
    Route::get('/folders/{folder}/download', [DocumentController::class, 'downloadFolder'])->name('workdoc.folders.download');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->name('workdoc.folders.destroy');
    Route::put('/folders/{folder}', [FolderController::class, 'rename'])->name('workdoc.folders.rename');
    Route::put('/documents/{document}', [DocumentController::class, 'rename'])->name('documents.rename');
    // Optionally, add a preview route if you want to serve files securely
    // Notulensi Rapat routes
    Route::get('/notulensi-rapat', [NotulensiRapatController::class, 'index'])->name('workdoc.notulensi-rapat.index');
    Route::get('/notulensi-rapat/create', [NotulensiRapatController::class, 'create'])->name('workdoc.notulensi-rapat.create');
    Route::post('/notulensi-rapat', [NotulensiRapatController::class, 'store'])->name('workdoc.notulensi-rapat.store');
    Route::get('/notulensi-rapat/{id}', [NotulensiRapatController::class, 'show'])->name('workdoc.notulensi-rapat.show');
    // To-Do routes for Notulensi Rapat
    Route::get('/notulensi-rapat/{id}/todos', [NotulensiRapatController::class, 'todos'])->name('workdoc.notulensi-rapat.todos');
    Route::post('/notulensi-rapat/{id}/todos', [NotulensiRapatController::class, 'storeTodo'])->name('workdoc.notulensi-rapat.todos.store');
    Route::delete('/notulensi-rapat/{notulensiId}/todos/{todoId}', [NotulensiRapatController::class, 'deleteTodo'])->name('workdoc.notulensi-rapat.todos.delete');
    Route::post('/notulensi-rapat/{notulensiId}/todos/{todoId}/approve', [NotulensiRapatController::class, 'approveTodo'])->name('workdoc.notulensi-rapat.todos.approve');
    // Update notulensi (AJAX)
    Route::put('/notulensi-rapat/{id}', [NotulensiRapatController::class, 'update'])->name('workdoc.notulensi-rapat.update');

    // Kemitraan (Workdoc) - CRUD via modal + DataTable
    Route::get('/kemitraan', [KemitraanController::class, 'index'])->name('workdoc.kemitraan.index');
    Route::get('/kemitraan/data', [KemitraanController::class, 'data'])->name('workdoc.kemitraan.data');
    Route::post('/kemitraan', [KemitraanController::class, 'store'])->name('workdoc.kemitraan.store');
    Route::get('/kemitraan/{id}', [KemitraanController::class, 'show'])->name('workdoc.kemitraan.show');
    Route::put('/kemitraan/{id}', [KemitraanController::class, 'update'])->name('workdoc.kemitraan.update');
    Route::delete('/kemitraan/{id}', [KemitraanController::class, 'destroy'])->name('workdoc.kemitraan.destroy');

    // Workdoc Memorandum routes
    Route::get('/memorandums', [MemorandumController::class, 'index'])->name('workdoc.memorandum.index');
    Route::get('/memorandums/create', [MemorandumController::class, 'create'])->name('workdoc.memorandum.create');
    Route::get('/memorandums/data', [MemorandumController::class, 'data'])->name('workdoc.memorandum.data');
    Route::get('/memorandums/generate-number', [MemorandumController::class, 'generateNumber'])->name('workdoc.memorandum.generate_number');
    Route::post('/memorandums', [MemorandumController::class, 'store'])->name('workdoc.memorandum.store');
    Route::get('/memorandums/{memorandum}', [MemorandumController::class, 'show'])->name('workdoc.memorandum.show');
    Route::get('/memorandums/{memorandum}/edit', [MemorandumController::class, 'edit'])->name('workdoc.memorandum.edit');
    Route::get('/memorandums/{memorandum}/print-pdf', [MemorandumController::class, 'printPdf'])->name('workdoc.memorandum.print_pdf');
    Route::put('/memorandums/{memorandum}', [MemorandumController::class, 'update'])->name('workdoc.memorandum.update');
    Route::delete('/memorandums/{memorandum}', [MemorandumController::class, 'destroy'])->name('workdoc.memorandum.destroy');
    // Dokumen pendukung
    Route::post('/memorandums/{memorandum}/dokumen', [MemorandumController::class, 'uploadDokumen'])->name('workdoc.memorandum.dokumen.upload');
    Route::get('/memorandums/{memorandum}/dokumen', [MemorandumController::class, 'viewDokumen'])->name('workdoc.memorandum.dokumen.view');
    // Disposisi endpoints
    Route::get('/disposisi/divisions', [DisposisiController::class, 'divisions'])->name('workdoc.disposisi.divisions');
    Route::post('/disposisi', [DisposisiController::class, 'store'])->name('workdoc.disposisi.store');
    Route::put('/disposisi/{disposisi}', [DisposisiController::class, 'update'])->name('workdoc.disposisi.update');
    Route::get('/disposisi/memorandums/{memorandum}/latest', [DisposisiController::class, 'latestForMemorandum'])->name('workdoc.disposisi.latest');
    Route::get('/disposisi/{disposisi}/print-pdf', [DisposisiController::class, 'printPdf'])->name('workdoc.disposisi.print_pdf');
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

// Workdoc - Surat Keluar
Route::prefix('workdoc')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin')->group(function () {
    Route::get('/surat-keluar', [SuratKeluarController::class, 'index'])->name('workdoc.surat-keluar.index');
    Route::get('/surat-keluar/list', [SuratKeluarController::class, 'list'])->name('workdoc.surat-keluar.list');
    // generator route (role-protected) - placed before parameterized routes
    Route::get('/surat-keluar/generate-number', [SuratKeluarController::class, 'generateNumber'])->name('workdoc.surat-keluar.generate_number');
    // jenis surat list for select2 / select
    Route::get('/surat-jenis/list', [SuratKeluarController::class, 'jenisList'])->name('workdoc.surat-jenis.list');
    Route::get('/surat-diajukan-for/list', [SuratKeluarController::class, 'diajukanForList'])->name('workdoc.surat-diajukan-for.list');
    Route::post('/surat-keluar', [SuratKeluarController::class, 'store'])->name('workdoc.surat-keluar.store');
    Route::post('/surat-keluar/{id}/done', [SuratKeluarController::class, 'done'])->name('workdoc.surat-keluar.done');
    Route::get('/surat-keluar/{id}', [SuratKeluarController::class, 'show'])->name('workdoc.surat-keluar.show');
    Route::put('/surat-keluar/{id}', [SuratKeluarController::class, 'update'])->name('workdoc.surat-keluar.update');
    Route::delete('/surat-keluar/{id}', [SuratKeluarController::class, 'destroy'])->name('workdoc.surat-keluar.destroy');
    Route::get('/surat-keluar/{id}/download', [SuratKeluarController::class, 'download'])->name('workdoc.surat-keluar.download');
});
