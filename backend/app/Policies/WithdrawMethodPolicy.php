<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WithdrawMethod;
use Illuminate\Auth\Access\Response;

class WithdrawMethodPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return $user->id == $withdrawMethod->creator->user_id;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return $user->id == $withdrawMethod->creator->user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return $user->id == $withdrawMethod->creator->user_id;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return $user->id == $withdrawMethod->creator->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return $user->id == $withdrawMethod->creator->user_id;
    }

    public function restore(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return false;
    }

    public function forceDelete(User $user, WithdrawMethod $withdrawMethod): bool
    {
        return false;
    }
}
