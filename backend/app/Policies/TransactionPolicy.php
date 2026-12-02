<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role?->name, ['ADMINISTRATOR', 'STAFF', 'BRAND', 'CREATOR'], true);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        if (in_array($user->role?->name, ['ADMINISTRATOR', 'STAFF'], true)) {
            return true;
        }

        return $transaction->wallet?->creator?->user_id === $user->id
            || $transaction->proposal?->brand?->user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role?->name, ['BRAND', 'CREATOR'], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        return in_array($user->role?->name, ['ADMINISTRATOR', 'STAFF'], true);
    }

    public function submitWithdrawal(User $user, Transaction $transaction): bool
    {
        return $transaction->type === 'withdraw'
            && $transaction->status === 'staged'
            && $transaction->wallet?->creator?->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Transaction $transaction): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Transaction $transaction): bool
    {
        return false;
    }
}
