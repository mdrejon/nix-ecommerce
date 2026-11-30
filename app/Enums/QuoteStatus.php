<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum QuoteStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Quoted => __('Quoted'),
            self::Accepted => __('Accepted'),
            self::Rejected => __('Rejected'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Quoted => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }
}
