<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum WithdrawalMethodType: string
{
    use HasOptions;

    case Bank = 'bank';
    case Paypal = 'paypal';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Bank => __('Bank Transfer'),
            self::Paypal => __('PayPal'),
            self::Bkash => __('bKash'),
            self::Nagad => __('Nagad'),
            self::Rocket => __('Rocket'),
            self::Other => __('Other'),
        };
    }

    public function color(): string
    {
        return 'primary';
    }
}
