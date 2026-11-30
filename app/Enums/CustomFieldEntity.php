<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CustomFieldEntity: string
{
    use HasOptions;

    case Product = 'product';
    case Order = 'order';
    case User = 'user';
    case Vendor = 'vendor';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Product => __('Product'),
            self::Order => __('Order'),
            self::User => __('User'),
            self::Vendor => __('Vendor'),
            self::Customer => __('Customer'),
        };
    }

    public function color(): string
    {
        return 'primary';
    }
}
