<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PopupType: string
{
    use HasOptions;

    case Newsletter = 'newsletter';
    case Promo = 'promo';
    case Login = 'login';
    case Announcement = 'announcement';

    public function label(): string
    {
        return match ($this) {
            self::Newsletter => __('Newsletter'),
            self::Promo => __('Promotion'),
            self::Login => __('Login'),
            self::Announcement => __('Announcement'),
        };
    }

    public function color(): string
    {
        return 'primary';
    }
}
