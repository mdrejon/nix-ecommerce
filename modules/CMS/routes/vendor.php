<?php

use Illuminate\Support\Facades\Route;
use Modules\CMS\Http\Controllers\Vendor\HomePageController;

Route::prefix('homes')->name('homes.')->group(function (): void {
    Route::get('/', [HomePageController::class, 'index'])->name('index');
    Route::get('/create', [HomePageController::class, 'create'])->name('create');
    Route::post('/', [HomePageController::class, 'store'])->name('store');
    Route::get('/edit/{page}', [HomePageController::class, 'edit'])->name('edit');
    Route::put('/{page}', [HomePageController::class, 'update'])->name('update');
    Route::get('/builder/{slug}', [HomePageController::class, 'builder'])->name('builder.show');
    Route::put('/builder/{slug}', [HomePageController::class, 'saveBuilder'])->name('builder.update');
});
