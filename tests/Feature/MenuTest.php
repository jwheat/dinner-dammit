<?php

namespace Tests\Feature;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\Household;
use App\Models\MenuItem;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, string>  $mealTypes
     */
    private function makeItem(
        Household $household,
        array $attributes = [],
        array $mealTypes = [MealType::Dinner->value],
    ): MenuItem {
        $item = $household->menuItems()->create([
            'name' => $attributes['name'] ?? fake()->unique()->words(3, true),
            'description' => $attributes['description'] ?? null,
            'category' => $attributes['category'] ?? MenuItemCategory::Main,
            'estimated_minutes' => $attributes['estimated_minutes'] ?? null,
            'is_favorite' => $attributes['is_favorite'] ?? false,
            'archived_at' => $attributes['archived_at'] ?? null,
            'version' => $attributes['version'] ?? 1,
        ]);

        foreach ($mealTypes as $mealType) {
            $item->mealTypeAssignments()->create(['meal_type' => $mealType]);
        }

        return $item->refresh();
    }

    private function addTag(Household $household, MenuItem $item, string $name): Tag
    {
        $tag = $household->tags()->create([
            'name' => $name,
            'normalized_name' => Tag::normalize($name),
        ]);

        $item->tags()->attach($tag->getKey());

        return $tag;
    }

    public function test_a_name_only_idea_saves_with_dinner_and_main_defaults(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->from(route('menu'))
            ->post(route('menu.store'), ['name' => '  Tacos  '])
            ->assertRedirect(route('menu'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $item = $household->menuItems()->sole();

        $this->assertSame('Tacos', $item->name);
        $this->assertSame(MenuItemCategory::Main, $item->category);
        $this->assertSame(1, $item->version);
        $this->assertNull($item->archived_at);
        $this->assertFalse($item->is_favorite);
        $this->assertSame($user->id, $item->created_by);
        $this->assertSame([MealType::Dinner->value], $item->mealTypeValues());
    }

    public function test_optional_metadata_and_tags_are_stored(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('menu.store'), [
                'name' => 'Garlic Bread',
                'description' => 'The side dish that gets eaten first.',
                'category' => MenuItemCategory::Side->value,
                'meal_types' => [MealType::Lunch->value, MealType::Dinner->value],
                'estimated_minutes' => 15,
                'is_favorite' => true,
                'tags' => ' Quick, Vegetarian, quick , ',
            ])
            ->assertSessionHasNoErrors();

        $item = $household->menuItems()->sole();

        $this->assertSame(MenuItemCategory::Side, $item->category);
        $this->assertSame(15, $item->estimated_minutes);
        $this->assertTrue($item->is_favorite);
        $this->assertSame('The side dish that gets eaten first.', $item->description);
        $this->assertSame([MealType::Lunch->value, MealType::Dinner->value], $item->mealTypeValues());
        $this->assertSame(['Quick', 'Vegetarian'], $item->tags->pluck('name')->all());
        $this->assertDatabaseHas('tags', [
            'household_id' => $household->id,
            'normalized_name' => 'quick',
        ]);
    }

    public function test_anytime_maps_to_all_four_meal_types(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('menu.store'), [
                'name' => 'Whatever Night',
                'meal_types' => MealType::values(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            MealType::values(),
            $household->menuItems()->sole()->mealTypeValues(),
        );
        $this->assertSame(4, $household->menuItems()->sole()->mealTypeAssignments()->count());
    }

    public function test_required_fields_and_bounds_are_validated(): void
    {
        $user = User::factory()->create();
        $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->post(route('menu.store'), [
                'name' => '',
                'category' => 'nonsense',
                'meal_types' => [],
                'estimated_minutes' => 0,
                'tags' => 'one,two,three,four,five,six,seven,eight,nine',
            ])
            ->assertSessionHasErrors(['name', 'category', 'meal_types', 'estimated_minutes', 'tags']);

        $this->actingAs($user)
            ->post(route('menu.store'), [
                'name' => 'Too Slow',
                'meal_types' => [MealType::Dinner->value],
                'estimated_minutes' => 601,
            ])
            ->assertSessionHasErrors('estimated_minutes');

        $this->assertSame(0, MenuItem::query()->count());
    }

    public function test_a_duplicate_name_warns_but_can_be_confirmed(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $this->makeItem($household, ['name' => 'Tacos']);

        $this->actingAs($user)
            ->from(route('menu'))
            ->post(route('menu.store'), ['name' => 'tacos'])
            ->assertSessionHasErrors('duplicate');

        $this->assertSame(1, $household->menuItems()->count());

        $this->actingAs($user)
            ->post(route('menu.store'), ['name' => 'tacos', 'allow_duplicate' => true])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $household->menuItems()->count());
    }

    public function test_members_can_add_and_edit_ideas_in_the_shared_menu(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->post(route('menu.store'), ['name' => 'Member Idea'])
            ->assertSessionHasNoErrors();

        $item = $household->menuItems()->sole();

        $this->assertSame($member->id, $item->created_by);
        $this->assertSame($household->id, $item->household_id);
    }

    public function test_the_menu_only_lists_the_current_households_ideas(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $otherHousehold = Household::factory()->create();

        $this->makeItem($household, ['name' => 'Mine']);
        $this->makeItem($otherHousehold, ['name' => 'Theirs']);

        $this->actingAs($user)
            ->get(route('menu'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu')
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Mine')
                ->where('counts.all', 1)
                ->where('enabledMealTypes', [MealType::Dinner->value]));
    }

    public function test_search_matches_names_and_descriptions(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $this->makeItem($household, ['name' => 'Chicken Curry']);
        $this->makeItem($household, ['name' => 'Lentil Soup', 'description' => 'Uses curry powder']);
        $this->makeItem($household, ['name' => 'Pancakes']);

        $this->actingAs($user)
            ->get(route('menu', ['q' => 'curry']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 2)
                ->where('filters.q', 'curry')
                ->where('filters.has_active', true));

        $this->actingAs($user)
            ->get(route('menu', ['q' => 'nothing-matches']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 0));
    }

    public function test_category_meal_type_tag_favorite_and_archive_filters_work(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        $curry = $this->makeItem($household, [
            'name' => 'Chicken Curry',
            'is_favorite' => true,
        ]);
        $this->addTag($household, $curry, 'Spicy');

        $bread = $this->makeItem($household, [
            'name' => 'Garlic Bread',
            'category' => MenuItemCategory::Side,
        ], [MealType::Lunch->value, MealType::Dinner->value]);

        $crumble = $this->makeItem($household, [
            'name' => 'Apple Crumble',
            'category' => MenuItemCategory::Dessert,
            'archived_at' => now(),
        ]);

        $tag = $curry->tags()->sole();

        $this->actingAs($user)
            ->get(route('menu', ['category' => MenuItemCategory::Side->value]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Garlic Bread'));

        $this->actingAs($user)
            ->get(route('menu', ['meal_type' => MealType::Lunch->value]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Garlic Bread'));

        $this->actingAs($user)
            ->get(route('menu', ['tag' => $tag->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Chicken Curry'));

        $this->actingAs($user)
            ->get(route('menu', ['favorites' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Chicken Curry'));

        // Archived ideas stay out of the ordinary list.
        $this->actingAs($user)
            ->get(route('menu'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 2)
                ->where('counts.archived', 1));

        $this->actingAs($user)
            ->get(route('menu', ['archived' => 'only']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.name', 'Apple Crumble'));

        $this->actingAs($user)
            ->get(route('menu', ['archived' => 'all']))
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 3));
    }

    public function test_the_menu_paginates_at_twenty_four_ideas(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);

        foreach (range(1, 26) as $number) {
            $this->makeItem($household, ['name' => sprintf('Idea %02d', $number)]);
        }

        $this->actingAs($user)
            ->get(route('menu'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 24)
                ->where('items.total', 26)
                ->where('items.current_page', 1)
                ->where('counts.active', 26));

        $this->actingAs($user)
            ->get(route('menu', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 2)
                ->where('items.current_page', 2));
    }

    public function test_editing_bumps_the_version_and_rejects_stale_writes(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $item = $this->makeItem($household, ['name' => 'Old Name']);

        $payload = [
            'name' => 'New Name',
            'description' => 'Updated',
            'category' => MenuItemCategory::Main->value,
            'meal_types' => [MealType::Dinner->value],
            'estimated_minutes' => 30,
            'is_favorite' => true,
            'tags' => 'Updated',
            'version' => 1,
        ];

        $this->actingAs($user)
            ->patch(route('menu.update', $item), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame('New Name', $item->name);
        $this->assertSame(2, $item->version);

        $this->actingAs($user)
            ->from(route('menu'))
            ->patch(route('menu.update', $item), [...$payload, 'name' => 'Stale Name'])
            ->assertSessionHasErrors('version')
            ->assertSessionHas('error');

        $item->refresh();

        $this->assertSame('New Name', $item->name);
        $this->assertSame(2, $item->version);
    }

    public function test_editing_replaces_meal_types_and_tags(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $item = $this->makeItem($household, ['name' => 'Flexible'], [
            MealType::Dinner->value,
            MealType::Breakfast->value,
        ]);
        $this->addTag($household, $item, 'Old Tag');

        $this->actingAs($user)
            ->patch(route('menu.update', $item), [
                'name' => 'Flexible',
                'category' => MenuItemCategory::Main->value,
                'meal_types' => [MealType::Lunch->value],
                'is_favorite' => false,
                'tags' => 'New Tag, Another',
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame([MealType::Lunch->value], $item->mealTypeValues());
        $this->assertSame(['Another', 'New Tag'], $item->tags()->orderBy('name')->pluck('name')->all());
    }

    public function test_favorites_are_version_checked(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $item = $this->makeItem($household, ['name' => 'Keeper']);

        $this->actingAs($user)
            ->patch(route('menu.favorite', $item), ['favorite' => true, 'version' => 1])
            ->assertSessionHasNoErrors();

        $this->assertTrue($item->refresh()->is_favorite);
        $this->assertSame(2, $item->version);

        $this->actingAs($user)
            ->from(route('menu'))
            ->patch(route('menu.favorite', $item), ['favorite' => false, 'version' => 1])
            ->assertSessionHasErrors('version');

        $this->assertTrue($item->refresh()->is_favorite);
    }

    public function test_archiving_hides_an_idea_and_restoring_brings_it_back(): void
    {
        $user = User::factory()->create();
        $household = $this->createHouseholdFor($user);
        $item = $this->makeItem($household, ['name' => 'Retired']);

        $this->actingAs($user)
            ->patch(route('menu.archive', $item), ['archived' => true, 'version' => 1])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($item->refresh()->archived_at);
        $this->assertSame(2, $item->version);

        $this->actingAs($user)
            ->get(route('menu'))
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 0));

        $this->actingAs($user)
            ->get(route('menu', ['archived' => 'only']))
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 1));

        $this->actingAs($user)
            ->patch(route('menu.archive', $item), ['archived' => false, 'version' => 2])
            ->assertSessionHasNoErrors();

        $this->assertNull($item->refresh()->archived_at);

        $this->actingAs($user)
            ->get(route('menu'))
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 1));
    }

    public function test_cross_household_menu_item_ids_do_not_disclose_existence(): void
    {
        $user = User::factory()->create();
        $this->createHouseholdFor($user);
        $otherHousehold = Household::factory()->create();
        $otherItem = $this->makeItem($otherHousehold, ['name' => 'Someone Elses Dinner']);

        $this->actingAs($user)
            ->patch(route('menu.update', $otherItem), [
                'name' => 'Hijacked',
                'category' => MenuItemCategory::Main->value,
                'meal_types' => [MealType::Dinner->value],
                'is_favorite' => false,
                'version' => 1,
            ])
            ->assertNotFound();

        $this->actingAs($user)
            ->patch(route('menu.favorite', $otherItem), ['favorite' => true, 'version' => 1])
            ->assertNotFound();

        $this->actingAs($user)
            ->patch(route('menu.archive', $otherItem), ['archived' => true, 'version' => 1])
            ->assertNotFound();

        $this->assertSame('Someone Elses Dinner', $otherItem->refresh()->name);
        $this->assertNull($otherItem->archived_at);
        $this->assertFalse($otherItem->is_favorite);
    }

    public function test_guests_cannot_manage_the_menu(): void
    {
        $this->get(route('menu'))->assertRedirect(route('login'));
        $this->post(route('menu.store'), ['name' => 'Nope'])->assertRedirect(route('login'));
    }
}
