<?php

namespace App\Policies;

use App\Models\Household;
use App\Models\MealPlan;
use App\Models\User;

class MealPlanPolicy
{
    public function create(User $user, ?Household $household = null): bool
    {
        return $household !== null && $household->hasMember($user);
    }

    public function update(User $user, MealPlan $mealPlan): bool
    {
        return $mealPlan->household !== null && $mealPlan->household->hasMember($user);
    }
}
