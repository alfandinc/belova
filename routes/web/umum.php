<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuMenuController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DailyJournalController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\WidgetController;
use App\Support\SystemUpdates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Every logged-in user: chat, daily journal, buku menu, home dashboard widgets.
*/

Route::middleware('auth')->group(function () {
    Route::post('/user-emotions/heartbeat', [AuthController::class, 'heartbeatEmotion'])->name('user-emotions.heartbeat');
    Route::post('/user-emotions/update', [AuthController::class, 'updateEmotion'])->name('user-emotions.update');

    // Riwayat "Informasi Update" (topbar ⓘ): content of an older release, loaded into the modal
    Route::get('/riwayat-update/{versi}', function (string $versi) {
        abort_unless(SystemUpdates::cari($versi), 404);
        return response(view(SystemUpdates::view($versi))->render())
            ->header('Cache-Control', 'private, max-age=3600');
    })->where('versi', '\d{4}-\d{2}-\d{2}')->name('system-updates.show');
    Route::get('/chat/avatar/{user}', [ChatController::class, 'avatar'])->name('chat.avatar');
    Route::get('/chat/users', [ChatController::class, 'users'])->name('chat.users');
    Route::get('/chat/incoming', [ChatController::class, 'incoming'])->name('chat.incoming');
    Route::get('/chat/conversations/{user}', [ChatController::class, 'conversation'])->name('chat.conversation');
    Route::post('/chat/conversations/{user}', [ChatController::class, 'store'])->name('chat.store');

    // Jadwal viewer modal (HTML + script), loaded on demand from the sidebar instead of being embedded in every page
    Route::get('/jadwal-viewer', fn () => view('partials.jadwal_viewer'))->name('jadwal.viewer');

    // Current CSRF token for pages left open long (partials.csrf_refresh): keeps the session alive and fixes 419
    Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]))->name('csrf.token');

    // Buku Menu (accessible for all authenticated users)
    Route::get('/buku-menu', [BukuMenuController::class, 'index'])->name('buku-menu.index');
    Route::get('/buku-menu/data', [BukuMenuController::class, 'data'])->name('buku-menu.data');
    Route::get('/buku-menu/tindakan-data', [BukuMenuController::class, 'tindakanData'])->name('buku-menu.tindakan-data');
    Route::get('/buku-menu/labtest-data', [BukuMenuController::class, 'labtestData'])->name('buku-menu.labtest-data');

    // Daily Journal (accessible for all authenticated users)
    Route::get('/daily-journal', [DailyJournalController::class, 'index'])->name('daily-journal.index');
    Route::get('/daily-journal/modal', [DailyJournalController::class, 'modal'])->name('daily-journal.modal');
    Route::get('/daily-journal/tasks', [DailyJournalController::class, 'tasks'])->name('daily-journal.tasks');
    Route::get('/daily-journal/team', [DailyJournalController::class, 'team'])->name('daily-journal.team');
    Route::get('/daily-journal/team/{member}/tasks', [DailyJournalController::class, 'teamTasks'])->name('daily-journal.team.tasks');
    Route::get('/daily-journal/recurrences', [DailyJournalController::class, 'recurrenceIndex'])->name('daily-journal.recurrences');
    Route::delete('/daily-journal/recurrences/{recurrence}', [DailyJournalController::class, 'recurrenceDestroy'])->name('daily-journal.recurrences.destroy');
    Route::post('/daily-journal/report', [DailyJournalController::class, 'report'])->name('daily-journal.report');
    Route::get('/daily-journal/reminders', [DailyJournalController::class, 'reminders'])->name('daily-journal.reminders');
    Route::post('/daily-journal/reminders/read', [DailyJournalController::class, 'readReminders'])->name('daily-journal.reminders.read');
    Route::get('/daily-journal/updates', [DailyJournalController::class, 'updates'])->name('daily-journal.updates');
    Route::post('/daily-journal', [DailyJournalController::class, 'store'])->name('daily-journal.store');
    Route::patch('/daily-journal/{dailyJournalTask}', [DailyJournalController::class, 'update'])->name('daily-journal.update');
    Route::delete('/daily-journal/{dailyJournalTask}', [DailyJournalController::class, 'destroy'])->name('daily-journal.destroy');

    // Old dashboard URL: the dashboard now lives on "/"
    Route::get('/dashboard', fn (Request $request) => redirect()->route('dashboard.index', $request->query()));

    // One home widget's HTML, loaded by the dashboard after the page is shown (access checked per widget)
    Route::get('/dashboard/widget/{key}', [DashboardController::class, 'widget'])->name('dashboard.widget');

    // Sumber Omset > "Lihat semua": every sold item of one category with its clinic split (AJAX)
    Route::get('/dashboard/omset-items', [DashboardController::class, 'omsetItems'])->name('dashboard.omset-items');

    // Tindakan / Obat & Produk / Lab Terlaris > click an item: sales per month and buyers per wilayah (AJAX)
    Route::get('/dashboard/item-detail', [DashboardController::class, 'itemDetail'])->name('dashboard.item-detail');

    // Kinerja Dokter > click a doctor: services, items, trend and patients of that doctor (AJAX)
    Route::get('/dashboard/dokter-detail', [DashboardController::class, 'dokterDetail'])->name('dashboard.dokter-detail');

    // Kinerja Dokter > "Head to head": 2–3 doctors side by side (AJAX)
    Route::get('/dashboard/dokter-compare', [DashboardController::class, 'dokterCompare'])->name('dashboard.dokter-compare');

    // Dashboard widgets/settings admin area
    Route::prefix('dashboard')->middleware('role:Admin|Ceo|Head Manager')->group(function () {
        Route::get('widgets', [WidgetController::class, 'index'])->name('dashboard.widgets.index');
        Route::post('widgets/access', [WidgetController::class, 'toggle'])->name('dashboard.widgets.toggle');
    });
});
