<?php

use Illuminate\Support\Facades\Route;
use Modules\B2B\Http\Controllers\Vendor\B2bController;

Route::prefix('b2b')->name('b2b.')->group(function (): void {
    Route::put('/products/{product}/tiers', [B2bController::class, 'syncTiers'])->name('tiers.sync');
    Route::get('/quotes', [B2bController::class, 'quotes'])->name('quotes.index');
    Route::put('/quotes/{quote}', [B2bController::class, 'updateQuoteStatus'])->name('quotes.update');
});
