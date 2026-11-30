<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum DeliveryAssignmentStatus: string
{
    use HasOptions;

    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case PickedUp = 'picked_up';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Assigned => __('Assigned'),
            self::Accepted => __('Accepted'),
            self::PickedUp => __('Picked Up'),
            self::OnTheWay => __('On The Way'),
            self::Delivered => __('Delivered'),
            self::Failed => __('Failed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Assigned => 'secondary',
            self::Accepted, self::PickedUp, self::OnTheWay => 'info',
            self::Delivered => 'success',
            self::Failed, self::Cancelled => 'danger',
        };
    }
}
