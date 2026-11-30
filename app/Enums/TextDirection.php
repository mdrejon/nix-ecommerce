<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TextDirection: string
{
    use HasOptions;

    case Ltr = 'ltr';
    case Rtl = 'rtl';

    public function label(): string
    {
        return match ($this) {
            self::Ltr => __('Left to Right (LTR)'),
            self::Rtl => __('Right to Left (RTL)'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Ltr => 'primary',
            self::Rtl => 'info',
        };
    }
}
