<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum EarningStatus: string
{
    use HasOptions;

    case None = 'none';
    case Pending = 'pending';
    case Released = 'released';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::None => __('None'),
            self::Pending => __('Pending'),
            self::Released => __('Released'),
            self::Reversed => __('Reversed'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'secondary',
            self::Pending => 'warning',
            self::Released => 'success',
            self::Reversed => 'danger',
        };
    }
}
