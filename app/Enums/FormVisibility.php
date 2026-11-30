<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum FormVisibility: string
{
    use HasOptions;

    case Public = 'public';
    case Authenticated = 'authenticated';
    case Vendor = 'vendor';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Public => __('Public'),
            self::Authenticated => __('Authenticated Users'),
            self::Vendor => __('Vendors Only'),
            self::Customer => __('Customers Only'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
