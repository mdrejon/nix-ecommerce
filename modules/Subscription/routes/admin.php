<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscription\Http\Controllers\Admin\SubscriptionController;

Route::prefix('subscriptions')->name('subscriptions.')->group(function (): void {
    Route::get('/', [SubscriptionController::class, 'index'])->name('index');
    Route::post('/plans', [SubscriptionController::class, 'storePlan'])->name('plans.store');
    Route::put('/plans/{plan}', [SubscriptionController::class, 'updatePlan'])->name('plans.update');
    Route::delete('/plans/{plan}', [SubscriptionController::class, 'destroyPlan'])->name('plans.destroy');
    Route::put('/settings', [SubscriptionController::class, 'updateSettings'])->name('settings.update');
});
