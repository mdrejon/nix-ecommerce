<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum OtpChannel: string
{
    use HasOptions;

    case Email = 'email';
    case Sms = 'sms';

    public function label(): string
    {
        return match ($this) {
            self::Email => __('Email'),
            self::Sms => __('SMS'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Email => 'primary',
            self::Sms => 'info',
        };
    }
}
