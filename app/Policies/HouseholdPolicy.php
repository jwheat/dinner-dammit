<?php

namespace App\Policies;

use App\Models\Household;
use App\Models\User;

class HouseholdPolicy
{
    public function view(User $user, Household $household): bool
    {
        return $household->hasMember($user);
    }

    public function update(User $user, Household $household): bool
    {
        return $household->isOwnedBy($user);
    }

    public function delete(User $user, Household $household): bool
    {
        return $household->isOwnedBy($user);
    }

    public function invite(User $user, Household $household): bool
    {
        return $household->isOwnedBy($user);
    }

    /**
     * Planning preferences and exclusions are shared planning settings, so any
     * Kitchen member may change them (MVP §1: members edit shared menu and
     * plans). Kitchen identity and access settings remain owner-only above.
     */
    public function updatePlanning(User $user, Household $household): bool
    {
        return $household->hasMember($user);
    }

    public function removeMember(User $user, Household $household): bool
    {
        return $household->isOwnedBy($user);
    }
}
