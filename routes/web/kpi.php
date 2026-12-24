<?php

use App\Http\Controllers\KPI\EvaluateeController;
use App\Http\Controllers\KPI\IndicatorController;
use App\Http\Controllers\KPI\KpiAssessmentController;
use App\Http\Controllers\KPI\KpiPeriodController;
use Illuminate\Support\Facades\Route;

/*
| KPI: indicator, periode, penilaian.
*/

Route::prefix('indicator')->name('indicator.')->middleware(['auth', 'role:Employee|Manager|Hrd|Ceo|Head Manager|Admin'])->group(function () {
    Route::get('/', [IndicatorController::class, 'index'])->name('index');
    Route::get('/meta', [IndicatorController::class, 'meta'])->name('meta');

    Route::get('/categories/data', [IndicatorController::class, 'categoryData'])->name('categories.data');
    Route::get('/categories/total', [IndicatorController::class, 'categoryTotal'])->name('categories.total');
    Route::post('/categories', [IndicatorController::class, 'storeCategory'])->name('categories.store');
    Route::get('/categories/{category}', [IndicatorController::class, 'showCategory'])->name('categories.show');
    Route::get('/categories/{category}/shared-indicators', [IndicatorController::class, 'sharedIndicators'])->name('categories.shared-indicators');
    Route::post('/categories/{category}/shared-indicators', [IndicatorController::class, 'sharedIndicatorsSave'])->name('categories.shared-indicators.save');
    Route::put('/categories/{category}', [IndicatorController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [IndicatorController::class, 'destroyCategory'])->name('categories.destroy');

    Route::get('/indicators/data', [IndicatorController::class, 'indicatorData'])->name('indicators.data');
    Route::get('/indicators/reset-preview', [IndicatorController::class, 'resetIndicatorsPreview'])->middleware('role:Hrd|Admin')->name('indicators.reset-preview');
    Route::post('/indicators/reset', [IndicatorController::class, 'resetIndicators'])->middleware('role:Hrd|Admin')->name('indicators.reset');
    Route::post('/indicators', [IndicatorController::class, 'storeIndicator'])->name('indicators.store');
    Route::get('/indicators/{indicator}', [IndicatorController::class, 'showIndicator'])->name('indicators.show');
    Route::put('/indicators/{indicator}', [IndicatorController::class, 'updateIndicator'])->name('indicators.update');
    Route::delete('/indicators/{indicator}', [IndicatorController::class, 'destroyIndicator'])->name('indicators.destroy');
    Route::get('/positions/{position}/editor', [IndicatorController::class, 'positionEditor'])->name('positions.editor');
    Route::get('/positions/{position}/mappings', [IndicatorController::class, 'positionMappings'])->name('positions.mappings');
    Route::post('/positions/{position}/mappings', [IndicatorController::class, 'positionMappingsUpdate'])->name('positions.mappings.update');
    Route::post('/positions/{position}/mappings/bulk', [IndicatorController::class, 'positionMappingsBulkUpdate'])->name('positions.mappings.bulk-update');
    Route::post('/positions/{position}/indicators', [IndicatorController::class, 'positionIndicatorsSave'])->name('positions.indicators.save');
    Route::get('/positions/data', [IndicatorController::class, 'positionData'])->name('positions.data');
    Route::post('/import/preview', [IndicatorController::class, 'importPreview'])->name('import.preview');
    Route::post('/import/commit', [IndicatorController::class, 'importCommit'])->name('import.commit');
});

// KPI Periods
Route::prefix('kpi/periods')->name('kpi.periods.')->middleware(['auth', 'role:Employee|Manager|Hrd|Ceo|Head Manager|Admin'])->group(function () {
    Route::get('/', [KpiPeriodController::class, 'index'])->name('index');
    Route::get('/data', [KpiPeriodController::class, 'data'])->name('data');
    Route::get('/{period}', [KpiPeriodController::class, 'show'])->name('show');
    Route::post('/', [KpiPeriodController::class, 'store'])->name('store');
    Route::put('/{period}', [KpiPeriodController::class, 'update'])->name('update');
    Route::delete('/{period}', [KpiPeriodController::class, 'destroy'])->name('destroy');
    Route::get('/{period}/start/preview', [KpiPeriodController::class, 'previewStart'])->name('start.preview');
    Route::get('/{period}/details', [KpiPeriodController::class, 'details'])->name('details');
    Route::post('/{period}/start', [KpiPeriodController::class, 'startAssessment'])->name('start');
    Route::post('/{period}/sync', [KpiPeriodController::class, 'syncAssessment'])->name('sync');
    Route::post('/{period}/open', [KpiPeriodController::class, 'openPeriod'])->name('open');
    Route::post('/{period}/close', [KpiPeriodController::class, 'closePeriod'])->name('close');
});

Route::middleware('auth')->group(function () {
    // My evaluatees - list pending assessments for logged-in employee
    Route::get('/kpi/evaluatees', [EvaluateeController::class, 'index'])->name('kpi.evaluatees.index');
    Route::get('/kpi/evaluatees/data', [EvaluateeController::class, 'data'])->name('kpi.evaluatees.data');

    // KPI assessments (KPI module) - fill and submit routes (used by Evaluatees modal)
    Route::get('/kpi/assessments/{assessment}', [KpiAssessmentController::class, 'fill'])->name('kpi.kpi_assessments.fill');
    Route::post('/kpi/assessments/{assessment}/submit', [KpiAssessmentController::class, 'submit'])->name('kpi.kpi_assessments.submit');
    Route::post('/kpi/assessments/{assessment}/apply-siblings', [KpiAssessmentController::class, 'applyToSiblings'])->name('kpi.kpi_assessments.apply_siblings');
});
