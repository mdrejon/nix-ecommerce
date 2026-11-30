<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PaymentTerms: string
{
    use HasOptions;

    case Net7 = 'net_7';
    case Net15 = 'net_15';
    case Net30 = 'net_30';
    case Net45 = 'net_45';
    case Net60 = 'net_60';
    case InAdvance = 'in_advance';
    case OnReceipt = 'on_receipt';
    case Cod = 'cod';

    public function label(): string
    {
        return match ($this) {
            self::Net7 => __('Net 7'),
            self::Net15 => __('Net 15'),
            self::Net30 => __('Net 30'),
            self::Net45 => __('Net 45'),
            self::Net60 => __('Net 60'),
            self::InAdvance => __('Payment In Advance'),
            self::OnReceipt => __('Payment On Receipt'),
            self::Cod => __('Cash On Delivery'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::InAdvance, self::OnReceipt, self::Cod => 'info',
            self::Net7, self::Net15, self::Net30, self::Net45, self::Net60 => 'secondary',
        };
    }
}
