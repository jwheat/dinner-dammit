<?php

namespace Database\Factories;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\Household;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'created_by' => null,
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'description' => null,
            'category' => MenuItemCategory::Main,
            'estimated_minutes' => null,
            'is_favorite' => false,
            'archived_at' => null,
            'version' => 1,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['archived_at' => now()]);
    }

    public function configure(): static
    {
        return $this->afterCreating(function (MenuItem $item): void {
            if (! $item->mealTypeAssignments()->exists()) {
                $item->mealTypeAssignments()->create([
                    'meal_type' => MealType::Dinner->value,
                ]);
            }
        });
    }
}
