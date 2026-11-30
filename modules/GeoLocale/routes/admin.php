<?php

use Illuminate\Support\Facades\Route;
use Modules\GeoLocale\Http\Controllers\Admin\CityController;
use Modules\GeoLocale\Http\Controllers\Admin\CountryController;
use Modules\GeoLocale\Http\Controllers\Admin\LocationImportController;
use Modules\GeoLocale\Http\Controllers\Admin\LocationSettingsController;
use Modules\GeoLocale\Http\Controllers\Admin\StateController;

Route::prefix('locations')->name('locations.')->group(function (): void {
    Route::get('/countries', [CountryController::class, 'index'])->name('countries.index');
    Route::post('/countries', [CountryController::class, 'store'])->name('countries.store');
    Route::put('/countries/{country}', [CountryController::class, 'update'])->name('countries.update');
    Route::delete('/countries/{country}', [CountryController::class, 'destroy'])->name('countries.destroy');

    Route::get('/states', [StateController::class, 'index'])->name('states.index');
    Route::post('/states', [StateController::class, 'store'])->name('states.store');
    Route::put('/states/{state}', [StateController::class, 'update'])->name('states.update');
    Route::delete('/states/{state}', [StateController::class, 'destroy'])->name('states.destroy');

    Route::get('/cities', [CityController::class, 'index'])->name('cities.index');
    Route::post('/cities', [CityController::class, 'store'])->name('cities.store');
    Route::put('/cities/{city}', [CityController::class, 'update'])->name('cities.update');
    Route::delete('/cities/{city}', [CityController::class, 'destroy'])->name('cities.destroy');

    Route::get('/import', [LocationImportController::class, 'index'])->name('import.index');
    Route::post('/import', [LocationImportController::class, 'store'])->name('import.store');
});

Route::get('/geolocale', [LocationSettingsController::class, 'editGeolocale'])->name('geolocale.edit');
Route::put('/geolocale', [LocationSettingsController::class, 'updateGeolocale'])->name('geolocale.update');

Route::get('/address/setting', [LocationSettingsController::class, 'editAddress'])->name('address.settings.edit');
Route::put('/address/setting', [LocationSettingsController::class, 'updateAddress'])->name('address.settings.update');
