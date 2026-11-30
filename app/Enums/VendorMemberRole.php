<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum VendorMemberRole: string
{
    use HasOptions;

    case Owner = 'owner';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => __('Owner'),
            self::Staff => __('Staff'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Staff => 'info',
        };
    }
}
