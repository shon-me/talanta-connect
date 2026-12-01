<?php

namespace App\Policies;

use App\Models\CallToAction;
use App\Models\User;

class CallToActionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CallToAction $callToAction): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        $p = $user->permissions();

        return $p['admin'];
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CallToAction $callToAction): bool
    {
        $p = $user->permissions();

        return $p['admin'];
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CallToAction $callToAction): bool
    {
        $p = $user->permissions();

        return $p['admin'];
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CallToAction $callToAction): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CallToAction $callToAction): bool
    {
        return false;
    }
}
