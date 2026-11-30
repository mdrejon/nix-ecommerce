<?php

namespace App\Policies\Marketing;

use App\Models\Coupon;
use App\Models\User;
use App\Policies\Concerns\HandlesVendorOwnership;

class CouponPolicy
{
    use HandlesVendorOwnership;

    public function viewAny(User $user): bool
    {
        return $this->authorizeAdminOrVendor($user, 'marketing.view', 'vendor.coupons.view');
    }

    public function view(User $user, Coupon $coupon): bool
    {
        return $this->authorizeAdminOrVendor($user, 'marketing.view', 'vendor.coupons.view', $coupon);
    }

    public function create(User $user): bool
    {
        return $this->authorizeAdminOrVendor($user, 'marketing.create', 'vendor.coupons.create');
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $this->authorizeAdminOrVendor($user, 'marketing.edit', 'vendor.coupons.edit', $coupon);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $this->authorizeAdminOrVendor($user, 'marketing.delete', 'vendor.coupons.delete', $coupon);
    }
}
