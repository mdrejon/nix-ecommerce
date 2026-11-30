<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CategoryViewMode: string
{
    use HasOptions;

    case Grid = 'grid';
    case List = 'list';

    public function label(): string
    {
        return match ($this) {
            self::Grid => __('Grid'),
            self::List => __('List'),
        };
    }

    public function color(): string
    {
        return 'secondary';
    }
}
