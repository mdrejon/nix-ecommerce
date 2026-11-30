<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SubscriberStatus: string
{
    use HasOptions;

    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';

    public function label(): string
    {
        return match ($this) {
            self::Subscribed => __('Subscribed'),
            self::Unsubscribed => __('Unsubscribed'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Subscribed => 'success',
            self::Unsubscribed => 'secondary',
        };
    }
}
