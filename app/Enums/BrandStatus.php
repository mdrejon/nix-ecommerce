<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BrandStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Inactive => __('Inactive'),
            self::Pending => __('Pending'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'secondary',
            self::Pending => 'warning',
        };
    }
}
