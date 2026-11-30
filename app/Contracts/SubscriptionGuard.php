<?php

namespace App\Contracts;

interface SubscriptionGuard
{
    /**
     * Assert that the vendor can create a new product under their subscription plan.
     */
    public function assertCanCreateProduct(int|object $vendor): void;

    /**
     * Return the active plan's commission rate override for the vendor, or null if none applies.
     */
    public function commissionRateOverride(int|object $vendor): ?float;
}
