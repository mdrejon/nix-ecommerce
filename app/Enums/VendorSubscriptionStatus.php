<?php

namespace App\Enums;

enum VendorSubscriptionStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case GracePeriod = 'grace_period';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
