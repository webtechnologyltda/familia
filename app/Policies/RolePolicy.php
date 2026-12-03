<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_role');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('view_role');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Super Administrador');
    }

    public function update(User $user, Role $role): bool
    {
        return $this->create($user) && ! $role->isSuperAdministrator();
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->create($user) && ! $role->isSystem() && ! $role->users()->exists();
    }
}
