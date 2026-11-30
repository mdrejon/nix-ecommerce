<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum OrderChannel: string
{
    use HasOptions;

    case Web = 'web';
    case Pos = 'pos';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Web => __('Web'),
            self::Pos => __('POS'),
            self::Admin => __('Admin'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Web => 'primary',
            self::Pos => 'info',
            self::Admin => 'secondary',
        };
    }
}
