<?php

use Illuminate\Support\Facades\Route;
use Modules\BulkPayment\Http\Controllers\Admin\PaymentProofController;

Route::post('/orders/{number}/payment-proof/approve', [PaymentProofController::class, 'approve'])
    ->name('orders.payment-proof.approve');
Route::post('/orders/{number}/payment-proof/reject', [PaymentProofController::class, 'reject'])
    ->name('orders.payment-proof.reject');
