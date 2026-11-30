<?php

use Illuminate\Support\Facades\Route;
use Modules\Tax\Http\Controllers\Admin\TaxController;

Route::prefix('taxes')->name('taxes.')->group(function (): void {
    Route::get('/', [TaxController::class, 'index'])->name('index');
    Route::post('/classes', [TaxController::class, 'storeClass'])->name('classes.store');
    Route::put('/classes/{taxClass}', [TaxController::class, 'updateClass'])->name('classes.update');
    Route::delete('/classes/{taxClass}', [TaxController::class, 'destroyClass'])->name('classes.destroy');

    Route::post('/classes/{taxClass}/rates', [TaxController::class, 'storeRate'])->name('rates.store');
    Route::put('/rates/{rate}', [TaxController::class, 'updateRate'])->name('rates.update');
    Route::delete('/rates/{rate}', [TaxController::class, 'destroyRate'])->name('rates.destroy');

    Route::put('/settings', [TaxController::class, 'updateSettings'])->name('settings.update');
});
