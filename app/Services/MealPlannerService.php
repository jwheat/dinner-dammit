<?php

namespace App\Services;

use App\Enums\MealPlanKind;
use App\Enums\MealPlanStatus;
use App\Enums\MenuItemCategory;
use App\Exceptions\PlannerConflictException;
use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MenuItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Deterministic automatic meal planning (MVP §4).
 *
 * Rule of the house: nothing is written until the product owner says so. The
 * preview is ephemeral and read-only; commit revalidates everything inside a
 * transaction because the Calendar may have moved on since the preview.
 *
 * The generator is deterministic for a given seed so tests (and users hitting
 * "generate" twice) get reproducible results. Fresh randomness is requested
 * explicitly by supplying a new seed, which is how individual reroll works.
 */
class MealPlannerService
{
    /** Prep-time ceiling that counts as a quick weekday meal. */
    private const QUICK_MINUTES = 30;

    /** Randomness ceiling so ranking, not luck, decides most picks. */
    private const RANDOMNESS_BOUND = 13;

    public function __construct(
        private readonly MealPlanService $plans,
        private readonly PlanningSettingsService $settings,
    ) {}

    /**
     * Build a read-only preview. No meal plans are created, updated or locked.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function preview(Household $household, array $input): array
    {
        $start = Carbon::parse((string) $input['start_date'])->startOfDay();
        $days = (int) $input['days'];
        $mealType = (string) $input['meal_type'];
        $repeatDays = (int) $input['repeat_days'];
        $seed = $input['seed'] !== null && $input['seed'] !== ''
            ? (int) $input['seed']
            : $this->defaultSeed($household, $input);

        $replaceUnlocked = (bool) ($input['replace_unlocked'] ?? false);
        $preferFavorites = (bool) ($input['prefer_favorites'] ?? true);
        $preferVariety = (bool) ($input['prefer_variety'] ?? true);
        $preferQuick = (bool) ($input['prefer_quick_weekdays'] ?? true);

        $dates = [];

        for ($i = 0; $i < $days; $i++) {
            $dates[] = $start->copy()->addDays($i)->toDateString();
        }

        $rangeStart = $dates[0];
        $rangeEnd = $dates[$days - 1];

        // Occurrences just outside the range still constrain the repeat window,
        // so the lookup window is padded by the repeat window itself.
        $padding = $repeatDays + 1;

        $windowPlans = $household->mealPlans()
            ->with('items')
            ->whereBetween('meal_date', [
                $start->copy()->subDays($padding)->toDateString(),
                $start->copy()->addDays($days - 1 + $padding)->toDateString(),
            ])
            ->get();

        $bySlot = [];

        foreach ($windowPlans as $plan) {
            $bySlot[$plan->meal_date->toDateString().'|'.$plan->meal_type] = $plan;
        }

        [$occurrences, $lastSeen] = $this->occurrences($windowPlans);
        $lastEaten = $this->lastEatenDates($household);

        foreach ($lastEaten as $menuItemId => $date) {
            if (! isset($lastSeen[$menuItemId]) || $lastSeen[$menuItemId] < $date) {
                $lastSeen[$menuItemId] = $date;
            }
        }

        $pool = $this->candidatePool($household, $mealType);
        $eligible = $this->withoutExcluded($household, $pool);

        [$targets, $replacements, $preserved] = $this->planTargets(
            $bySlot,
            $dates,
            $mealType,
            $replaceUnlocked,
        );

        $pinned = $this->pinnedEntries($input['pinned'] ?? [], $targets, $eligible);
        $pinnedLeftovers = $this->pinnedLeftoverDates($input['pinned'] ?? [], $targets, $pinned);

        // Rerolling one day means "not this idea, please". The avoided idea is
        // penalised rather than removed, so a Menu with no alternative still
        // produces a plan instead of an empty slot. Rerolling a leftover night
        // asks for a real meal there instead.
        $avoid = $this->avoidedIdeas($input['avoid'] ?? []);
        $avoidLeftovers = $this->avoidedLeftoverDates($input['avoid'] ?? []);

        $leftovers = $this->leftoverSlots(
            $targets,
            $pinned,
            $pinnedLeftovers,
            $avoidLeftovers,
            (bool) ($input['include_leftovers'] ?? false),
        );

        $entries = [];
        $gaps = [];
        $chosenCount = [];
        $recentTags = [];

        foreach ($dates as $date) {
            if (isset($pinned[$date])) {
                $item = $pinned[$date];
                $entries[] = $this->entryForItem($date, $mealType, $item, 'pinned', $replacements[$date] ?? null);

                $menuItemId = (int) $item->getKey();
                $occurrences[$menuItemId][] = $date;
                $chosenCount[$menuItemId] = ($chosenCount[$menuItemId] ?? 0) + 1;
                $recentTags = $this->pushRecentTags($recentTags, $item);

                continue;
            }

            if (isset($leftovers[$date])) {
                $entries[] = $this->leftoverEntry($date, $mealType, $replacements[$date] ?? null);

                continue;
            }

            if (! isset($targets[$date])) {
                continue;
            }

            $item = $this->chooseCandidate(
                $eligible,
                $date,
                $repeatDays,
                $occurrences,
                $lastSeen,
                $chosenCount,
                $recentTags,
                $seed,
                $preferFavorites,
                $preferQuick,
                $preferVariety,
                $avoid[$date] ?? null,
            );

            if ($item === null) {
                $reason = $this->gapReason($pool, $eligible);

                $gaps[] = [
                    'meal_date' => $date,
                    'reason' => $reason,
                    'message' => $this->gapMessage($reason, $mealType, count($eligible)),
                ];

                continue;
            }

            $entries[] = $this->entryForItem($date, $mealType, $item, 'generated', $replacements[$date] ?? null);

            $menuItemId = (int) $item->getKey();
            $occurrences[$menuItemId][] = $date;
            $chosenCount[$menuItemId] = ($chosenCount[$menuItemId] ?? 0) + 1;
            $recentTags = $this->pushRecentTags($recentTags, $item);
        }

        $relaxation = null;

        foreach ($gaps as $gap) {
            if ($gap['reason'] === 'repeat_window' && $repeatDays > 0) {
                $relaxation = [
                    'repeat_days' => 0,
                    'label' => 'Ignore the repeat window this time',
                ];

                break;
            }
        }

        return [
            'seed' => $seed,
            'start_date' => $rangeStart,
            'end_date' => $rangeEnd,
            'days' => $days,
            'meal_type' => $mealType,
            'repeat_days' => $repeatDays,
            'entries' => $entries,
            'gaps' => $gaps,
            'preserved' => $preserved,
            'relaxation' => $relaxation,
            'summary' => [
                'slots' => $days,
                'filled' => count($entries),
                'gaps' => count($gaps),
                'replaced' => count(array_filter(
                    $entries,
                    fn (array $entry): bool => $entry['replaces_meal_plan_id'] !== null,
                )),
                'preserved' => count($preserved),
                'leftovers' => count($leftovers),
            ],
        ];
    }

    /**
     * Save an accepted preview. Everything is revalidated inside one
     * transaction: authorization, versions, protected entries, exclusions and
     * the repeat window. Any drift raises a conflict instead of overwriting.
     *
     * @param  array<string, mixed>  $input
     * @return int number of slots written
     */
    public function commit(Household $household, User $user, array $input): int
    {
        $start = Carbon::parse((string) $input['start_date'])->startOfDay();
        $days = (int) $input['days'];
        $mealType = (string) $input['meal_type'];
        $repeatDays = (int) $input['repeat_days'];
        $rangeStart = $start->toDateString();
        $rangeEnd = $start->copy()->addDays($days - 1)->toDateString();

        if (! in_array($mealType, $household->enabledMealTypeValues(), true)) {
            throw new PlannerConflictException('That meal type is no longer enabled for this Kitchen. Reload and try again.');
        }

        try {
            return DB::transaction(function () use (
                $household,
                $user,
                $input,
                $mealType,
                $repeatDays,
                $rangeStart,
                $rangeEnd,
            ): int {
                $prepared = $this->prepareEntries($household, $input['entries'], $mealType, $rangeStart, $rangeEnd);

                $this->assertRepeatWindow($household, $prepared, $repeatDays, $rangeEnd);

                $saved = 0;

                foreach ($prepared as $entry) {
                    $existingId = $entry['replaces_meal_plan_id'];

                    if ($existingId !== null) {
                        $this->replaceSlot($household, $entry, $mealType);
                        $saved++;

                        continue;
                    }

                    $this->createSlot($household, $user, $entry, $mealType);
                    $saved++;
                }

                return $saved;
            });
        } catch (QueryException $exception) {
            // Two members can generate the same slot at the same time. The
            // unique (household, date, type) constraint is the real referee.
            if ($this->isUniqueViolation($exception)) {
                throw new PlannerConflictException('Someone filled one of those slots since the preview. Reload and try again.');
            }

            throw $exception;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawEntries
     * @return array<int, array<string, mixed>>
     */
    private function prepareEntries(Household $household, array $rawEntries, string $mealType, string $rangeStart, string $rangeEnd): array
    {
        $itemIds = [];

        foreach ($rawEntries as $raw) {
            if (isset($raw['menu_item_id']) && $raw['menu_item_id'] !== null && $raw['menu_item_id'] !== '') {
                $itemIds[] = (int) $raw['menu_item_id'];
            }
        }

        $items = $household->menuItems()
            ->with('tags')
            ->findMany(array_values(array_unique($itemIds)))
            ->keyBy(fn (MenuItem $item): int => (int) $item->getKey());

        $excludedItemIds = $this->settings->excludedMenuItemIds($household);
        $excludedTagIds = $this->settings->excludedTagIds($household);

        $prepared = [];
        $seenSlots = [];

        foreach ($rawEntries as $raw) {
            $date = (string) ($raw['meal_date'] ?? '');
            $kind = (string) ($raw['kind'] ?? MealPlanKind::Home->value);

            if ($date < $rangeStart || $date > $rangeEnd) {
                throw new PlannerConflictException('That preview covered a different date range. Reload and generate again.');
            }

            if ((string) ($raw['meal_type'] ?? '') !== $mealType) {
                throw new PlannerConflictException('That preview covered a different meal type. Reload and generate again.');
            }

            if (! in_array($kind, [MealPlanKind::Home->value, MealPlanKind::Leftovers->value], true)) {
                throw new PlannerConflictException('Generation only creates home meals and leftover nights.');
            }

            $slotKey = $date.'|'.$mealType;

            if (isset($seenSlots[$slotKey])) {
                throw new PlannerConflictException('That preview listed the same slot twice. Reload and generate again.');
            }

            $seenSlots[$slotKey] = true;

            $menuItemId = isset($raw['menu_item_id']) && $raw['menu_item_id'] !== null && $raw['menu_item_id'] !== ''
                ? (int) $raw['menu_item_id']
                : null;

            $item = $menuItemId === null ? null : $items->get($menuItemId);

            if ($menuItemId !== null) {
                if ($item === null || $item->isArchived()) {
                    throw new PlannerConflictException('One of those ideas is no longer on the Menu. Reload and generate again.');
                }

                if (! in_array($item->category->value, $this->mainCategories(), true)) {
                    throw new PlannerConflictException('Generation only schedules main or complete meals.');
                }

                if (in_array((int) $item->getKey(), $excludedItemIds, true) || $this->hasExcludedTag($item, $excludedTagIds)) {
                    throw new PlannerConflictException('One of those ideas is now excluded in your planning settings. Nothing was relaxed.');
                }
            }

            if ($kind === MealPlanKind::Home->value && $item === null) {
                throw new PlannerConflictException('A home meal needs a dish. Reload and generate again.');
            }

            $prepared[] = [
                'meal_date' => $date,
                'meal_type' => $mealType,
                'kind' => $kind,
                'menu_item_id' => $menuItemId,
                'dishes' => $item === null
                    ? []
                    : [[
                        'menu_item_id' => (int) $item->getKey(),
                        'role' => 'main',
                        'name' => $item->name,
                        'description' => $item->description,
                    ]],
                'replaces_meal_plan_id' => isset($raw['replaces_meal_plan_id']) && $raw['replaces_meal_plan_id'] !== null
                    ? (int) $raw['replaces_meal_plan_id']
                    : null,
                'replaces_version' => isset($raw['replaces_version']) && $raw['replaces_version'] !== null
                    ? (int) $raw['replaces_version']
                    : null,
            ];
        }

        return $prepared;
    }

    /**
     * @param  array<int, array<string, mixed>>  $prepared
     */
    private function assertRepeatWindow(Household $household, array $prepared, int $repeatDays, string $rangeEnd): void
    {
        if ($repeatDays <= 0) {
            return;
        }

        $replacedIds = array_values(array_filter(
            array_column($prepared, 'replaces_meal_plan_id'),
            fn (?int $id): bool => $id !== null,
        ));

        $oldest = $prepared[0]['meal_date'];

        foreach ($prepared as $entry) {
            if ($entry['meal_date'] < $oldest) {
                $oldest = $entry['meal_date'];
            }
        }

        $padding = $repeatDays + 1;

        $windowPlans = $household->mealPlans()
            ->with('items')
            ->whereBetween('meal_date', [
                Carbon::parse($oldest)->subDays($padding)->toDateString(),
                Carbon::parse($rangeEnd)->addDays($padding)->toDateString(),
            ])
            ->whereNotIn('id', $replacedIds ?: [0])
            ->get();

        [$occurrences] = $this->occurrences($windowPlans);

        foreach ($prepared as $index => $entry) {
            $menuItemId = $entry['menu_item_id'];

            if ($menuItemId === null) {
                continue;
            }

            foreach ($occurrences[$menuItemId] ?? [] as $existingDate) {
                if ($this->dayGap($existingDate, $entry['meal_date']) < $repeatDays) {
                    throw new PlannerConflictException("These plans no longer fit your {$repeatDays}-day repeat window ({$entry['meal_date']}). Reload and generate again.");
                }
            }

            foreach ($prepared as $otherIndex => $other) {
                if ($otherIndex === $index || $other['menu_item_id'] !== $menuItemId) {
                    continue;
                }

                if ($this->dayGap($other['meal_date'], $entry['meal_date']) < $repeatDays) {
                    throw new PlannerConflictException("These plans no longer fit your {$repeatDays}-day repeat window ({$entry['meal_date']}). Reload and generate again.");
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function replaceSlot(Household $household, array $entry, string $mealType): void
    {
        $existing = $household->mealPlans()
            ->whereKey($entry['replaces_meal_plan_id'])
            ->lockForUpdate()
            ->first();

        if ($existing === null) {
            throw new PlannerConflictException('That plan changed since the preview. Reload and generate again.');
        }

        if ($existing->meal_date->toDateString() !== $entry['meal_date'] || $existing->meal_type !== $mealType) {
            throw new PlannerConflictException('That plan moved since the preview. Reload and generate again.');
        }

        if ($entry['replaces_version'] !== null && $existing->version !== $entry['replaces_version']) {
            throw new PlannerConflictException('That plan changed in another tab. Reload and generate again.');
        }

        if ($existing->isCompleted()
            || $existing->is_locked
            || ! in_array($existing->kind, [MealPlanKind::Home->value, MealPlanKind::Leftovers->value], true)) {
            throw new PlannerConflictException('A protected meal changed since the preview. Nothing was overwritten.');
        }

        $existing->forceFill([
            'kind' => $entry['kind'],
            'notes' => null,
            'version' => $existing->version + 1,
        ])->save();

        $this->plans->syncDishes($existing, $entry['dishes']);
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function createSlot(Household $household, User $user, array $entry, string $mealType): void
    {
        $occupied = $household->mealPlans()
            ->whereDate('meal_date', $entry['meal_date'])
            ->where('meal_type', $mealType)
            ->lockForUpdate()
            ->first();

        if ($occupied !== null) {
            throw new PlannerConflictException('Someone filled one of those slots since the preview. Reload and try again.');
        }

        $this->plans->create($household, $user, [
            'meal_date' => $entry['meal_date'],
            'meal_type' => $mealType,
            'kind' => $entry['kind'],
            'notes' => null,
        ], $entry['dishes']);
    }

    /**
     * @param  Collection<int, MealPlan>  $plans
     * @return array{0: array<int, array<int, string>>, 1: array<int, string>}
     */
    private function occurrences(Collection $plans): array
    {
        $occurrences = [];
        $lastSeen = [];

        foreach ($plans as $plan) {
            // Skipped meals are decisions, not consumption, so they never
            // constrain the repeat window.
            if ($plan->status === MealPlanStatus::Skipped->value) {
                continue;
            }

            if ($plan->kind === MealPlanKind::NoMeal->value) {
                continue;
            }

            $date = $plan->meal_date->toDateString();

            foreach ($plan->items as $item) {
                if ($item->menu_item_id === null) {
                    continue;
                }

                $menuItemId = (int) $item->menu_item_id;
                $occurrences[$menuItemId][] = $date;

                if (! isset($lastSeen[$menuItemId]) || $lastSeen[$menuItemId] < $date) {
                    $lastSeen[$menuItemId] = $date;
                }
            }
        }

        return [$occurrences, $lastSeen];
    }

    /**
     * @return array<int, string> menu item id => most recent eaten date
     */
    private function lastEatenDates(Household $household): array
    {
        $rows = DB::table('meal_plan_items')
            ->join('meal_plans', 'meal_plans.id', '=', 'meal_plan_items.meal_plan_id')
            ->where('meal_plans.household_id', $household->getKey())
            ->where('meal_plans.status', MealPlanStatus::Eaten->value)
            ->whereNotNull('meal_plan_items.menu_item_id')
            ->groupBy('meal_plan_items.menu_item_id')
            ->selectRaw('meal_plan_items.menu_item_id as menu_item_id, max(meal_plans.meal_date) as last_date')
            ->get();

        $dates = [];

        foreach ($rows as $row) {
            $dates[(int) $row->menu_item_id] = substr((string) $row->last_date, 0, 10);
        }

        return $dates;
    }

    /**
     * @return Collection<int, MenuItem>
     */
    private function candidatePool(Household $household, string $mealType): Collection
    {
        return $household->menuItems()
            ->active()
            ->whereIn('category', $this->mainCategories())
            ->whereHas('mealTypeAssignments', fn ($query) => $query->where('meal_type', $mealType))
            ->with('tags')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, MenuItem>  $pool
     * @return Collection<int, MenuItem>
     */
    private function withoutExcluded(Household $household, Collection $pool): Collection
    {
        $excludedItemIds = $this->settings->excludedMenuItemIds($household);
        $excludedTagIds = $this->settings->excludedTagIds($household);

        return $pool
            ->reject(fn (MenuItem $item): bool => in_array((int) $item->getKey(), $excludedItemIds, true)
                || $this->hasExcludedTag($item, $excludedTagIds))
            ->values();
    }

    /**
     * @param  array<int, int>  $excludedTagIds
     */
    private function hasExcludedTag(MenuItem $item, array $excludedTagIds): bool
    {
        if ($excludedTagIds === []) {
            return false;
        }

        foreach ($item->tags as $tag) {
            if (in_array((int) $tag->getKey(), $excludedTagIds, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decide which slots generation may touch. Anything completed, skipped,
     * locked or deliberately not-at-home is preserved untouched.
     *
     * @param  array<string, MealPlan>  $bySlot
     * @param  array<int, string>  $dates
     * @return array{0: array<string, true>, 1: array<string, MealPlan>, 2: array<int, array<string, mixed>>}
     */
    private function planTargets(array $bySlot, array $dates, string $mealType, bool $replaceUnlocked): array
    {
        $targets = [];
        $replacements = [];
        $preserved = [];

        foreach ($dates as $date) {
            $existing = $bySlot[$date.'|'.$mealType] ?? null;

            if ($existing === null) {
                $targets[$date] = true;

                continue;
            }

            $reason = $this->preservationReason($existing);

            if ($reason !== null) {
                $preserved[] = $this->preservedEntry($date, $existing, $reason);

                continue;
            }

            if ($replaceUnlocked) {
                $targets[$date] = true;
                $replacements[$date] = $existing;

                continue;
            }

            $preserved[] = $this->preservedEntry($date, $existing, 'already_planned');
        }

        return [$targets, $replacements, $preserved];
    }

    private function preservationReason(MealPlan $plan): ?string
    {
        if ($plan->isCompleted()) {
            return 'completed';
        }

        if ($plan->isSkipped()) {
            return 'skipped';
        }

        if ($plan->is_locked) {
            return 'locked';
        }

        if (in_array($plan->kind, [MealPlanKind::EatingOut->value, MealPlanKind::NoMeal->value], true)) {
            return 'not_at_home';
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function preservedEntry(string $date, MealPlan $plan, string $reason): array
    {
        return [
            'meal_date' => $date,
            'status' => $plan->status,
            'kind' => $plan->kind,
            'reason' => $reason,
        ];
    }

    /**
     * Locked preview entries are temporary frontend state. The client sends
     * them back as pins; the server only honours pins for slots it may fill.
     *
     * @param  array<int, mixed>  $pins
     * @param  array<string, true>  $targets
     * @param  Collection<int, MenuItem>  $eligible
     * @return array<string, MenuItem>
     */
    private function pinnedEntries(array $pins, array $targets, Collection $eligible): array
    {
        $byId = $eligible->keyBy(fn (MenuItem $item): int => (int) $item->getKey());
        $pinned = [];

        foreach ($pins as $pin) {
            if (! is_array($pin)) {
                continue;
            }

            $date = (string) ($pin['meal_date'] ?? '');
            $menuItemId = isset($pin['menu_item_id']) ? (int) $pin['menu_item_id'] : 0;

            if (! isset($targets[$date])) {
                continue;
            }

            $item = $byId->get($menuItemId);

            if ($item === null) {
                continue;
            }

            $pinned[$date] = $item;
        }

        return $pinned;
    }

    /**
     * A pinned leftover night has no menu idea, so it cannot travel through
     * pinnedEntries(). It is honoured separately so that pinning a whole week
     * keeps its leftover night exactly where the user left it.
     *
     * @param  array<int, mixed>  $pins
     * @param  array<string, true>  $targets
     * @param  array<string, MenuItem>  $pinnedHomeMeals
     * @return array<string, true>
     */
    private function pinnedLeftoverDates(array $pins, array $targets, array $pinnedHomeMeals): array
    {
        $dates = [];

        foreach ($pins as $pin) {
            if (! is_array($pin)) {
                continue;
            }

            if ((string) ($pin['kind'] ?? '') !== MealPlanKind::Leftovers->value) {
                continue;
            }

            $date = (string) ($pin['meal_date'] ?? '');

            if (! isset($targets[$date]) || isset($pinnedHomeMeals[$date])) {
                continue;
            }

            $dates[$date] = true;
        }

        return $dates;
    }

    /**
     * Reroll support: date => the idea the user just rejected for that date.
     * Only entries that name an idea are considered; a pin always wins.
     *
     * @param  array<int, mixed>  $avoid
     * @return array<string, int>
     */
    private function avoidedIdeas(array $avoid): array
    {
        $byDate = [];

        foreach ($avoid as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $date = (string) ($entry['meal_date'] ?? '');
            $menuItemId = (int) ($entry['menu_item_id'] ?? 0);

            if ($date === '' || $menuItemId <= 0) {
                continue;
            }

            $byDate[$date] = $menuItemId;
        }

        return $byDate;
    }

    /**
     * Dates where the user rejected a leftover night and wants an actual meal.
     *
     * @param  array<int, mixed>  $avoid
     * @return array<string, true>
     */
    private function avoidedLeftoverDates(array $avoid): array
    {
        $dates = [];

        foreach ($avoid as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $date = (string) ($entry['meal_date'] ?? '');

            if ($date === '' || (string) ($entry['kind'] ?? '') !== MealPlanKind::Leftovers->value) {
                continue;
            }

            // A date that also names an idea is a home-meal reroll, not this.
            if ((int) ($entry['menu_item_id'] ?? 0) > 0) {
                continue;
            }

            $dates[$date] = true;
        }

        return $dates;
    }

    /**
     * One leftover night per calendar week, and only for a slot that is free.
     * No assumption is made about food actually being left over.
     *
     * @param  array<string, true>  $targets
     * @param  array<string, MenuItem>  $pinnedHomeMeals
     * @param  array<string, true>  $pinnedLeftovers
     * @param  array<string, true>  $avoidLeftovers
     * @return array<string, true>
     */
    private function leftoverSlots(
        array $targets,
        array $pinnedHomeMeals,
        array $pinnedLeftovers,
        array $avoidLeftovers,
        bool $include,
    ): array {
        if (! $include) {
            return [];
        }

        // A pinned leftover night already claims its week.
        $weeksWithLeftovers = [];

        foreach (array_keys($pinnedLeftovers) as $date) {
            $weeksWithLeftovers[Carbon::parse($date)->format('oW')] = true;
        }

        $byWeek = [];

        foreach (array_keys($targets) as $date) {
            $week = Carbon::parse($date)->format('oW');

            if (isset($pinnedHomeMeals[$date])
                || isset($pinnedLeftovers[$date])
                || isset($avoidLeftovers[$date])
                || isset($weeksWithLeftovers[$week])) {
                continue;
            }

            $byWeek[$week][] = $date;
        }

        $leftovers = $pinnedLeftovers;

        foreach ($byWeek as $weekDates) {
            $chosen = end($weekDates);

            if ($chosen !== false) {
                $leftovers[$chosen] = true;
            }
        }

        return $leftovers;
    }

    /**
     * @param  Collection<int, MenuItem>  $eligible
     * @param  array<int, array<int, string>>  $occurrences
     * @param  array<int, string>  $lastSeen
     * @param  array<int, int>  $chosenCount
     * @param  array<int, array<int, int>>  $recentTags
     */
    private function chooseCandidate(
        Collection $eligible,
        string $date,
        int $repeatDays,
        array $occurrences,
        array $lastSeen,
        array $chosenCount,
        array $recentTags,
        int $seed,
        bool $preferFavorites,
        bool $preferQuick,
        bool $preferVariety,
        ?int $avoidMenuItemId = null,
    ): ?MenuItem {
        $scored = [];
        $weekday = Carbon::parse($date)->isWeekday();

        foreach ($eligible as $item) {
            $menuItemId = (int) $item->getKey();

            if (! $this->passesRepeatWindow($occurrences[$menuItemId] ?? [], $date, $repeatDays)) {
                continue;
            }

            $score = 0.0;

            // Recency: never seen scores highest, then one point per quiet day.
            $last = $lastSeen[$menuItemId] ?? null;
            $score += $last === null ? 60.0 : min(60, $this->dayGap($last, $date));

            if ($preferFavorites && $item->is_favorite) {
                $score += 25.0;
            }

            // Unknown prep time stays eligible but earns no quick-meal bonus.
            if ($preferQuick && $weekday && $item->estimated_minutes !== null && $item->estimated_minutes <= self::QUICK_MINUTES) {
                $score += 20.0;
            }

            if ($preferVariety && $recentTags !== []) {
                $tags = $this->tagIds($item);
                $overlap = 0;

                foreach ($recentTags as $recent) {
                    $overlap += count(array_intersect($tags, $recent));
                }

                $score -= min(30, 15 * $overlap);
            }

            // Strong preference for not repeating inside one preview, but not
            // an outright block when the Menu is genuinely thin.
            if (($chosenCount[$menuItemId] ?? 0) > 0) {
                $score -= 1000.0;
            }

            // Reroll: the previous idea for this day loses to anything else
            // that is eligible, but still fills the slot if it is the only
            // candidate. No slot is ever emptied for the sake of variety.
            if ($avoidMenuItemId !== null && $menuItemId === $avoidMenuItemId) {
                $score -= 5000.0;
            }

            $score += $this->boundedRandomness($seed, $date, $menuItemId);

            $scored[] = ['item' => $item, 'score' => $score, 'id' => $menuItemId];
        }

        if ($scored === []) {
            return null;
        }

        usort($scored, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: ($a['id'] <=> $b['id']));

        return $scored[0]['item'];
    }

    /**
     * @param  array<int, string>  $occurrenceDates
     */
    private function passesRepeatWindow(array $occurrenceDates, string $date, int $repeatDays): bool
    {
        if ($repeatDays <= 0) {
            return true;
        }

        foreach ($occurrenceDates as $occurrence) {
            if ($this->dayGap($occurrence, $date) < $repeatDays) {
                return false;
            }
        }

        return true;
    }

    /**
     * Bounded, seed-driven jitter. Deterministic for a given seed, date and
     * idea, so previews are reproducible and rerolls are explicit.
     */
    private function boundedRandomness(int $seed, string $date, int $menuItemId): int
    {
        return crc32($seed.'|'.$date.'|'.$menuItemId) % self::RANDOMNESS_BOUND;
    }

    private function defaultSeed(Household $household, array $input): int
    {
        return crc32(implode('|', [
            (string) $household->getKey(),
            (string) $input['start_date'],
            (string) $input['days'],
            (string) $input['meal_type'],
            (string) $input['repeat_days'],
        ]));
    }

    private function dayGap(string $from, string $to): int
    {
        $fromDay = Carbon::parse($from)->startOfDay()->timestamp;
        $toDay = Carbon::parse($to)->startOfDay()->timestamp;

        return (int) round(abs($toDay - $fromDay) / 86400);
    }

    /**
     * @return array<int, string>
     */
    private function tagIds(MenuItem $item): array
    {
        return $item->tags
            ->map(fn ($tag): int => (int) $tag->getKey())
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<int, int>>  $recentTags
     * @return array<int, array<int, int>>
     */
    private function pushRecentTags(array $recentTags, MenuItem $item): array
    {
        $recentTags[] = $this->tagIds($item);

        return array_slice($recentTags, -2);
    }

    /**
     * @param  Collection<int, MenuItem>  $pool
     * @param  Collection<int, MenuItem>  $eligible
     */
    private function gapReason(Collection $pool, Collection $eligible): string
    {
        if ($pool->isEmpty()) {
            return 'no_candidates';
        }

        if ($eligible->isEmpty()) {
            return 'all_excluded';
        }

        return 'repeat_window';
    }

    private function gapMessage(string $reason, string $mealType, int $eligibleCount): string
    {
        $label = ucfirst($mealType);

        return match ($reason) {
            'no_candidates' => "No main or complete {$mealType} ideas are on the Menu yet. Add some, then generate again.",
            'all_excluded' => "Every {$mealType} idea is excluded in your planning settings. Exclusions are never relaxed automatically.",
            default => "{$eligibleCount} idea".($eligibleCount === 1 ? '' : 's')." fit {$label}, but the repeat window blocks them. Lower the repeat window or plan this day manually.",
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function entryForItem(string $date, string $mealType, MenuItem $item, string $source, ?MealPlan $replacement): array
    {
        return [
            'meal_date' => $date,
            'meal_type' => $mealType,
            'kind' => MealPlanKind::Home->value,
            'menu_item_id' => (int) $item->getKey(),
            'name' => $item->name,
            'category' => $item->category->value,
            'category_label' => $item->category->label(),
            'estimated_minutes' => $item->estimated_minutes,
            'is_favorite' => $item->is_favorite,
            'source' => $source,
            'replaces_meal_plan_id' => $replacement?->getKey(),
            'replaces_version' => $replacement?->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function leftoverEntry(string $date, string $mealType, ?MealPlan $replacement): array
    {
        return [
            'meal_date' => $date,
            'meal_type' => $mealType,
            'kind' => MealPlanKind::Leftovers->value,
            'menu_item_id' => null,
            'name' => null,
            'category' => null,
            'category_label' => null,
            'estimated_minutes' => null,
            'is_favorite' => false,
            'source' => 'leftovers',
            'replaces_meal_plan_id' => $replacement?->getKey(),
            'replaces_version' => $replacement?->version,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function mainCategories(): array
    {
        return [MenuItemCategory::Main->value, MenuItemCategory::Complete->value];
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = $exception->getMessage();

        return $sqlState === '23000'
            || str_contains($message, 'UNIQUE constraint failed')
            || str_contains($message, 'Duplicate entry');
    }
}
