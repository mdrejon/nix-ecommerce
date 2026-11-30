<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Direction: string
{
    use HasOptions;

    case Credit = 'credit';
    case Debit = 'debit';

    public function label(): string
    {
        return match ($this) {
            self::Credit => __('Credit'),
            self::Debit => __('Debit'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Credit => 'success',
            self::Debit => 'danger',
        };
    }
}
