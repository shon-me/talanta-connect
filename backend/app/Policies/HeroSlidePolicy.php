<?php

namespace App\Policies;

use App\Models\HeroSlide;
use App\Models\User;

class HeroSlidePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, HeroSlide $heroSlide): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->permissions()['admin'];
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, HeroSlide $heroSlide): bool
    {
        return $user->permissions()['admin'];
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, HeroSlide $heroSlide): bool
    {
        return $user->permissions()['admin'];
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, HeroSlide $heroSlide): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, HeroSlide $heroSlide): bool
    {
        return false;
    }
}
