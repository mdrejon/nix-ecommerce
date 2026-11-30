<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum RefundMethod: string
{
    use HasOptions;

    case Wallet = 'wallet';
    case Original = 'original';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Wallet => __('Wallet'),
            self::Original => __('Original Payment Method'),
            self::Manual => __('Manual'),
        };
    }

    public function color(): string
    {
        return 'info';
    }
}
