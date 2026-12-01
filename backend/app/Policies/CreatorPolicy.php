<?php

namespace App\Policies;

use App\Models\Creator;
use App\Models\User;

class CreatorPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['ADMINISTRATOR', 'STAFF', 'BRAND', 'CREATOR'], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Creator $creator): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Creator $creator): bool
    {
        return $user->id === $creator->user_id;
    }
}
