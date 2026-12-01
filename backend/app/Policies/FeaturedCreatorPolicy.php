<?php

namespace App\Policies;

use App\Models\FeaturedCreator;
use App\Models\User;

class FeaturedCreatorPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FeaturedCreator $featuredCreator): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        $p = $user->permissions();

        return $p['admin'] && $user->role->name == 'admin';
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, FeaturedCreator $featuredCreator): bool
    {
        $p = $user->permissions();

        return $p['admin'] && $user->role->name == 'admin';
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, FeaturedCreator $featuredCreator): bool
    {
        $p = $user->permissions();

        return $p['admin'] && $user->role->name == 'admin';
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, FeaturedCreator $featuredCreator): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, FeaturedCreator $featuredCreator): bool
    {
        return false;
    }
}
