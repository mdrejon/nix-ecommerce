<?php

use Illuminate\Support\Facades\Route;
use Modules\Shipping\Http\Controllers\Admin\ShippingController;

Route::prefix('shippings')->name('shipping.')->group(function (): void {
    Route::get('/', [ShippingController::class, 'index'])->name('index');
    Route::get('/zones/create', [ShippingController::class, 'createZone'])->name('zones.create');
    Route::post('/zones', [ShippingController::class, 'storeZone'])->name('zones.store');
    Route::get('/zones/{zone}/edit', [ShippingController::class, 'editZone'])->name('zones.edit');
    Route::put('/zones/{zone}', [ShippingController::class, 'updateZone'])->name('zones.update');
    Route::delete('/zones/{zone}', [ShippingController::class, 'destroyZone'])->name('zones.destroy');

    Route::post('/zones/{zone}/methods', [ShippingController::class, 'storeMethod'])->name('methods.store');
    Route::put('/methods/{method}', [ShippingController::class, 'updateMethod'])->name('methods.update');
    Route::delete('/methods/{method}', [ShippingController::class, 'destroyMethod'])->name('methods.destroy');

    Route::post('/classes', [ShippingController::class, 'storeClass'])->name('classes.store');
    Route::put('/classes/{shippingClass}', [ShippingController::class, 'updateClass'])->name('classes.update');
    Route::delete('/classes/{shippingClass}', [ShippingController::class, 'destroyClass'])->name('classes.destroy');

    Route::put('/settings', [ShippingController::class, 'updateSettings'])->name('settings.update');
});
