<?php

use Illuminate\Support\Facades\Route;
use Modules\B2B\Http\Controllers\Storefront\QuoteController;

Route::prefix('b2b')->name('b2b.')->group(function (): void {
    Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
    Route::post('/quotes', [QuoteController::class, 'store'])->name('quotes.store');
});
