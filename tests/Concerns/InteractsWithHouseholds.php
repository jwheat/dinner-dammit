<?php

namespace Tests\Concerns;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\User;

trait InteractsWithHouseholds
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createHouseholdFor(User $user, array $attributes = []): Household
    {
        $household = Household::factory()->create($attributes);

        $household->members()->attach($user->getKey(), [
            'role' => HouseholdRole::Owner->value,
        ]);

        return $household;
    }

    protected function addMember(Household $household, User $user): void
    {
        $household->members()->attach($user->getKey(), [
            'role' => HouseholdRole::Member->value,
        ]);
    }
}
