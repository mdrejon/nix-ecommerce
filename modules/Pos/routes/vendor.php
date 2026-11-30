<?php

use Illuminate\Support\Facades\Route;
use Modules\Pos\Http\Controllers\Vendor\PosController;

Route::prefix('pos')->name('pos.')->group(function (): void {
    Route::get('/', [PosController::class, 'index'])->name('index');
    Route::get('/products', [PosController::class, 'products'])->name('products');
    Route::post('/sessions/open', [PosController::class, 'openSession'])->name('sessions.open');
    Route::post('/sessions/{session}/close', [PosController::class, 'closeSession'])->name('sessions.close');
    Route::post('/customers', [PosController::class, 'storeCustomer'])->name('customers.store');
    Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
    Route::get('/receipt/{number}', [PosController::class, 'receipt'])->name('receipt');
});
