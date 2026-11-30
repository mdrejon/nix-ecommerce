<?php

use Illuminate\Support\Facades\Route;
use Modules\GeoLocale\Http\Controllers\PublicLocationController;

Route::prefix('ajax/locations')->name('ajax.locations.')->group(function (): void {
    Route::get('/countries', [PublicLocationController::class, 'countries'])->name('countries');
    Route::get('/states', [PublicLocationController::class, 'states'])->name('states');
    Route::get('/cities', [PublicLocationController::class, 'cities'])->name('cities');
    Route::get('/detected', [PublicLocationController::class, 'detected'])->name('detected');
});
