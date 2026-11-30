<?php

namespace Modules\Subscription\Console;

use Illuminate\Console\Command;
use Modules\Subscription\Services\SubscriptionService;

class ExpireVendorSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Transition overdue vendor subscriptions to grace period or expired status.';

    public function handle(SubscriptionService $subscriptions): int
    {
        $stats = $subscriptions->expireOverdue();

        $this->info("Subscriptions updated: {$stats['entered_grace']} entered grace period, {$stats['expired']} expired.");

        return self::SUCCESS;
    }
}
