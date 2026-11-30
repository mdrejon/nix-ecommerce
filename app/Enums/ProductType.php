<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ProductType: string
{
    use HasOptions;

    case Simple = 'simple';
    case Variable = 'variable';
    case Grouped = 'grouped';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Simple => __('Simple'),
            self::Variable => __('Variable'),
            self::Grouped => __('Grouped'),
            self::External => __('External'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Simple => 'primary',
            self::Variable => 'info',
            self::Grouped => 'warning',
            self::External => 'secondary',
        };
    }
}
