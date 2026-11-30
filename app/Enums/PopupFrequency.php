<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PopupFrequency: string
{
    use HasOptions;

    case EveryVisit = 'every_visit';
    case OncePerSession = 'once_per_session';
    case Once = 'once';

    public function label(): string
    {
        return match ($this) {
            self::EveryVisit => __('Every Visit'),
            self::OncePerSession => __('Once Per Session'),
            self::Once => __('Once'),
        };
    }

    public function color(): string
    {
        return 'secondary';
    }
}
