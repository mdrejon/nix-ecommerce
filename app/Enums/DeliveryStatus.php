<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum DeliveryStatus: string
{
    use HasOptions;

    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Sent => __('Sent'),
            self::Failed => __('Failed'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sent => 'success',
            self::Failed => 'danger',
        };
    }
}
