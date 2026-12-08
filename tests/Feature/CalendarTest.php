<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\MealPlan;
use App\Models\User;
use App\Services\MealPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    private User $owner;

    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->household = $this->createHouseholdFor($this->owner);
    }

    public function test_a_planned_meal_can_be_created_with_multiple_dishes_ordered_by_course(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('calendar.store'), [
                'meal_date' => now()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'notes' => 'Family night',
                'dishes' => [
                    ['name' => 'Chicken', 'role' => 'main', 'description' => null],
                    ['name' => 'Rice', 'role' => 'side', 'description' => null],
                    ['name' => 'Brownies', 'role' => 'dessert', 'description' => null],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $plan = $this->household->mealPlans()->sole();

        $this->assertSame('dinner', $plan->meal_type);
        $this->assertSame('home', $plan->kind);
        $this->assertSame('planned', $plan->status);
        $this->assertSame(1, $plan->version);
        $this->assertSame('Family night', $plan->notes);

        $dishes = $plan->items()->orderBy('position')->get();

        $this->assertCount(3, $dishes);
        $this->assertSame('Chicken', $dishes[0]->name_snapshot);
        $this->assertSame('main', $dishes[0]->role);
        $this->assertSame('Rice', $dishes[1]->name_snapshot);
        $this->assertSame('side', $dishes[1]->role);
        $this->assertSame('Brownies', $dishes[2]->name_snapshot);
        $this->assertSame('dessert', $dishes[2]->role);
    }

    public function test_a_second_meal_in_the_same_slot_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('calendar.store'), [
                'meal_date' => now()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'dishes' => [['name' => 'Chicken', 'role' => 'main', 'description' => null]],
            ]);

        $this->actingAs($this->owner)
            ->post(route('calendar.store'), [
                'meal_date' => now()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'dishes' => [['name' => 'Salmon', 'role' => 'main', 'description' => null]],
            ])
            ->assertSessionHasErrors('meal_plan');

        $this->assertSame(1, $this->household->mealPlans()->count());
    }

    public function test_moving_a_planned_meal_updates_the_slot_and_its_dishes(): void
    {
        $plan = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ], [
            ['menu_item_id' => null, 'role' => 'main', 'name' => 'Chicken', 'description' => null],
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.update', $plan->getKey()), [
                'meal_date' => now()->addDay()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'notes' => 'Tuesdays',
                'is_locked' => false,
                'dishes' => [['name' => 'Chicken', 'role' => 'main', 'description' => null]],
                'version' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $plan->refresh();

        $this->assertSame(now()->addDay()->toDateString(), $plan->meal_date->toDateString());
        $this->assertSame('Tuesdays', $plan->notes);
        $this->assertSame(2, $plan->version);
        $this->assertCount(1, $plan->items);
    }

    public function test_moving_into_an_occupied_slot_is_rejected(): void
    {
        $first = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);
        $second = $this->createPlan([
            'meal_date' => now()->addDay()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.update', $first->getKey()), [
                'meal_date' => now()->addDay()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'notes' => null,
                'is_locked' => false,
                'dishes' => [['name' => 'Chicken', 'role' => 'main', 'description' => null]],
                'version' => 1,
            ])
            ->assertSessionHasErrors('meal_plan');

        $first->refresh();

        $this->assertSame(now()->toDateString(), $first->meal_date->toDateString());
        $this->assertSame(1, $first->version);
        $this->assertSame(2, $this->household->mealPlans()->count());
    }

    public function test_stale_plan_updates_are_rejected_instead_of_overwriting(): void
    {
        $plan = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.update', $plan->getKey()), [
                'meal_date' => now()->addDay()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'notes' => null,
                'is_locked' => false,
                'dishes' => [['name' => 'Chicken', 'role' => 'main', 'description' => null]],
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner)
            ->patch(route('calendar.update', $plan->getKey()), [
                'meal_date' => now()->addDay()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'notes' => null,
                'is_locked' => false,
                'dishes' => [['name' => 'Salmon', 'role' => 'main', 'description' => null]],
                'version' => 1,
            ])
            ->assertSessionHasErrors('version');

        $this->assertSame('Chicken', $plan->refresh()->items->first()->name_snapshot);
    }

    public function test_completed_meals_cannot_be_moved(): void
    {
        $plan = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $plan->getKey()), [
                'status' => 'eaten',
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner)
            ->patch(route('calendar.update', $plan->getKey()), [
                'meal_date' => now()->addDay()->toDateString(),
                'meal_type' => 'dinner',
                'kind' => 'home',
                'notes' => null,
                'is_locked' => false,
                'dishes' => [['name' => 'Chicken', 'role' => 'main', 'description' => null]],
                'version' => 2,
            ])
            ->assertSessionHasErrors('version');

        $this->assertSame('eaten', $plan->refresh()->status);
        $this->assertSame(2, $plan->refresh()->version);
    }

    public function test_status_integrity_holds_for_eaten_skipped_and_no_meal_slots(): void
    {
        $home = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);
        $noMeal = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'lunch',
            'kind' => 'no_meal',
            'notes' => null,
        ]);

        // Only planned meals can be marked eaten; no-meal slots are exempt from dinner but never eatable.
        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $noMeal->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasErrors('meal_plan');

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $home->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasNoErrors();

        $home->refresh();

        $this->assertSame('eaten', $home->status);
        $this->assertNotNull($home->eaten_at);
        $this->assertSame(2, $home->version);

        // An eaten meal cannot be marked eaten again.
        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $home->getKey()), ['status' => 'eaten', 'version' => 2])
            ->assertSessionHasErrors('meal_plan');
    }

    public function test_future_meals_cannot_be_marked_eaten_and_past_meals_can(): void
    {
        $future = $this->createPlan([
            'meal_date' => now()->addDay()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $future->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasErrors('meal_plan');

        $this->assertSame('planned', $future->refresh()->status);

        $past = $this->createPlan([
            'meal_date' => now()->subDay()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $past->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame('eaten', $past->refresh()->status);
    }

    public function test_skipping_retains_the_entry_and_restoring_clears_eaten_at(): void
    {
        $plan = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $plan->getKey()), ['status' => 'skipped', 'version' => 1])
            ->assertSessionHasNoErrors();

        $plan->refresh();

        $this->assertSame('skipped', $plan->status);
        $this->assertNull($plan->eaten_at);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $plan->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasErrors('meal_plan');

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $plan->getKey()), ['status' => 'planned', 'version' => 1])
            ->assertSessionHasErrors('meal_plan');
    }

    public function test_history_lists_only_eaten_meals_with_their_dishes(): void
    {
        $eaten = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ], [
            ['menu_item_id' => null, 'role' => 'main', 'name' => 'Chicken', 'description' => null],
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $eaten->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasNoErrors();

        $skipped = $this->createPlan([
            'meal_date' => now()->addDay()->toDateString(),
            'meal_type' => 'lunch',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $skipped->getKey()), ['status' => 'skipped', 'version' => 1])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner)
            ->get(route('history'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('History')
                ->has('meals.data', 1)
                ->where('meals.data.0.meal_type', 'dinner')
                ->where('meals.data.0.dishes.0.name', 'Chicken')
                ->where('counts.eaten', 1)
                ->where('lastEaten.meal_date', now()->toDateString()));

        $this->actingAs($this->owner)
            ->get(route('history', ['q' => 'chicken']))
            ->assertInertia(fn (Assert $page) => $page->has('meals.data', 1));

        $this->actingAs($this->owner)
            ->get(route('history', ['q' => 'not-a-real-meal']))
            ->assertInertia(fn (Assert $page) => $page->has('meals.data', 0));
    }

    public function test_having_it_again_creates_a_new_planned_occurrence_from_the_snapshot(): void
    {
        $source = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ], [
            ['menu_item_id' => null, 'role' => 'main', 'name' => 'Chicken', 'description' => 'Roast it hard.'],
            ['menu_item_id' => null, 'role' => 'side', 'name' => 'Rice', 'description' => null],
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $source->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasNoErrors();

        $source->refresh();

        $this->actingAs($this->owner)
            ->post(route('history.have-it-again'), [
                'source_meal_plan_id' => $source->getKey(),
                'meal_date' => now()->addWeek()->toDateString(),
                'meal_type' => 'dinner',
                'dishes' => null,
                'replace' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $source->refresh();

        $this->assertSame('eaten', $source->status);
        $this->assertSame(2, $source->version);

        $newPlan = $this->household->mealPlans()->whereDate('meal_date', now()->addWeek()->toDateString())->sole();

        $this->assertSame('planned', $newPlan->status);
        $this->assertSame($this->owner->id, $newPlan->created_by);
        $this->assertCount(2, $newPlan->items);
        $this->assertSame('Chicken', $newPlan->items[0]->name_snapshot);
        $this->assertSame('main', $newPlan->items[0]->role);
        $this->assertSame('Rice', $newPlan->items[1]->name_snapshot);
        $this->assertSame('side', $newPlan->items[1]->role);
    }

    public function test_having_it_again_requires_explicit_replacement_when_the_destination_is_occupied(): void
    {
        $source = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ], [
            ['menu_item_id' => null, 'role' => 'main', 'name' => 'Chicken', 'description' => null],
        ]);

        $this->actingAs($this->owner)
            ->patch(route('calendar.status', $source->getKey()), ['status' => 'eaten', 'version' => 1])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner)
            ->post(route('history.have-it-again'), [
                'source_meal_plan_id' => $source->getKey(),
                'meal_date' => now()->addWeek()->toDateString(),
                'meal_type' => 'dinner',
                'dishes' => null,
                'replace' => false,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->owner)
            ->post(route('history.have-it-again'), [
                'source_meal_plan_id' => $source->getKey(),
                'meal_date' => now()->addWeek()->toDateString(),
                'meal_type' => 'dinner',
                'dishes' => null,
                'replace' => false,
            ])
            ->assertSessionHasErrors('meal_plan');

        $this->assertSame(2, $this->household->mealPlans()->count());
    }

    public function test_cancel_removes_a_planned_meal(): void
    {
        $plan = $this->createPlan([
            'meal_date' => now()->toDateString(),
            'meal_type' => 'dinner',
            'kind' => 'home',
            'notes' => null,
        ]);

        $this->actingAs($this->owner)
            ->delete(route('calendar.destroy', $plan->getKey()), ['version' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $this->household->mealPlans()->count());
    }

    private function createPlan(array $data, array $dishes = []): MealPlan
    {
        return app(MealPlanService::class)->create($this->household, $this->owner, $data, $dishes);
    }
}
