<?php

use Illuminate\Support\Facades\Route;
use Modules\Refund\Http\Controllers\Account\RefundController;

Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
Route::post('/refunds', [RefundController::class, 'store'])->name('refunds.store');
Route::get('/refunds/{refund:number}', [RefundController::class, 'show'])->name('refunds.show');
Route::post('/refunds/{refund:number}/messages', [RefundController::class, 'reply'])->name('refunds.reply');
