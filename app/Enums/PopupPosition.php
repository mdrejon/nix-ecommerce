<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PopupPosition: string
{
    use HasOptions;

    case Center = 'center';
    case BottomLeft = 'bottom_left';
    case BottomRight = 'bottom_right';
    case Top = 'top';

    public function label(): string
    {
        return match ($this) {
            self::Center => __('Center'),
            self::BottomLeft => __('Bottom Left'),
            self::BottomRight => __('Bottom Right'),
            self::Top => __('Top'),
        };
    }

    public function color(): string
    {
        return 'secondary';
    }
}
