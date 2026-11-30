<?php

namespace Modules\Shipping\Enums;

use App\Enums\Concerns\HasOptions;

enum FreeShippingRequirement: string
{
    use HasOptions;

    case None = 'none';
    case MinAmount = 'min_amount';
    case Coupon = 'coupon';
    case MinAmountOrCoupon = 'min_amount_or_coupon';
    case MinAmountAndCoupon = 'min_amount_and_coupon';

    public function label(): string
    {
        return match ($this) {
            self::None => __('No Requirement'),
            self::MinAmount => __('Minimum Order Amount'),
            self::Coupon => __('Valid Free Shipping Coupon'),
            self::MinAmountOrCoupon => __('Minimum Amount OR Coupon'),
            self::MinAmountAndCoupon => __('Minimum Amount AND Coupon'),
        };
    }

    public function color(): string
    {
        return 'success';
    }
}
