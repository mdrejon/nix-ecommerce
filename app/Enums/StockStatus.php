<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum StockStatus: string
{
    use HasOptions;

    case InStock = 'in_stock';
    case OutOfStock = 'out_of_stock';
    case Backorder = 'backorder';

    public function label(): string
    {
        return match ($this) {
            self::InStock => __('In Stock'),
            self::OutOfStock => __('Out of Stock'),
            self::Backorder => __('On Backorder'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::InStock => 'success',
            self::OutOfStock => 'danger',
            self::Backorder => 'warning',
        };
    }
}
