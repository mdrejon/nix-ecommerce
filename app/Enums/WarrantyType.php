<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum WarrantyType: string
{
    use HasOptions;

    case None = 'none';
    case Brand = 'brand';
    case Seller = 'seller';
    case International = 'international';

    public function label(): string
    {
        return match ($this) {
            self::None => __('No Warranty'),
            self::Brand => __('Brand Warranty'),
            self::Seller => __('Seller Warranty'),
            self::International => __('International Warranty'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'secondary',
            self::Brand => 'primary',
            self::Seller => 'info',
            self::International => 'success',
        };
    }
}
