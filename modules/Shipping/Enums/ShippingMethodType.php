<?php

namespace Modules\Shipping\Enums;

use App\Enums\Concerns\HasOptions;

enum ShippingMethodType: string
{
    use HasOptions;

    case FlatRate = 'flat_rate';
    case FreeShipping = 'free_shipping';
    case LocalPickup = 'local_pickup';

    public function label(): string
    {
        return match ($this) {
            self::FlatRate => __('Flat Rate'),
            self::FreeShipping => __('Free Shipping'),
            self::LocalPickup => __('Local Pickup'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::FlatRate => 'primary',
            self::FreeShipping => 'success',
            self::LocalPickup => 'info',
        };
    }
}
