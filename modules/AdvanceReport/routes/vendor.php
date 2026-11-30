<?php

use Illuminate\Support\Facades\Route;
use Modules\AdvanceReport\Http\Controllers\Vendor\AdvanceReportController;

Route::prefix('advance-reports')->name('advance-reports.')->group(function (): void {
    Route::get('/', [AdvanceReportController::class, 'index'])->name('index');
    Route::get('/{report}', [AdvanceReportController::class, 'show'])->name('show');
    Route::get('/{report}/export', [AdvanceReportController::class, 'export'])->name('export');
});
