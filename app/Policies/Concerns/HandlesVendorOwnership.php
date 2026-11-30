<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait HandlesVendorOwnership
{
    /**
     * Authorize an admin by permission, or a vendor by permission + vendor_id ownership.
     */
    protected function authorizeAdminOrVendor(
        User $user,
        string $adminPermission,
        string $vendorPermission,
        ?Model $subject = null,
    ): bool {
        if ($user->isAdmin()) {
            return $user->can($adminPermission);
        }

        if (! $user->isVendor() || ! $user->can($vendorPermission)) {
            return false;
        }

        if ($subject === null) {
            return $user->currentVendor() !== null;
        }

        $vendor = $user->currentVendor();

        return $vendor !== null && (int) ($subject->vendor_id ?? 0) === (int) $vendor->id;
    }
}
