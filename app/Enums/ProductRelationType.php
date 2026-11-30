<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ProductRelationType: string
{
    use HasOptions;

    case Related = 'related';
    case Upsell = 'upsell';
    case CrossSell = 'cross_sell';

    public function label(): string
    {
        return match ($this) {
            self::Related => __('Related'),
            self::Upsell => __('Upsell'),
            self::CrossSell => __('Cross-Sell'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
