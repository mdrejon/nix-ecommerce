<?php

namespace App\Policies\Access;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin() && $actor->can('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->can('users.view');
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin() && $actor->can('users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->can('users.edit');
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        return $actor->isAdmin() && $actor->can('users.delete');
    }

    public function impersonate(User $actor, User $target): bool
    {
        if ($actor->id === $target->id || $target->isAdmin()) {
            return false;
        }

        return $actor->isAdmin() && $actor->can('users.impersonate');
    }
}
