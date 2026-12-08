<?php

namespace App\Policies;

use App\Models\Household;
use App\Models\MenuItem;
use App\Models\User;

class MenuItemPolicy
{
    public function viewAny(User $user, ?Household $household = null): bool
    {
        return $household !== null && $household->hasMember($user);
    }

    public function create(User $user, ?Household $household = null): bool
    {
        return $this->viewAny($user, $household);
    }

    public function view(User $user, MenuItem $menuItem): bool
    {
        return $menuItem->household !== null && $menuItem->household->hasMember($user);
    }

    public function update(User $user, MenuItem $menuItem): bool
    {
        return $this->view($user, $menuItem);
    }

    public function archive(User $user, MenuItem $menuItem): bool
    {
        return $this->view($user, $menuItem);
    }
}
