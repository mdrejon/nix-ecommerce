<?php

use Illuminate\Support\Facades\Route;
use Modules\Refund\Http\Controllers\Admin\RefundController;

Route::get('/refund-requests', [RefundController::class, 'index'])->name('refunds.index');
Route::get('/refund-request/edit/{refund:number}', [RefundController::class, 'edit'])->name('refunds.edit');
Route::put('/refund-request/{refund:number}', [RefundController::class, 'update'])->name('refunds.update');
Route::post('/refund-request/{refund:number}/messages', [RefundController::class, 'reply'])->name('refunds.reply');
