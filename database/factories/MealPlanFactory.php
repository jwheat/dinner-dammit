<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\MealPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MealPlan>
 */
class MealPlanFactory extends Factory
{
    protected $model = MealPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'status' => 'planned',
            'notes' => null,
            'is_locked' => false,
            'eaten_at' => null,
            'version' => 1,
            'created_by' => null,
        ];
    }

    public function eaten(): static
    {
        return $this->state(fn (): array => [
            'status' => 'eaten',
            'eaten_at' => now(),
        ]);
    }
}
