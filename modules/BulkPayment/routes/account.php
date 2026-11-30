<?php

use Illuminate\Support\Facades\Route;
use Modules\BulkPayment\Http\Controllers\Account\PaymentProofController;

Route::post('/orders/{number}/payment-proof', [PaymentProofController::class, 'store'])
    ->name('orders.payment-proof');
Route::post('/orders/bulk-pay', [PaymentProofController::class, 'bulkPay'])
    ->name('orders.bulk-pay');
