<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AddressType: string
{
    use HasOptions;

    case Billing = 'billing';
    case Shipping = 'shipping';

    public function label(): string
    {
        return match ($this) {
            self::Billing => __('Billing'),
            self::Shipping => __('Shipping'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Billing => 'info',
            self::Shipping => 'primary',
        };
    }
}
