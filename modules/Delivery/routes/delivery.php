<?php

use Illuminate\Support\Facades\Route;
use Modules\Delivery\Http\Controllers\Delivery\PanelController;
use Modules\Delivery\Http\Controllers\Delivery\WithdrawalController;

Route::get('/', [PanelController::class, 'index'])->name('index');
Route::put('/assignments/{assignment}/status', [PanelController::class, 'updateStatus'])->name('assignments.status');
Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
Route::post('/withdrawals/methods', [WithdrawalController::class, 'storeMethod'])->name('withdrawals.methods.store');
Route::post('/withdrawals', [WithdrawalController::class, 'store'])->name('withdrawals.store');
