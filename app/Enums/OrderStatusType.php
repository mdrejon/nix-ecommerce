<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum OrderStatusType: string
{
    use HasOptions;

    case Pending = 'pending';
    case Processing = 'processing';
    case OnHold = 'on_hold';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Processing => __('Processing'),
            self::OnHold => __('On Hold'),
            self::Shipped => __('Shipped'),
            self::Delivered => __('Delivered'),
            self::Completed => __('Completed'),
            self::Cancelled => __('Cancelled'),
            self::Refunded => __('Refunded'),
            self::Failed => __('Failed'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Processing => 'info',
            self::OnHold => 'secondary',
            self::Shipped => 'primary',
            self::Delivered, self::Completed => 'success',
            self::Cancelled, self::Failed => 'danger',
            self::Refunded => 'dark',
        };
    }
}
