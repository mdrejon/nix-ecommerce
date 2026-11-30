<?php

use Illuminate\Support\Facades\Route;
use Modules\Delivery\Http\Controllers\Admin\AssignmentController;
use Modules\Delivery\Http\Controllers\Admin\CarrierController;
use Modules\Delivery\Http\Controllers\Admin\DeliverySettingsController;
use Modules\Delivery\Http\Controllers\Admin\WithdrawalController;

Route::prefix('delivery')->name('delivery.')->group(function (): void {
    // Delivery Men (legacy path /delivery/carrier*)
    Route::get('/carrier', [CarrierController::class, 'index'])->name('carriers.index');
    Route::get('/carrier/create', [CarrierController::class, 'create'])->name('carriers.create');
    Route::post('/carrier', [CarrierController::class, 'store'])->name('carriers.store');
    Route::get('/carrier/{carrier}/edit', [CarrierController::class, 'edit'])->name('carriers.edit');
    Route::put('/carrier/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
    Route::delete('/carrier/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

    // Assignments
    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::put('/assignments/{assignment}/status', [AssignmentController::class, 'updateStatus'])->name('assignments.status');

    // Settings
    Route::get('/settings', [DeliverySettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [DeliverySettingsController::class, 'update'])->name('settings.update');

    // Withdrawals overview
    Route::get('/withdrawal', [WithdrawalController::class, 'index'])->name('withdrawals.index');
});
