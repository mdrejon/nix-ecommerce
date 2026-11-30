<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TrackingUrlMethod: string
{
    use HasOptions;

    case Append = 'append';
    case Template = 'template';

    public function label(): string
    {
        return match ($this) {
            self::Append => __('Append'),
            self::Template => __('Template'),
        };
    }

    public function color(): string
    {
        return 'secondary';
    }
}
