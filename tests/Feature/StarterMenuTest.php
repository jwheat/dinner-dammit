<?php

namespace Tests\Feature;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\MenuItem;
use App\Models\User;
use App\Support\StarterMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class StarterMenuTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    public function test_the_static_library_is_valid_and_curated(): void
    {
        $starters = app(StarterMenu::class);
        $items = $starters->items();

        $this->assertGreaterThanOrEqual(40, count($items));
        $this->assertLessThanOrEqual(60, count($items));
        $this->assertCount(count($items), array_unique(array_keys($items)));

        $bolognese = $starters->find('spaghetti-bolognese');

        $this->assertNotNull($bolognese);
        $this->assertSame('Spaghetti bolognese', $bolognese['name']);
        $this->assertSame(MenuItemCategory::Main->value, $bolognese['category']);
        $this->assertSame([MealType::Dinner->value], $bolognese['meal_types']);
        $this->assertSame('weeknight-classics', $bolognese['group']);
    }

    public function test_the_starter_page_renders_groups_and_marks_existing_names(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $household->menuItems()->create([
            'name' => 'Pancakes',
            'category' => MenuItemCategory::Main,
        ]);

        $this->actingAs($user)
            ->get(route('starters.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu/Starters')
                ->has('groups', 7)
                ->where('groups.4.items.0.name', 'Pancakes')
                ->where('groups.4.items.0.already_on_menu', true)
                ->where('groups.0.items.0.already_on_menu', false)
                ->where('existingCount', 1));
    }

    public function test_selected_starter_ideas_become_ordinary_household_items(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('starters.import'), [
                'items' => ['spaghetti-bolognese', 'roasted-broccoli', 'chocolate-chip-cookies'],
            ])
            ->assertRedirect(route('menu'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(3, $household->menuItems()->count());

        $bolognese = $household->menuItems()->where('name', 'Spaghetti bolognese')->sole();

        $this->assertSame(MenuItemCategory::Main, $bolognese->category);
        $this->assertSame(45, $bolognese->estimated_minutes);
        $this->assertSame([MealType::Dinner->value], $bolognese->mealTypeValues());
        $this->assertSame(['pasta', 'beef', 'comfort'], $bolognese->tags->pluck('name')->all());
        $this->assertSame($user->id, $bolognese->created_by);

        $this->assertSame(
            MenuItemCategory::Side,
            $household->menuItems()->where('name', 'Roasted broccoli')->sole()->category,
        );
        $this->assertSame(
            MenuItemCategory::Dessert,
            $household->menuItems()->where('name', 'Chocolate chip cookies')->sole()->category,
        );
    }

    public function test_unselected_starter_ideas_are_not_imported(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('starters.import'), ['items' => ['pancakes']])
            ->assertRedirect(route('menu'));

        $this->assertSame(1, $household->menuItems()->count());
        $this->assertDatabaseMissing('menu_items', [
            'household_id' => $household->id,
            'name' => 'Chicken tacos',
        ]);
    }

    public function test_repeated_starter_imports_do_not_create_duplicates(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('starters.import'), ['items' => ['pancakes', 'waffles']])
            ->assertSessionHas('success');

        $this->assertSame(2, $household->menuItems()->count());

        $this->actingAs($user)
            ->post(route('starters.import'), ['items' => ['pancakes', 'waffles']])
            ->assertRedirect(route('menu'))
            ->assertSessionHas('info');

        $this->assertSame(2, $household->menuItems()->count());
        $this->assertSame(1, $household->menuItems()->where('name', 'Pancakes')->count());
    }

    public function test_an_existing_custom_idea_is_not_overwritten_by_a_starter(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $household->menuItems()->create([
            'name' => 'spaghetti bolognese',
            'description' => 'Our own version, with more garlic.',
            'category' => MenuItemCategory::Main,
        ]);

        $this->actingAs($user)
            ->post(route('starters.import'), [
                'items' => ['spaghetti-bolognese', 'roasted-broccoli'],
            ])
            ->assertSessionHas('success');

        $this->assertSame(2, $household->menuItems()->count());
        $this->assertSame(
            'Our own version, with more garlic.',
            $household->menuItems()->whereRaw('LOWER(name) = ?', ['spaghetti bolognese'])->sole()->description,
        );
    }

    public function test_an_empty_selection_leaves_the_menu_untouched(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('starters.import'), ['items' => []])
            ->assertRedirect(route('menu'))
            ->assertSessionHas('info');

        $this->assertSame(0, $household->menuItems()->count());
    }

    public function test_unknown_starter_ids_are_rejected(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->from(route('starters.show'))
            ->post(route('starters.import'), ['items' => ['not-a-real-idea']])
            ->assertRedirect(route('starters.show'))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, $household->menuItems()->count());
    }

    public function test_imports_only_affect_the_current_household(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $otherOwner = User::factory()->create();
        $otherHousehold = $this->createHouseholdFor($otherOwner);

        $this->actingAs($owner)
            ->post(route('starters.import'), ['items' => ['pancakes']])
            ->assertSessionHas('success');

        $this->assertSame(1, $household->menuItems()->count());
        $this->assertSame(0, $otherHousehold->menuItems()->count());

        $this->actingAs($otherOwner)
            ->get(route('menu'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 0)
                ->where('counts.all', 0));
    }

    public function test_members_can_import_starters_into_the_shared_menu(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->post(route('starters.import'), ['items' => ['nachos']])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(1, $household->menuItems()->count());
        $this->assertSame($member->id, $household->menuItems()->sole()->created_by);
    }

    public function test_starter_onboarding_is_skippable(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->get(route('starters.show'))
            ->assertOk();

        // No completion flag is forced: the Menu works without importing.
        $this->actingAs($user)
            ->get(route('menu'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 0));

        $this->assertSame(0, $household->menuItems()->count());
        $this->assertSame(0, MenuItem::query()->count());
    }
}
