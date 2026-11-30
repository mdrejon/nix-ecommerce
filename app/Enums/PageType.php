<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PageType: string
{
    use HasOptions;

    case Page = 'page';
    case Home = 'home';

    public function label(): string
    {
        return match ($this) {
            self::Page => __('Page'),
            self::Home => __('Home Page'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Page => 'secondary',
            self::Home => 'primary',
        };
    }
}
