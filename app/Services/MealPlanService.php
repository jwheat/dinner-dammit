<?php

namespace App\Services;

use App\Enums\MealPlanStatus;
use App\Exceptions\InvalidMealPlanTransitionException;
use App\Exceptions\MealPlanConflictException;
use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MenuItem;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MealPlanService
{
    /**
     * Create a new meal plan slot (planned) with its dishes.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $dishes
     */
    public function create(Household $household, User $user, array $data, array $dishes = []): MealPlan
    {
        return DB::transaction(function () use ($household, $user, $data, $dishes): MealPlan {
            if ($this->isOccupied($household, (string) $data['meal_date'], (string) $data['meal_type'], null)) {
                throw new MealPlanConflictException('That slot is already taken. Swap or cancel instead.');
            }

            $plan = $household->mealPlans()->create([
                'meal_date' => $data['meal_date'],
                'meal_type' => $data['meal_type'],
                'kind' => $data['kind'],
                'status' => MealPlanStatus::Planned->value,
                'notes' => $this->cleanNotes($data['notes'] ?? null),
                'is_locked' => false,
                'version' => 1,
                'created_by' => $user->getKey(),
            ]);

            $this->syncDishes($plan, $dishes);

            return $plan->refresh()->load('items');
        });
    }

    /**
     * Update a plan (move/swap/assign dishes) transactionally.
     *
     * Returns null when the submitted version is stale; callers surface a
     * reload prompt instead of overwriting newer changes.
     */
    public function update(Household $household, MealPlan $plan, array $data, int $version): ?MealPlan
    {
        if ($plan->version !== $version) {
            return null;
        }

        if ($plan->isCompleted()) {
            return null;
        }

        if (isset($data['meal_date'], $data['meal_type'])
            && $this->isOccupied($household, (string) $data['meal_date'], (string) $data['meal_type'], (int) $plan->getKey())) {
            throw new MealPlanConflictException('That slot is already taken. Swap or cancel instead.');
        }

        return DB::transaction(function () use ($plan, $data): MealPlan {
            $plan->forceFill([
                'meal_date' => $data['meal_date'],
                'meal_type' => $data['meal_type'],
                'kind' => $data['kind'],
                'notes' => $this->cleanNotes($data['notes'] ?? null),
                'is_locked' => (bool) ($data['is_locked'] ?? false),
                'version' => $plan->version + 1,
            ])->save();

            $this->syncDishes($plan, (array) ($data['dishes'] ?? []));

            return $plan->refresh()->load('items');
        });
    }

    /**
     * Apply a status transition (planned <-> eaten <-> skipped).
     */
    public function setStatus(Household $household, MealPlan $plan, string $status, int $version, ?CarbonInterface $eatenAt = null): MealPlan
    {
        if ($status === MealPlanStatus::Eaten->value) {
            if ($plan->status !== MealPlanStatus::Planned->value) {
                throw new InvalidMealPlanTransitionException('Only planned meals can be marked as eaten.');
            }

            if ($plan->isNoMeal()) {
                throw new InvalidMealPlanTransitionException('No-meal slots cannot be marked as eaten.');
            }

            if ($plan->meal_date->toDateString() > $this->todayFor($household)) {
                throw new InvalidMealPlanTransitionException('Future meals cannot be marked as eaten.');
            }
        }

        if ($status === MealPlanStatus::Skipped->value) {
            if ($plan->status !== MealPlanStatus::Planned->value) {
                throw new InvalidMealPlanTransitionException('Only planned meals can be skipped.');
            }
        }

        if ($status === MealPlanStatus::Planned->value && $plan->status !== MealPlanStatus::Eaten->value) {
            throw new InvalidMealPlanTransitionException('Only an eaten meal can be restored to planned.');
        }

        if ($plan->version !== $version) {
            return null;
        }

        if ($status === MealPlanStatus::Eaten->value) {
            $plan->forceFill([
                'status' => MealPlanStatus::Eaten->value,
                'eaten_at' => $eatenAt ?? now(),
                'version' => $plan->version + 1,
            ])->save();

            return $plan->refresh();
        }

        if ($status === MealPlanStatus::Skipped->value) {
            $plan->forceFill([
                'status' => MealPlanStatus::Skipped->value,
                'version' => $plan->version + 1,
            ])->save();

            return $plan->refresh();
        }

        // Restore an eaten meal to planned.
        $plan->forceFill([
            'status' => MealPlanStatus::Planned->value,
            'eaten_at' => null,
            'version' => $plan->version + 1,
        ])->save();

        return $plan->refresh();
    }

    /**
     * Cancel a planned meal: removes the planned entry. Skipping retains the
     * entry via the status transition instead.
     */
    public function remove(Household $household, MealPlan $plan, int $version): void
    {
        if ($plan->version !== $version) {
            return;
        }

        if ($plan->isCompleted() || $plan->isNoMeal()) {
            return;
        }

        $plan->delete();
    }

    /**
     * "Have it again": create a new planned occurrence from an eaten meal's
     * snapshot, optionally replacing an occupied destination slot.
     */
    public function haveItAgain(Household $household, User $user, array $data): MealPlan
    {
        $source = $household->mealPlans()->findOrFail((int) $data['source_meal_plan_id']);

        if (! $source->isEaten()) {
            throw new InvalidMealPlanTransitionException('Only eaten meals can be had again.');
        }

        $dishes = isset($data['dishes']) && is_array($data['dishes'])
            ? $this->normalizeDishes($data['dishes'])
            : $this->dishesFromSource($source);

        $destination = $household->mealPlans()
            ->whereDate('meal_date', $data['meal_date'])
            ->where('meal_type', $data['meal_type'])
            ->where('id', '!=', $source->getKey())
            ->first();

        if ($destination !== null) {
            if ($destination->isCompleted()) {
                throw new InvalidMealPlanTransitionException('Completed meals cannot be replaced.');
            }

            if (! (bool) ($data['replace'] ?? false)) {
                throw new MealPlanConflictException('That slot is already taken. Swap or cancel instead.');
            }

            $destination->delete();
        }

        return $this->create($household, $user, [
            'meal_date' => $data['meal_date'],
            'meal_type' => $data['meal_type'],
            'kind' => 'home',
            'notes' => null,
        ], $dishes);
    }

    /**
     * Derived History view: the household's eaten meals, newest first, with
     * their dish snapshots.
     */
    public function history(Household $household, string $search = '', int $perPage = 24): LengthAwarePaginator
    {
        $query = $household->mealPlans()->with('items');

        if ($search !== '') {
            $query->whereHas(
                'items',
                fn (Builder $query): Builder => $query->where('name_snapshot', 'like', '%'.$this->escapeLike($search).'%'),
            );
        }

        return $query
            ->forHousehold($household)
            ->eaten()
            ->orderByDesc('meal_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function todayFor(Household $household): string
    {
        return Carbon::parse(now($household->timezone))->toDateString();
    }

    private function cleanNotes(mixed $notes): ?string
    {
        if (! is_string($notes)) {
            return null;
        }

        $notes = trim($notes);

        return $notes === '' ? null : $notes;
    }

    public function isOccupied(Household $household, string $mealDate, string $mealType, ?int $exceptPlanId = null): bool
    {
        $query = $household->mealPlans()
            ->whereDate('meal_date', $mealDate)
            ->where('meal_type', $mealType);

        if ($exceptPlanId !== null) {
            $query->where('id', '!=', $exceptPlanId);
        }

        return $query->exists();
    }

    /**
     * @param  array<int, mixed>  $dishes
     * @return array<int, array<string, mixed>>
     */
    private function normalizeDishes(array $dishes): array
    {
        $normalized = [];

        foreach ($dishes as $dish) {
            if (! is_array($dish)) {
                continue;
            }

            $menuItemId = isset($dish['menu_item_id']) && $dish['menu_item_id'] !== null ? (int) $dish['menu_item_id'] : null;
            $name = trim((string) ($dish['name'] ?? ''));

            if ($menuItemId === null && $name === '') {
                continue;
            }

            $normalized[] = [
                'menu_item_id' => $menuItemId,
                'role' => (string) ($dish['role'] ?? 'main'),
                'name' => $name !== '' ? $name : (string) ($menuItemId !== null ? (string) MenuItem::query()->find($menuItemId)?->name : ''),
                'description' => isset($dish['description']) && is_string($dish['description']) ? $dish['description'] : null,
            ];
        }

        return $this->orderDishes($normalized);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dishesFromSource(MealPlan $source): array
    {
        $dishes = [];

        foreach ($source->items()->orderBy('position')->get() as $item) {
            $dishes[] = [
                'menu_item_id' => $item->menu_item_id,
                'role' => $item->role,
                'name' => $item->name_snapshot,
                'description' => $item->description_snapshot,
            ];
        }

        return $this->orderDishes($dishes);
    }

    /**
     * @param  array<int, array<string, mixed>>  $dishes
     * @return array<int, array<string, mixed>>
     */
    private function orderDishes(array $dishes): array
    {
        $rank = [
            'main' => 0,
            'complete' => 0,
            'side' => 1,
            'dessert' => 2,
            'appetizer' => 3,
            'salad' => 4,
            'soup' => 5,
            'other' => 6,
        ];

        return collect($dishes)
            ->map(fn (array $dish, int $index): array => [
                'menu_item_id' => $dish['menu_item_id'],
                'role' => $dish['role'],
                'name' => $dish['name'],
                'description' => $dish['description'],
                '_index' => $index,
            ])
            ->sortBy(fn (array $dish): int => $rank[$dish['role']] ?? 99)
            ->values()
            ->map(fn (array $dish): array => [
                'menu_item_id' => $dish['menu_item_id'],
                'role' => $dish['role'],
                'name' => $dish['name'],
                'description' => $dish['description'],
            ])
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $dishes
     */
    private function syncDishes(MealPlan $plan, array $dishes): void
    {
        $plan->items()->delete();

        $ordered = $this->orderDishes($this->normalizeDishes($dishes));

        foreach ($ordered as $position => $dish) {
            $plan->items()->create([
                'household_id' => $plan->household_id,
                'meal_plan_id' => $plan->getKey(),
                'menu_item_id' => $dish['menu_item_id'],
                'role' => $dish['role'],
                'position' => $position,
                'name_snapshot' => $dish['name'],
                'description_snapshot' => $dish['description'],
            ]);
        }
    }
}
