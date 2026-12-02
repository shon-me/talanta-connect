<?php

namespace App\Policies;

use App\Models\Proposal;
use App\Models\User;

class ProposalPolicy
{
    public function viewAny(User $user): bool
    {
        $p = $user->permissions();

        return $p['creator'] || $p['brand'];
    }

    public function view(User $user, Proposal $proposal): bool
    {
        return $this->isParty($user, $proposal);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Proposal $proposal): bool
    {
        return $proposal->status === 'pending'
            && (($proposal->initiated_by === 'brand' && $user->brand?->id === $proposal->brand_id)
                || ($proposal->initiated_by === 'creator' && $user->creator?->id === $proposal->creator_id));
    }

    public function delete(User $user, Proposal $proposal): bool
    {
        return $proposal->status === 'pending'
            && $proposal->transactions()->doesntExist()
            && $this->isParty($user, $proposal);
    }

    public function respond(User $user, Proposal $proposal): bool
    {
        if (! in_array($proposal->status, ['pending', 'countered'])) {
            return false;
        }

        $lastBy = $proposal->responses()->latest('id')->value('responded_by')
            ?? $proposal->initiated_by;

        return $lastBy === 'creator'
            ? $user->brand?->id === $proposal->brand_id
            : $user->creator?->id === $proposal->creator_id;
    }

    public function complete(User $user, Proposal $proposal): bool
    {
        return $proposal->status === 'accepted'
            && $proposal->work_status === 'in_progress'
            && $user->creator?->id === $proposal->creator_id;
    }

    public function approveCompletion(User $user, Proposal $proposal): bool
    {
        return $proposal->status === 'accepted'
            && $proposal->work_status === 'submitted'
            && $user->brand?->id === $proposal->brand_id;
    }

    private function isParty(User $user, Proposal $proposal): bool
    {
        return $user->creator?->id === $proposal->creator_id
            || $user->brand?->id === $proposal->brand_id;
    }
}
