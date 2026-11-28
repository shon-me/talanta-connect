<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        $p = $user->permissions();

        return $p['admin'] || $p['staff'];
    }

    public function view(User $user, Role $role): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->permissions()['admin'];
    }

    public function update(User $user, Role $role): bool
    {
        return $user->permissions()['admin'];
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->permissions()['admin'];
    }
}