<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum FormType: string
{
    use HasOptions;

    case KycVendor = 'kyc_vendor';
    case KycCustomer = 'kyc_customer';
    case Contact = 'contact';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::KycVendor => __('Vendor KYC'),
            self::KycCustomer => __('Customer KYC'),
            self::Contact => __('Contact Form'),
            self::Custom => __('Custom Form'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::KycVendor, self::KycCustomer => 'warning',
            self::Contact => 'info',
            self::Custom => 'primary',
        };
    }
}
