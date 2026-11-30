<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TransferStatusInv: string
{
    use HasOptions;

    case Draft = 'draft';
    case InTransit = 'in_transit';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::InTransit => __('In Transit'),
            self::Received => __('Received'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::InTransit => 'info',
            self::Received => 'success',
            self::Cancelled => 'danger',
        };
    }
}
