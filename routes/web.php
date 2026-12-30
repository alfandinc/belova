<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\SessionStatusController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RefreshActiveUserEmotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
| Login, home page and the module route files (routes/web/*.php).
| Run `php artisan route:cache` after editing: the routes are cached.
*/

// Home: login page for guests, otherwise the dashboard: header + the widgets the user's roles have permission for
// (config/dashboard_widgets.php, access via Admin Panel > Widget Dashboard). The old main menu is gone:
// every module is reachable from the shared sidebar (App\Support\Navigation\MainNavigation).
Route::get('/', function (Request $request) {
    if (!Auth::check()) {
        return view('auth.main_login', [
            'emotionOptions' => AuthController::emotionCatalog(),
        ]);
    }

    return app(DashboardController::class)->index($request);
})->name('dashboard.index');

// Single POST route for login processing (all forms submit here)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Still logged in? (partials.session_watch) Runs without a session so polling does not keep the session alive
Route::get('/session-status', SessionStatusController::class)
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        EnsureUserIsActive::class,
        RefreshActiveUserEmotion::class,
    ])
    ->name('session.status');

// Clinic choice session route
Route::post('/set-clinic-choice', [AuthController::class, 'setClinicChoice'])->name('set.clinic.choice');

Route::fallback(function () {
    if (!Auth::check()) {
        return redirect('/');
    }
    abort(404);
});

// One file per module
require __DIR__ . '/web/umum.php';
require __DIR__ . '/web/pencarian.php';
require __DIR__ . '/web/erm.php';
require __DIR__ . '/web/stok.php';
require __DIR__ . '/web/finance.php';
require __DIR__ . '/web/akuntansi.php';
require __DIR__ . '/web/marketing.php';
require __DIR__ . '/web/inventory.php';
require __DIR__ . '/web/hrd.php';
require __DIR__ . '/web/payroll.php';
require __DIR__ . '/web/kpi.php';
require __DIR__ . '/web/workdoc.php';
require __DIR__ . '/web/bcl.php';
require __DIR__ . '/web/rnd.php';
require __DIR__ . '/web/satusehat.php';
require __DIR__ . '/web/running.php';
require __DIR__ . '/web/admin.php';
