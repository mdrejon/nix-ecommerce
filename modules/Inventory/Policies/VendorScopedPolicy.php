<?php

namespace Modules\Inventory\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class VendorScopedPolicy
{
    abstract protected function adminViewPermission(): string;

    abstract protected function adminManagePermission(): string;

    abstract protected function vendorPermission(): string;

    public function viewAny(User $user): bool
    {
        return $this->canAdmin($user, $this->adminViewPermission())
            || $this->canVendor($user);
    }

    public function create(User $user): bool
    {
        return $this->canAdmin($user, $this->adminManagePermission())
            || $this->canVendor($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->canAccessRecord($user, $record, $this->adminViewPermission());
    }

    public function update(User $user, Model $record): bool
    {
        return $this->canAccessRecord($user, $record, $this->adminManagePermission());
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->canAccessRecord($user, $record, $this->adminManagePermission());
    }

    protected function canAdmin(User $user, string $permission): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']) || $user->can($permission);
    }

    protected function canVendor(User $user): bool
    {
        return $user->currentVendor() !== null && $user->can($this->vendorPermission());
    }

    protected function canAccessRecord(User $user, Model $record, string $adminPermission): bool
    {
        if ($this->canAdmin($user, $adminPermission)) {
            return true;
        }

        $vendor = $user->currentVendor();
        if ($vendor === null || ! $user->can($this->vendorPermission())) {
            return false;
        }

        $recordVendorId = $record->getAttribute('vendor_id');

        return $recordVendorId !== null && (int) $recordVendorId === (int) $vendor->id;
    }
}
