<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ProductStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Rejected = 'rejected';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::PendingReview => __('Pending Review'),
            self::Published => __('Published'),
            self::Rejected => __('Rejected'),
            self::Inactive => __('Inactive'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingReview => 'warning',
            self::Published => 'success',
            self::Rejected => 'danger',
            self::Inactive => 'dark',
        };
    }
}
