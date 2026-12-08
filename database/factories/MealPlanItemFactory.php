<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MealPlanItem>
 */
class MealPlanItemFactory extends Factory
{
    protected $model = MealPlanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'meal_plan_id' => MealPlan::factory(),
            'menu_item_id' => null,
            'role' => 'main',
            'position' => 0,
            'name_snapshot' => 'Planned Meal',
            'description_snapshot' => null,
        ];
    }
}
