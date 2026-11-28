<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        $p = $user->permissions();
        return $p['admin'] || $p['staff'];
    }

    public function view(User $user, User $model): bool
    {
        return $user->id === $model->id || $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->permissions()['admin'];
    }

    public function update(User $user, User $model): bool
    {
        return $user->id === $model->id || $user->permissions()['admin'];
    }

    public function deactivate(User $user, User $model): bool
    {
        return $user->permissions()['admin'] && $user->id !== $model->id;
    }

    public function delete(User $user, User $model): bool
    {
        return $user->permissions()['admin'] && $user->id !== $model->id;
    }
}
