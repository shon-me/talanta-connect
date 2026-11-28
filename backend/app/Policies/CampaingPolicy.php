<?php

namespace App\Policies;

use App\Models\Campaing;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CampaingPolicy
{

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        $p = $user->permissions();
        return $p['brand'] && $user->brand !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Campaing $campaing): bool
    {
        $p = $user->permissions();
        return $p['brand'] || $p['admin'] || $user->brand->id == $campaing->brand_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Campaing $campaing): bool
    {
        $p = $user->permissions();
        return $p['staff'] || $user-> brand->id == $campaing->brand_id;
    }

}
