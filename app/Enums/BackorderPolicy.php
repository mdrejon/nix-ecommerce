<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BackorderPolicy: string
{
    use HasOptions;

    case No = 'no';
    case Notify = 'notify';
    case Yes = 'yes';

    public function label(): string
    {
        return match ($this) {
            self::No => __('Do not allow'),
            self::Notify => __('Allow, but notify customer'),
            self::Yes => __('Allow'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::No => 'secondary',
            self::Notify => 'warning',
            self::Yes => 'success',
        };
    }
}
