<?php

namespace App\Services;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Support\Facades\DB;

class HouseholdService
{
    /**
     * Create a household and attach its creator as the sole owner.
     */
    public function create(User $user, string $name, ?string $timezone): Household
    {
        return DB::transaction(function () use ($user, $name, $timezone): Household {
            $household = Household::create([
                'name' => $name,
                'timezone' => Timezone::resolve($timezone),
            ]);

            $household->members()->attach($user->getKey(), [
                'role' => HouseholdRole::Owner->value,
            ]);

            return $household;
        });
    }

    /**
     * Delete a household and all of its private data.
     */
    public function delete(Household $household): void
    {
        DB::transaction(fn () => $household->delete());
    }
}
