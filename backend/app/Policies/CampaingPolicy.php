<?php

namespace App\Policies;

use App\Models\Campaing;
use App\Models\User;

class CampaingPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['BRAND', 'STAFF', 'ADMINISTRATOR'], true);
    }

    public function view(User $user, Campaing $campaing): bool
    {
        return in_array($user->role?->name, ['STAFF', 'ADMINISTRATOR'], true)
            || $user->brand?->id === $campaing->brand_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->permissions()['brand'] && $user->brand !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Campaing $campaing): bool
    {
        return $user->permissions()['admin'] || $user->brand?->id === $campaing->brand_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Campaing $campaing): bool
    {
        return $user->permissions()['staff']
            || $user->permissions()['admin']
            || $user->brand?->id === $campaing->brand_id;
    }
}
