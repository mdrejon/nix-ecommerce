<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CouponScope: string
{
    use HasOptions;

    case All = 'all';
    case Products = 'products';
    case Categories = 'categories';
    case Vendors = 'vendors';

    public function label(): string
    {
        return match ($this) {
            self::All => __('All Products'),
            self::Products => __('Specific Products'),
            self::Categories => __('Specific Categories'),
            self::Vendors => __('Specific Vendors'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
