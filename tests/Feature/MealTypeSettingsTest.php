<?php

namespace Tests\Feature;

use App\Enums\MealType;
use App\Models\Household;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class MealTypeSettingsTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    public function test_the_owner_can_enable_additional_meal_types(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [MealType::Breakfast->value, MealType::Dinner->value],
                'version' => $household->version,
            ])
            ->assertRedirect(route('kitchen'))
            ->assertSessionHasNoErrors();

        $household->refresh();

        $this->assertSame(2, $household->version);
        $this->assertSame(
            [MealType::Breakfast->value, MealType::Dinner->value],
            $household->enabledMealTypeValues(),
        );
        $this->assertDatabaseHas('household_meal_types', [
            'household_id' => $household->id,
            'meal_type' => MealType::Breakfast->value,
        ]);
    }

    public function test_at_least_one_meal_type_must_stay_enabled(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [],
                'version' => $household->version,
            ])
            ->assertRedirect(route('kitchen'))
            ->assertSessionHasErrors('meal_types');

        $this->assertSame([MealType::Dinner->value], $household->refresh()->enabledMealTypeValues());
    }

    public function test_invalid_meal_types_are_rejected(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => ['second-breakfast'],
                'version' => $household->version,
            ])
            ->assertSessionHasErrors('meal_types.0');

        $this->assertSame(1, $household->refresh()->version);
    }

    public function test_members_cannot_change_meal_types(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [MealType::Dinner->value, MealType::Lunch->value],
                'version' => $household->version,
            ])
            ->assertForbidden();

        $this->assertSame(1, $household->refresh()->version);
    }

    public function test_stale_meal_type_changes_are_not_overwritten(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $household->increment('version');

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [MealType::Dinner->value, MealType::Lunch->value],
                'version' => 1,
            ])
            ->assertSessionHasErrors('version');

        $this->assertSame([MealType::Dinner->value], $household->refresh()->enabledMealTypeValues());
    }

    public function test_disabling_a_meal_type_does_not_delete_existing_menu_item_types(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [MealType::Dinner->value, MealType::Breakfast->value],
                'version' => $household->version,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('menu.store'), [
                'name' => 'Pancakes',
                'meal_types' => [MealType::Breakfast->value, MealType::Dinner->value],
            ])
            ->assertSessionHasNoErrors();

        $item = $household->menuItems()->sole();

        $this->actingAs($owner)
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [MealType::Dinner->value],
                'version' => $household->refresh()->version,
            ])
            ->assertSessionHasNoErrors();

        // The household no longer plans breakfast, but the idea keeps its type.
        $this->assertSame(
            [MealType::Breakfast->value, MealType::Dinner->value],
            $item->refresh()->mealTypeValues(),
        );
        $this->assertDatabaseHas('household_meal_types', [
            'household_id' => $household->id,
            'meal_type' => MealType::Dinner->value,
        ]);
        $this->assertDatabaseMissing('household_meal_types', [
            'household_id' => $household->id,
            'meal_type' => MealType::Breakfast->value,
        ]);
    }

    public function test_enabled_meal_types_are_shared_and_shown_in_the_kitchen(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->patch(route('households.meal-types.update', $household), [
                'meal_types' => [MealType::Dinner->value, MealType::Lunch->value],
                'version' => $household->version,
            ]);

        $this->actingAs($owner)
            ->get(route('kitchen'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('household.enabled_meal_types', [MealType::Lunch->value, MealType::Dinner->value])
                ->has('mealTypeOptions', 4));

        $this->actingAs($owner)
            ->get(route('menu'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('enabledMealTypes', [MealType::Lunch->value, MealType::Dinner->value]));

        $this->actingAs($owner)
            ->get(route('today'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('enabledMealTypes', [MealType::Lunch->value, MealType::Dinner->value]));
    }
}
