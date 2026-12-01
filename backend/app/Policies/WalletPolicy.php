<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->name === 'CREATOR' && $user->creator !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Wallet $wallet): bool
    {
        return $user->creator?->id === $wallet->creator_id;
    }

    public function withdraw(User $user, Wallet $wallet): bool
    {
        return $user->creator->id == $wallet->creator_id;
    }
}
