<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Panel: string
{
    use HasOptions;

    case Admin = 'admin';
    case Vendor = 'vendor';
    case Storefront = 'storefront';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Admin'),
            self::Vendor => __('Vendor'),
            self::Storefront => __('Storefront'),
            self::Delivery => __('Delivery'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Vendor => 'info',
            self::Storefront => 'success',
            self::Delivery => 'warning',
        };
    }
}
