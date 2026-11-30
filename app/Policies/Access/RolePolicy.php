<?php

namespace App\Policies\Access;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->can('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->isAdmin() && $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() && $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isAdmin() && $user->can('roles.edit');
    }

    public function delete(User $user, Role $role): bool
    {
        if ($role->is_system) {
            return false;
        }

        return $user->isAdmin() && $user->can('roles.delete');
    }
}
