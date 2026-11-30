<?php

use Illuminate\Support\Facades\Route;
use Modules\Affiliate\Http\Controllers\Admin\AffiliateController;

Route::prefix('affiliates')->name('affiliates.')->group(function (): void {
    Route::get('/', [AffiliateController::class, 'index'])->name('index');
    Route::post('/{affiliate}/approve', [AffiliateController::class, 'approve'])->name('approve');
    Route::post('/{affiliate}/suspend', [AffiliateController::class, 'suspend'])->name('suspend');
    Route::put('/{affiliate}/rate', [AffiliateController::class, 'updateRate'])->name('rate');

    Route::get('/referrals', [AffiliateController::class, 'referrals'])->name('referrals.index');
    Route::post('/referrals/{referral}/approve', [AffiliateController::class, 'approveReferral'])->name('referrals.approve');
    Route::post('/referrals/{referral}/reject', [AffiliateController::class, 'rejectReferral'])->name('referrals.reject');

    Route::get('/settings', [AffiliateController::class, 'settings'])->name('settings.edit');
    Route::put('/settings', [AffiliateController::class, 'updateSettings'])->name('settings.update');
});
