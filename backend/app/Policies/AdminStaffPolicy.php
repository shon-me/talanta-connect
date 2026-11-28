<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AdminStaffPolicy
{
    public function create(User $user): bool
    {
        return $this->isAdminOrStaff($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->isAdminOrStaff($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->isAdminOrStaff($user);
    }

    private function isAdminOrStaff(User $user): bool
    {
        $p = $user->permissions();

        return $p['admin'] || $p['staff'];
    }
}