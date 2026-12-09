<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\HouseholdPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HouseholdPreference>
 */
class HouseholdPreferenceFactory extends Factory
{
    protected $model = HouseholdPreference::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'default_duration' => 7,
            'repeat_days' => 14,
            'prefer_quick_weekdays' => true,
            'prefer_variety' => true,
            'prefer_favorites' => true,
            'include_leftovers' => false,
            'version' => 1,
        ];
    }
}
