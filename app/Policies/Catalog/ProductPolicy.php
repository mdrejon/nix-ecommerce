<?php

namespace App\Policies\Catalog;

use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\HandlesVendorOwnership;

class ProductPolicy
{
    use HandlesVendorOwnership;

    public function viewAny(User $user): bool
    {
        return $this->authorizeAdminOrVendor($user, 'products.view', 'vendor.products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $this->authorizeAdminOrVendor($user, 'products.view', 'vendor.products.view', $product);
    }

    public function create(User $user): bool
    {
        return $this->authorizeAdminOrVendor($user, 'products.create', 'vendor.products.create');
    }

    public function update(User $user, Product $product): bool
    {
        return $this->authorizeAdminOrVendor($user, 'products.edit', 'vendor.products.edit', $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->authorizeAdminOrVendor($user, 'products.delete', 'vendor.products.delete', $product);
    }

    public function approve(User $user, Product $product): bool
    {
        return $user->isAdmin() && $user->can('products.approve');
    }
}
