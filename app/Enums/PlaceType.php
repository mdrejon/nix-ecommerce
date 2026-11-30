<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PlaceType: string
{
    use HasOptions;

    case Home = 'home';
    case Office = 'office';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Home => __('Home'),
            self::Office => __('Office'),
            self::Other => __('Other'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Home => 'primary',
            self::Office => 'info',
            self::Other => 'secondary',
        };
    }
}
