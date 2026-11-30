<?php

use Illuminate\Support\Facades\Route;
use Modules\Report\Http\Controllers\Admin\ReportController;

Route::prefix('reports')->name('reports.')->group(function (): void {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/export', [ReportController::class, 'export'])->name('export');
});
