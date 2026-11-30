<?php

use Illuminate\Support\Facades\Route;
use Modules\Shipping\Http\Controllers\Vendor\ShippingController;

Route::prefix('shipping')->name('shipping.')->group(function (): void {
    Route::get('/', [ShippingController::class, 'index'])->name('index');
    Route::post('/methods', [ShippingController::class, 'store'])->name('methods.store');
    Route::delete('/methods/{method}', [ShippingController::class, 'destroy'])->name('methods.destroy');
});
