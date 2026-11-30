<?php

namespace Modules\Shipping\Enums;

use App\Enums\Concerns\HasOptions;

enum ShippingCostType: string
{
    use HasOptions;

    case PerOrder = 'per_order';
    case PerItem = 'per_item';
    case PerWeight = 'per_weight';
    case Percent = 'percent';

    public function label(): string
    {
        return match ($this) {
            self::PerOrder => __('Per Order'),
            self::PerItem => __('Per Item'),
            self::PerWeight => __('Per Weight Unit'),
            self::Percent => __('Percentage of Subtotal'),
        };
    }

    public function color(): string
    {
        return 'secondary';
    }
}
