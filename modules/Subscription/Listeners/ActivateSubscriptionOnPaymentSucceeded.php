<?php

namespace Modules\Subscription\Listeners;

use App\Events\Payments\StandalonePaymentSucceeded;
use Modules\Subscription\Services\SubscriptionService;

class ActivateSubscriptionOnPaymentSucceeded
{
    public function __construct(protected SubscriptionService $subscriptions) {}

    public function handle(StandalonePaymentSucceeded $event): void
    {
        $this->subscriptions->activateFromPayment($event->payment);
    }
}
