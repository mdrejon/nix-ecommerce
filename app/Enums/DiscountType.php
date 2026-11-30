<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum DiscountType: string
{
    use HasOptions;

    case Percentage = 'percentage';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => __('Percentage'),
            self::Fixed => __('Fixed Amount'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Percentage => 'info',
            self::Fixed => 'primary',
        };
    }
}
