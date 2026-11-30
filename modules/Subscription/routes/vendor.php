<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscription\Http\Controllers\Vendor\MyPlanController;

Route::prefix('subscription')->name('subscription.')->group(function (): void {
    Route::get('/', [MyPlanController::class, 'index'])->name('index');
    Route::post('/subscribe', [MyPlanController::class, 'subscribe'])->name('subscribe');
});
