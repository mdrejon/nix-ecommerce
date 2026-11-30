<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum RefundStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case VendorAccepted = 'vendor_accepted';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::VendorAccepted => __('Vendor Accepted'),
            self::Accepted => __('Accepted'),
            self::Declined => __('Declined'),
            self::Refunded => __('Refunded'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::VendorAccepted, self::Accepted => 'info',
            self::Declined, self::Cancelled => 'danger',
            self::Refunded => 'success',
        };
    }
}
