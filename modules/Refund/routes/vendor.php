<?php

use Illuminate\Support\Facades\Route;
use Modules\Refund\Http\Controllers\Vendor\RefundController;

Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
Route::get('/refunds/{refund:number}', [RefundController::class, 'show'])->name('refunds.show');
Route::post('/refunds/{refund:number}/respond', [RefundController::class, 'respond'])->name('refunds.respond');
Route::post('/refunds/{refund:number}/messages', [RefundController::class, 'reply'])->name('refunds.reply');
