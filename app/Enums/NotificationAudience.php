<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum NotificationAudience: string
{
    use HasOptions;

    case Customer = 'customer';
    case Vendor = 'vendor';
    case Admin = 'admin';
    case DeliveryMan = 'delivery_man';

    public function label(): string
    {
        return match ($this) {
            self::Customer => __('Customer'),
            self::Vendor => __('Vendor'),
            self::Admin => __('Admin'),
            self::DeliveryMan => __('Delivery Man'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
