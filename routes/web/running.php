<?php

use App\Http\Controllers\RunningController;
use Illuminate\Support\Facades\Route;

/*
| Belova Premiere Run. The /belovapremiererun pages are public (peserta look up their own ticket).
*/

Route::middleware('auth')->group(function () {
    // Running section (index only)
    Route::get('/running', [RunningController::class, 'index'])->name('running.index');
    Route::get('/running/data', [RunningController::class, 'data'])->name('running.data');
    Route::post('/running/import', [RunningController::class, 'import'])->name('running.import');
    Route::get('/running/export-csv', [RunningController::class, 'exportCsv'])->name('running.export_csv');
    Route::post('/running/verify', [RunningController::class, 'verify'])->name('running.verify');
    Route::post('/running/{id}/mark-email-sent', [RunningController::class, 'markEmailSent'])->name('running.mark_email_sent');
    Route::post('/running/{id}/toggle-email-sent', [RunningController::class, 'toggleEmailSent'])->name('running.toggle_email_sent');
    Route::get('/running/find', [RunningController::class, 'find'])->name('running.find');
    Route::get('/running/ticket/{id}', [RunningController::class, 'ticket'])->name('running.ticket');
    Route::get('/running/ticket-html/{id}', [RunningController::class, 'ticketHtml'])->name('running.ticket.html');
});

// Public-facing Belova Premiere Run page (no auth required)
Route::get('/belovapremiererun', function () {
    return view('belovapremiererun.index');
})->name('belovapremiererun.index');

// Public data endpoint for the Belova Premiere Run datatable
Route::get('/belovapremiererun/data', [RunningController::class, 'data'])->name('belovapremiererun.data');

// Public ticket HTML (fragment) for Belova Premiere Run, used by public page JS
Route::get('/belovapremiererun/ticket-html/{id}', [RunningController::class, 'publicTicketHtml'])->name('belovapremiererun.ticket_html');

// Public download route for generated ticket images (if available)
Route::get('/belovapremiererun/ticket-download/{id}', [RunningController::class, 'publicTicketImageDownload'])->name('belovapremiererun.ticket_download');

Route::middleware('auth')->group(function () {
    // Verify peserta with notes (AJAX)
    Route::post('/running/{id}/verify-with-notes', [RunningController::class, 'verifyWithNotes'])->name('running.verify_with_notes');

    // Store generated ticket image for peserta (called from UI after html2canvas)
    Route::post('/running/store-ticket-image', [RunningController::class, 'storeTicketImage'])->name('running.store_ticket_image');

    // Interstitial preview page for WhatsApp message (copies message and opens chat)
    Route::get('/running/wa-preview', [RunningController::class, 'waPreview'])->name('running.wa_preview');
});
