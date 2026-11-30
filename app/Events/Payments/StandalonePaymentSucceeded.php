<?php

namespace App\Events\Payments;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StandalonePaymentSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Payment $payment) {}
}
