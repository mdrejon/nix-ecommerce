<?php

namespace App\Services\Vendor;

use App\Contracts\SubscriptionGuard;

class NullSubscriptionGuard implements SubscriptionGuard
{
    public function assertCanCreateProduct(int|object $vendor): void
    {
        // No subscription enforcement when Subscription module is disabled.
    }

    public function commissionRateOverride(int|object $vendor): ?float
    {
        return null;
    }
}
