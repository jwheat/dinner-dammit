<?php

namespace Tests\Feature;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MenuItem;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    private User $owner;

    private Household $household;

    /** A fixed Monday so preview dates never depend on when the suite runs. */
    private const START = '2026-12-14';

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->household = $this->createHouseholdFor($this->owner);
    }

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
            'version' => 1,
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function plan(string $date, ?MenuItem $item, array $attributes = []): MealPlan
    {
        $plan = $this->household->mealPlans()->create([
            'meal_date' => $date,
            'meal_type' => $attributes['meal_type'] ?? MealType::Dinner->value,
            'kind' => $attributes['kind'] ?? 'home',
            'status' => $attributes['status'] ?? 'planned',
            'notes' => null,
            'is_locked' => $attributes['is_locked'] ?? false,
            'eaten_at' => ($attributes['status'] ?? 'planned') === 'eaten' ? now() : null,
            'version' => 1,
            'created_by' => $this->owner->getKey(),
        ]);

        if ($item !== null) {
            $plan->items()->create([
                'household_id' => $this->household->getKey(),
                'meal_plan_id' => $plan->getKey(),
                'menu_item_id' => $item->getKey(),
                'role' => 'main',
                'position' => 0,
                'name_snapshot' => $item->name,
                'description_snapshot' => $item->description,
            ]);
        }

        return $plan->refresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function preview(array $overrides = []): array
    {
        $response = $this->actingAs($this->owner)->postJson(route('planner.preview'), [
            'start_date' => self::START,
            'days' => 7,
            'meal_type' => MealType::Dinner->value,
            'repeat_days' => 0,
            'prefer_quick_weekdays' => false,
            'prefer_variety' => false,
            'prefer_favorites' => false,
            'include_leftovers' => false,
            'replace_unlocked' => false,
            ...$overrides,
        ]);

        $response->assertOk();

        return (array) $response->json();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function entries(array $preview): array
    {
        return $preview['entries'];
    }

    /**
     * @return array<int, string>
     */
    private function entryNames(array $preview): array
    {
        return array_values(array_filter(array_column($preview['entries'], 'name')));
    }

    public function test_preview_suggests_meals_without_writing_anything(): void
    {
        $this->makeItem($this->household, ['name' => 'Chicken curry']);
        $this->makeItem($this->household, ['name' => 'Mushroom pasta']);

        $preview = $this->preview(['repeat_days' => 7]);

        $this->assertNotEmpty($preview['entries']);
        $this->assertSame(self::START, $preview['start_date']);
        $this->assertSame(7, $preview['days']);

        // No writes of any kind before confirmation.
        $this->assertSame(0, MealPlan::query()->count());
    }

    public function test_preview_is_deterministic_for_the_same_seed(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $name) {
            $this->makeItem($this->household, ['name' => "Idea {$name}"]);
        }

        $first = $this->preview(['repeat_days' => 7, 'seed' => 4242]);
        $second = $this->preview(['repeat_days' => 7, 'seed' => 4242]);

        $this->assertSame($first['seed'], 4242);
        $this->assertSame($first['entries'], $second['entries']);
    }

    public function test_repeat_window_blocks_a_meal_inside_the_window(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Only option']);
        $this->plan('2026-12-12', $item, ['status' => 'eaten']);

        $preview = $this->preview(['repeat_days' => 7]);

        // 12-12 blocks 12-14 through 12-18; 12-19 is exactly seven days later
        // and therefore eligible again (>= semantics).
        $this->assertSame(['2026-12-19'], array_column($preview['entries'], 'meal_date'));
        $this->assertSame(6, count($preview['gaps']));
        $this->assertSame('repeat_window', $preview['gaps'][0]['reason']);
        $this->assertSame(0, $preview['relaxation']['repeat_days']);
    }

    public function test_repeat_window_allows_exactly_the_minimum_gap(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Seven days ago']);
        $this->plan('2026-12-07', $item, ['status' => 'eaten']);

        $preview = $this->preview([
            'start_date' => '2026-12-14',
            'days' => 7,
            'repeat_days' => 7,
        ]);

        $this->assertContains('Seven days ago', $this->entryNames($preview));
    }

    public function test_zero_repeat_window_disables_repeat_avoidance(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Yesterday again']);
        $this->plan('2026-12-13', $item, ['status' => 'eaten']);

        $preview = $this->preview(['repeat_days' => 0]);

        $this->assertNotEmpty($preview['entries']);
        $this->assertSame([], $preview['gaps']);
    }

    public function test_only_main_and_complete_ideas_are_candidates(): void
    {
        $this->makeItem($this->household, ['name' => 'Side salad', 'category' => MenuItemCategory::Side]);
        $this->makeItem($this->household, ['name' => 'Brownies', 'category' => MenuItemCategory::Dessert]);
        $this->makeItem($this->household, ['name' => 'Sheet pan chicken', 'category' => MenuItemCategory::Complete]);

        $names = $this->entryNames($this->preview(['repeat_days' => 7]));

        $this->assertSame(['Sheet pan chicken'], $names);
    }

    public function test_ideas_for_other_meal_types_and_archived_ideas_are_skipped(): void
    {
        $this->makeItem($this->household, ['name' => 'Lunch only'], [MealType::Lunch->value]);
        $this->makeItem($this->household, ['name' => 'Archived dinner', 'archived_at' => now()]);
        $this->makeItem($this->household, ['name' => 'Current dinner']);

        $names = $this->entryNames($this->preview(['repeat_days' => 7]));

        $this->assertSame(['Current dinner'], $names);
    }

    public function test_excluded_ideas_and_tags_are_never_suggested(): void
    {
        $this->makeItem($this->household, ['name' => 'Excluded idea']);
        $tagged = $this->makeItem($this->household, ['name' => 'Excluded by tag']);
        $tag = $this->addTag($this->household, $tagged, 'seafood');
        $this->makeItem($this->household, ['name' => 'Allowed idea']);

        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.exclusions.update'), [
                'menu_item_ids' => [$this->household->menuItems()->where('name', 'Excluded idea')->value('id')],
                'tag_ids' => [$tag->getKey()],
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $names = $this->entryNames($this->preview(['repeat_days' => 7]));

        $this->assertSame(['Allowed idea'], $names);
    }

    public function test_insufficient_candidates_explains_gaps_without_relaxing_anything(): void
    {
        $this->makeItem($this->household, ['name' => 'Solo dinner']);

        $preview = $this->preview(['repeat_days' => 7]);

        $this->assertSame(['Solo dinner'], $this->entryNames($preview));
        $this->assertSame(6, count($preview['gaps']));
        $this->assertSame('repeat_window', $preview['gaps'][0]['reason']);
        $this->assertStringContainsString('repeat window', $preview['gaps'][0]['message']);

        // Nothing was invented and nothing was written.
        $this->assertSame(0, MealPlan::query()->count());
    }

    public function test_no_ideas_produces_a_no_candidates_explanation(): void
    {
        $preview = $this->preview();

        $this->assertSame([], $preview['entries']);
        $this->assertSame('no_candidates', $preview['gaps'][0]['reason']);
    }

    public function test_fully_excluded_menu_explains_the_exclusion(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Only idea']);

        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.exclusions.update'), [
                'menu_item_ids' => [$item->getKey()],
                'tag_ids' => [],
                'version' => 1,
            ]);

        $preview = $this->preview();

        $this->assertSame([], $preview['entries']);
        $this->assertSame('all_excluded', $preview['gaps'][0]['reason']);
    }

    public function test_pinned_entries_are_preserved_and_constrain_the_repeat_window(): void
    {
        $pinned = $this->makeItem($this->household, ['name' => 'Pinned dinner']);
        $this->makeItem($this->household, ['name' => 'Other dinner']);

        $preview = $this->preview([
            'repeat_days' => 7,
            'pinned' => [
                ['meal_date' => '2026-12-14', 'menu_item_id' => $pinned->getKey()],
            ],
        ]);

        $first = $preview['entries'][0];

        $this->assertSame('2026-12-14', $first['meal_date']);
        $this->assertSame('Pinned dinner', $first['name']);
        $this->assertSame('pinned', $first['source']);
    }

    public function test_completed_skipped_locked_and_not_home_slots_are_preserved(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Existing dinner']);

        $this->plan('2026-12-14', $item, ['status' => 'eaten']);
        $this->plan('2026-12-15', $item, ['status' => 'skipped']);
        $this->plan('2026-12-16', $item, ['is_locked' => true]);
        $this->plan('2026-12-17', null, ['kind' => 'eating_out']);
        $this->plan('2026-12-18', null, ['kind' => 'no_meal']);

        $preview = $this->preview(['repeat_days' => 0]);

        $reasons = array_column($preview['preserved'], 'reason');

        $this->assertSame(['completed', 'skipped', 'locked', 'not_at_home', 'not_at_home'], $reasons);
        $this->assertSame(['2026-12-19', '2026-12-20'], array_column($preview['entries'], 'meal_date'));
    }

    public function test_unlocked_planned_slots_are_only_replaced_when_explicitly_requested(): void
    {
        $existing = $this->plan('2026-12-14', $this->makeItem($this->household, ['name' => 'Old hack']));
        $this->makeItem($this->household, ['name' => 'New idea']);

        $default = $this->preview(['repeat_days' => 0]);
        $this->assertSame('already_planned', $default['preserved'][0]['reason']);
        $this->assertNotContains('2026-12-14', array_column($default['entries'], 'meal_date'));

        $replacing = $this->preview(['repeat_days' => 0, 'replace_unlocked' => true]);
        $entry = $replacing['entries'][0];

        $this->assertSame('2026-12-14', $entry['meal_date']);
        $this->assertSame($existing->getKey(), $entry['replaces_meal_plan_id']);
        $this->assertSame($existing->version, $entry['replaces_version']);
    }

    public function test_leftover_nights_are_optional(): void
    {
        $this->makeItem($this->household, ['name' => 'Dinner one']);
        $this->makeItem($this->household, ['name' => 'Dinner two']);

        $without = $this->preview(['repeat_days' => 0]);
        $this->assertNotContains('leftovers', array_column($without['entries'], 'kind'));

        $with = $this->preview(['repeat_days' => 0, 'include_leftovers' => true]);

        $leftovers = array_values(array_filter(
            $with['entries'],
            fn (array $entry): bool => $entry['kind'] === 'leftovers',
        ));

        $this->assertCount(1, $leftovers);
        $this->assertNull($leftovers[0]['menu_item_id']);
        $this->assertSame('2026-12-20', $leftovers[0]['meal_date']);
    }

    public function test_commit_writes_the_accepted_preview(): void
    {
        $this->makeItem($this->household, ['name' => 'Commit me']);

        $preview = $this->preview(['repeat_days' => 7]);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => $preview['start_date'],
                'days' => $preview['days'],
                'meal_type' => $preview['meal_type'],
                'repeat_days' => $preview['repeat_days'],
                'entries' => $preview['entries'],
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $plan = $this->household->mealPlans()->sole();

        $this->assertSame('2026-12-14', $plan->meal_date->toDateString());
        $this->assertSame('planned', $plan->status);
        $this->assertSame('home', $plan->kind);
        $this->assertSame('Commit me', $plan->items()->sole()->name_snapshot);
    }

    public function test_rerolling_a_day_replaces_the_idea_it_was_showing(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $name) {
            $this->makeItem($this->household, ['name' => "Idea {$name}"]);
        }

        $first = $this->preview(['repeat_days' => 0, 'seed' => 9001]);
        $target = $first['entries'][0];

        $pins = collect($first['entries'])
            ->reject(fn (array $entry): bool => $entry['meal_date'] === $target['meal_date'])
            ->map(fn (array $entry): array => [
                'meal_date' => $entry['meal_date'],
                'menu_item_id' => $entry['menu_item_id'],
                'kind' => $entry['kind'],
            ])
            ->values()
            ->all();

        $second = $this->preview([
            'repeat_days' => 0,
            'seed' => 9002,
            'pinned' => $pins,
            'avoid' => [[
                'meal_date' => $target['meal_date'],
                'menu_item_id' => $target['menu_item_id'],
                'kind' => 'home',
            ]],
        ]);

        $rerolled = collect($second['entries'])
            ->firstWhere('meal_date', $target['meal_date']);

        $this->assertNotNull($rerolled);
        $this->assertNotSame($target['menu_item_id'], $rerolled['menu_item_id']);

        // The rest of the week is untouched and nothing dropped out.
        $this->assertSame($first['summary']['filled'], $second['summary']['filled']);
        $this->assertSame([], $second['gaps']);
    }

    public function test_rerolling_keeps_the_only_eligible_idea_instead_of_emptying_the_day(): void
    {
        $only = $this->makeItem($this->household, ['name' => 'Only option']);

        $first = $this->preview(['repeat_days' => 0]);
        $date = $first['entries'][0]['meal_date'];

        $second = $this->preview([
            'repeat_days' => 0,
            'seed' => 4321,
            'avoid' => [[
                'meal_date' => $date,
                'menu_item_id' => $only->getKey(),
                'kind' => 'home',
            ]],
        ]);

        $entry = collect($second['entries'])->firstWhere('meal_date', $date);

        $this->assertNotNull($entry);
        $this->assertSame('Only option', $entry['name']);
        $this->assertSame('home', $entry['kind']);

        // A rejected idea never leaves a hole in the week.
        $this->assertSame([], $second['gaps']);
    }

    public function test_rerolling_a_leftover_night_produces_a_real_meal(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $name) {
            $this->makeItem($this->household, ['name' => "Idea {$name}"]);
        }

        $first = $this->preview(['repeat_days' => 0, 'include_leftovers' => true]);
        $leftover = collect($first['entries'])->firstWhere('kind', 'leftovers');

        $this->assertNotNull($leftover);
        $this->assertSame('2026-12-20', $leftover['meal_date']);

        $second = $this->preview([
            'repeat_days' => 0,
            'include_leftovers' => true,
            'seed' => 777,
            'avoid' => [[
                'meal_date' => '2026-12-20',
                'menu_item_id' => null,
                'kind' => 'leftovers',
            ]],
        ]);

        $replacement = collect($second['entries'])
            ->firstWhere('meal_date', '2026-12-20');

        $this->assertNotNull($replacement);
        $this->assertSame('home', $replacement['kind']);
        $this->assertNotNull($replacement['menu_item_id']);

        // Still exactly one leftover night for the week.
        $this->assertSame(1, $second['summary']['leftovers']);
    }

    public function test_a_pinned_leftover_night_is_preserved(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $name) {
            $this->makeItem($this->household, ['name' => "Idea {$name}"]);
        }

        $first = $this->preview(['repeat_days' => 0, 'include_leftovers' => true]);

        $pins = collect($first['entries'])
            ->map(fn (array $entry): array => [
                'meal_date' => $entry['meal_date'],
                'menu_item_id' => $entry['menu_item_id'],
                'kind' => $entry['kind'],
            ])
            ->values()
            ->all();

        $second = $this->preview([
            'repeat_days' => 0,
            'include_leftovers' => true,
            'seed' => 31337,
            'pinned' => $pins,
        ]);

        $shape = fn (array $preview): array => array_map(
            fn (array $entry): array => [
                $entry['meal_date'],
                $entry['kind'],
                $entry['menu_item_id'],
            ],
            $preview['entries'],
        );

        $this->assertSame(
            $shape($first),
            $shape($second),
            'Pinning every entry, including the leftover night, should reproduce the week exactly.',
        );
    }

    public function test_commit_replaces_an_unlocked_planned_slot_when_requested(): void
    {
        $existing = $this->plan('2026-12-14', $this->makeItem($this->household, ['name' => 'Old hack']));
        $fresh = $this->makeItem($this->household, ['name' => 'Fresh idea']);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => self::START,
                'days' => 7,
                'meal_type' => MealType::Dinner->value,
                'repeat_days' => 0,
                'entries' => [[
                    'meal_date' => '2026-12-14',
                    'meal_type' => MealType::Dinner->value,
                    'kind' => 'home',
                    'menu_item_id' => $fresh->getKey(),
                    'replaces_meal_plan_id' => $existing->getKey(),
                    'replaces_version' => $existing->version,
                ]],
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $updated = $existing->refresh();

        $this->assertSame(2, $updated->version);
        $this->assertSame('Fresh idea', $updated->items()->sole()->name_snapshot);
        $this->assertSame(1, MealPlan::query()->count());
    }

    public function test_commit_can_write_a_leftover_night(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => self::START,
                'days' => 7,
                'meal_type' => MealType::Dinner->value,
                'repeat_days' => 0,
                'entries' => [[
                    'meal_date' => '2026-12-16',
                    'meal_type' => MealType::Dinner->value,
                    'kind' => 'leftovers',
                    'menu_item_id' => null,
                ]],
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $plan = $this->household->mealPlans()->sole();

        $this->assertSame('leftovers', $plan->kind);
        $this->assertSame(0, $plan->items()->count());
    }

    public function test_commit_rejects_a_slot_filled_after_the_preview(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Racing dinner']);
        $preview = $this->preview(['repeat_days' => 7]);

        $this->plan('2026-12-14', $item);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => $preview['start_date'],
                'days' => $preview['days'],
                'meal_type' => $preview['meal_type'],
                'repeat_days' => $preview['repeat_days'],
                'entries' => $preview['entries'],
            ]);

        $response->assertSessionHasErrors('planner');
        $this->assertSame(1, MealPlan::query()->count());
    }

    public function test_commit_rejects_a_stale_replacement_version(): void
    {
        $existing = $this->plan('2026-12-14', $this->makeItem($this->household, ['name' => 'Old hack']));
        $replacement = $this->makeItem($this->household, ['name' => 'Fresh idea']);

        $existing->forceFill(['version' => 5])->save();

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => self::START,
                'days' => 7,
                'meal_type' => MealType::Dinner->value,
                'repeat_days' => 0,
                'entries' => [[
                    'meal_date' => '2026-12-14',
                    'meal_type' => MealType::Dinner->value,
                    'kind' => 'home',
                    'menu_item_id' => $replacement->getKey(),
                    'replaces_meal_plan_id' => $existing->getKey(),
                    'replaces_version' => 1,
                ]],
            ]);

        $response->assertSessionHasErrors('planner');
        $this->assertSame('Old hack', $existing->refresh()->items()->sole()->name_snapshot);
    }

    public function test_commit_never_replaces_a_completed_meal(): void
    {
        $existing = $this->plan('2026-12-14', $this->makeItem($this->household, ['name' => 'Already eaten']), ['status' => 'eaten']);
        $replacement = $this->makeItem($this->household, ['name' => 'Fresh idea']);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => self::START,
                'days' => 7,
                'meal_type' => MealType::Dinner->value,
                'repeat_days' => 0,
                'entries' => [[
                    'meal_date' => '2026-12-14',
                    'meal_type' => MealType::Dinner->value,
                    'kind' => 'home',
                    'menu_item_id' => $replacement->getKey(),
                    'replaces_meal_plan_id' => $existing->getKey(),
                    'replaces_version' => $existing->version,
                ]],
            ]);

        $response->assertSessionHasErrors('planner');
        $this->assertSame('Already eaten', $existing->refresh()->items()->sole()->name_snapshot);
        $this->assertSame('eaten', $existing->refresh()->status);
    }

    public function test_commit_rejects_exclusions_added_after_the_preview(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Suddenly excluded']);
        $preview = $this->preview(['repeat_days' => 7]);

        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.exclusions.update'), [
                'menu_item_ids' => [$item->getKey()],
                'tag_ids' => [],
                'version' => 1,
            ]);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => $preview['start_date'],
                'days' => $preview['days'],
                'meal_type' => $preview['meal_type'],
                'repeat_days' => $preview['repeat_days'],
                'entries' => $preview['entries'],
            ]);

        $response->assertSessionHasErrors('planner');
        $this->assertSame(0, MealPlan::query()->count());
    }

    public function test_commit_rejects_a_repeat_window_violation_added_after_the_preview(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Repeat offender']);
        $preview = $this->preview(['repeat_days' => 7]);

        // Someone schedules the same dinner two days before the previewed slot.
        $this->plan('2026-12-13', $item);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => $preview['start_date'],
                'days' => $preview['days'],
                'meal_type' => $preview['meal_type'],
                'repeat_days' => 7,
                'entries' => $preview['entries'],
            ]);

        $response->assertSessionHasErrors('planner');
        $this->assertSame(1, MealPlan::query()->count());
    }

    public function test_commit_cannot_reach_another_kitchens_ideas(): void
    {
        $stranger = User::factory()->create();
        $other = $this->createHouseholdFor($stranger);
        $theirItem = $this->makeItem($other, ['name' => 'Not yours']);

        $response = $this->actingAs($this->owner)
            ->post(route('planner.commit'), [
                'start_date' => self::START,
                'days' => 7,
                'meal_type' => MealType::Dinner->value,
                'repeat_days' => 0,
                'entries' => [[
                    'meal_date' => '2026-12-14',
                    'meal_type' => MealType::Dinner->value,
                    'kind' => 'home',
                    'menu_item_id' => $theirItem->getKey(),
                ]],
            ]);

        $response->assertSessionHasErrors('planner');
        $this->assertSame(0, MealPlan::query()->count());
    }

    public function test_a_non_member_cannot_generate_for_a_kitchen(): void
    {
        $outsider = User::factory()->create();
        $this->createHouseholdFor($outsider);

        // The outsider's current household is their own, so a preview always
        // resolves inside their own Kitchen and never sees this one.
        $this->makeItem($this->household, ['name' => 'Private dinner']);

        $response = $this->actingAs($outsider)->postJson(route('planner.preview'), [
            'start_date' => self::START,
            'days' => 7,
            'meal_type' => MealType::Dinner->value,
            'repeat_days' => 7,
        ]);

        $response->assertOk();
        $this->assertSame([], $response->json('entries'));
    }

    public function test_planning_preferences_are_version_protected(): void
    {
        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.update'), [
                'default_duration' => 14,
                'repeat_days' => 7,
                'prefer_quick_weekdays' => true,
                'prefer_variety' => false,
                'prefer_favorites' => true,
                'include_leftovers' => true,
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('household_preferences', [
            'household_id' => $this->household->getKey(),
            'default_duration' => 14,
            'repeat_days' => 7,
            'version' => 2,
        ]);

        // Re-submitting the old version is rejected rather than overwriting.
        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.update'), [
                'default_duration' => 30,
                'repeat_days' => 30,
                'version' => 1,
            ])
            ->assertSessionHasErrors('version');

        $this->assertSame(14, (int) $this->household->preferences()->sole()->default_duration);
    }

    public function test_exclusion_changes_share_the_preference_version(): void
    {
        $item = $this->makeItem($this->household, ['name' => 'Skip me']);

        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.exclusions.update'), [
                'menu_item_ids' => [$item->getKey()],
                'tag_ids' => [],
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, (int) $this->household->preferences()->sole()->version);

        // A stale exclusion write cannot clobber a newer preference save.
        $this->actingAs($this->owner)
            ->patch(route('kitchen.planning.exclusions.update'), [
                'menu_item_ids' => [],
                'tag_ids' => [],
                'version' => 1,
            ])
            ->assertSessionHasErrors('version');

        $this->assertDatabaseHas('household_excluded_menu_items', [
            'household_id' => $this->household->getKey(),
            'menu_item_id' => $item->getKey(),
        ]);
    }

    public function test_members_can_generate_and_save_planning_settings(): void
    {
        $member = User::factory()->create();
        $this->addMember($this->household, $member);

        $this->actingAs($member)
            ->patch(route('kitchen.planning.update'), [
                'default_duration' => 7,
                'repeat_days' => 30,
                'version' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(30, (int) $this->household->preferences()->sole()->repeat_days);
    }

    public function test_planner_page_exposes_planning_defaults(): void
    {
        $this->actingAs($this->owner)
            ->get('/planner')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner')
                ->where('planning.default_duration', 7)
                ->where('planning.repeat_days', 14)
                ->has('planningOptions.durations', 3)
                ->has('planningOptions.repeatWindows', 4));
    }

    public function test_kitchen_page_exposes_planning_settings_and_exclusion_options(): void
    {
        $this->makeItem($this->household, ['name' => 'Visible idea']);

        $this->actingAs($this->owner)
            ->get('/kitchen')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kitchen')
                ->where('planning.repeat_days', 14)
                ->has('planningOptions.durations', 3)
                ->has('menuItemOptions', 1)
                ->has('tagOptions', 0));
    }
}
