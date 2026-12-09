<?php

namespace App\Services;

use App\Enums\HouseholdRole;
use App\Enums\MealType;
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

            DB::table('household_meal_types')->insert([
                'household_id' => $household->getKey(),
                'meal_type' => MealType::Dinner->value,
            ]);

            DB::table('household_preferences')->insert([
                'household_id' => $household->getKey(),
                'default_duration' => 7,
                'repeat_days' => 14,
                'prefer_quick_weekdays' => true,
                'prefer_variety' => true,
                'prefer_favorites' => true,
                'include_leftovers' => false,
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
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
