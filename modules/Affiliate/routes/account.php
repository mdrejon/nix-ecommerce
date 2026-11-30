<?php

use Illuminate\Support\Facades\Route;
use Modules\Affiliate\Http\Controllers\Account\AffiliateController;

Route::prefix('affiliate')->name('affiliate.')->group(function (): void {
    Route::get('/', [AffiliateController::class, 'index'])->name('index');
    Route::post('/apply', [AffiliateController::class, 'apply'])->name('apply');
    Route::post('/methods', [AffiliateController::class, 'storeMethod'])->name('methods.store');
    Route::post('/withdrawals', [AffiliateController::class, 'requestWithdrawal'])->name('withdrawals.store');
});
