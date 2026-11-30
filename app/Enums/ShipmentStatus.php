<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ShipmentStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Shipped = 'shipped';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Shipped => __('Shipped'),
            self::InTransit => __('In Transit'),
            self::Delivered => __('Delivered'),
            self::Returned => __('Returned'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Shipped, self::InTransit => 'info',
            self::Delivered => 'success',
            self::Returned => 'danger',
        };
    }
}
