<?php

namespace App\Policies;

use App\Models\Creator;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CreatorPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        $p = $user->permissions();
        return $p['admin'] || $p['staff'];
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Creator $creator): bool
    {
        return $user->id === $creator->user_id || $this->viewAny($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Creator $creator): bool
    {
        return $user->id === $creator->user_id;
    }
}
