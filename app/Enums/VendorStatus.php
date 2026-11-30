<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum VendorStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Active => __('Active'),
            self::Inactive => __('Inactive'),
            self::Rejected => __('Rejected'),
            self::Suspended => __('Suspended'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Inactive => 'secondary',
            self::Rejected, self::Suspended => 'danger',
        };
    }
}
