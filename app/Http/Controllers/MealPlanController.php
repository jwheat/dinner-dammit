<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Exceptions\InvalidMealPlanTransitionException;
use App\Exceptions\MealPlanConflictException;
use App\Http\Requests\CreateMealPlanRequest;
use App\Http\Requests\UpdateMealPlanRequest;
use App\Http\Requests\UpdateMealPlanStatusRequest;
use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Models\MenuItem;
use App\Models\Tag;
use App\Services\MealPlanService;
use App\Services\PlanningSettingsService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MealPlanController extends Controller
{
    public function __construct(private readonly MealPlanService $plans) {}

    public function index(Request $request, PlanningSettingsService $settings): Response
    {
        $household = $this->household($request);
        $preference = $settings->preferences($household);

        $start = (string) $request->query('start', now()->toDateString());
        $days = min(max((int) $request->query('days', 7), 1), 30);
        $mealType = MealType::tryFrom((string) $request->query('meal_type', ''))?->value;

        $end = Carbon::parse($start)->addDays($days - 1)->toDateString();

        $plans = $household->mealPlans()
            ->with('items')
            ->whereBetween('meal_date', [$start, $end])
            ->orderBy('meal_date')
            ->orderBy('meal_type')
            ->get();

        $slots = [];

        foreach ($plans as $plan) {
            $dateKey = $plan->meal_date->toDateString();

            if ($mealType !== null && $plan->meal_type !== $mealType) {
                continue;
            }

            $slots[$dateKey][$plan->meal_type] = $plan;
        }

        $calendarDays = [];

        for ($i = 0; $i < $days; $i++) {
            $date = Carbon::parse($start)->addDays($i);
            $dateKey = $date->toDateString();
            $dayPlans = [];

            foreach ($household->enabledMealTypeValues() as $type) {
                if ($mealType !== null && $type !== $mealType) {
                    continue;
                }

                if (isset($slots[$dateKey][$type])) {
                    $dayPlans[] = $this->present($slots[$dateKey][$type]);
                }
            }

            $calendarDays[] = [
                'date' => $dateKey,
                'label' => $date->format('D'),
                'plans' => $dayPlans,
            ];
        }

        return Inertia::render('Planner', [
            'start' => $start,
            'days' => $days,
            'mealTypeOptions' => MealType::options(),
            'enabledMealTypes' => $household->enabledMealTypeValues(),
            'calendarDays' => $calendarDays,
            'menuItems' => $this->menuItemOptions($household),
            'planning' => [
                'default_duration' => $preference->default_duration,
                'repeat_days' => $preference->repeat_days,
                'prefer_quick_weekdays' => $preference->prefer_quick_weekdays,
                'prefer_variety' => $preference->prefer_variety,
                'prefer_favorites' => $preference->prefer_favorites,
                'include_leftovers' => $preference->include_leftovers,
                'excluded_count' => count($settings->excludedMenuItemIds($household)),
            ],
            'planningOptions' => [
                'durations' => PlanningSettingsService::durationOptions(),
                'repeatWindows' => PlanningSettingsService::repeatWindowOptions(),
            ],
        ]);
    }

    public function store(CreateMealPlanRequest $request): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('create', [MealPlan::class, $household]);

        if ($this->plans->isOccupied($household, (string) $request->validated('meal_date'), (string) $request->validated('meal_type'), null)) {
            return back()->withErrors([
                'meal_plan' => 'That slot is already taken. Swap or cancel instead.',
            ])->with('error', 'That slot is already taken. Swap or cancel instead.');
        }

        $plan = $this->plans->create(
            $household,
            $request->user(),
            $request->validated(),
            $this->normalizeDishes((array) $request->validated('dishes')),
        );

        return back()->with('success', 'Dinner, scheduled.');
    }

    public function update(UpdateMealPlanRequest $request, MealPlan $mealPlan): RedirectResponse
    {
        $household = $this->household($request);
        $model = $household->mealPlans()->findOrFail($mealPlan->getKey());

        Gate::authorize('update', $model);

        try {
            $updated = $this->plans->update(
                $household,
                $model,
                $request->validated(),
                (int) $request->validated('version'),
            );
        } catch (MealPlanConflictException $exception) {
            return back()->withErrors([
                'meal_plan' => $exception->getMessage(),
            ])->with('error', $exception->getMessage());
        }

        if ($updated === null) {
            return $this->staleResponse();
        }

        return back()->with('success', 'Saved. The Menu stays exactly as it was.');
    }

    public function status(UpdateMealPlanStatusRequest $request, MealPlan $mealPlan): RedirectResponse
    {
        $household = $this->household($request);
        $model = $household->mealPlans()->findOrFail($mealPlan->getKey());

        Gate::authorize('update', $model);

        try {
            $updated = $this->plans->setStatus(
                $household,
                $model,
                (string) $request->validated('status'),
                (int) $request->validated('version'),
                $request->validated('eaten_at') ? Carbon::parse($request->validated('eaten_at')) : null,
            );
        } catch (InvalidMealPlanTransitionException $exception) {
            return back()->withErrors([
                'meal_plan' => $exception->getMessage(),
            ])->with('error', $exception->getMessage());
        }

        if ($updated === null) {
            return $this->staleResponse();
        }

        return back()->with('success', 'Status updated.');
    }

    public function destroy(Request $request, MealPlan $mealPlan): RedirectResponse
    {
        $household = $this->household($request);
        $model = $household->mealPlans()->findOrFail($mealPlan->getKey());

        Gate::authorize('update', $model);

        $version = (int) $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];

        $this->plans->remove($household, $model, $version);

        return back()->with('success', 'That plan is gone. Bold move.');
    }

    public function present(MealPlan $plan): array
    {
        return [
            'id' => $plan->getKey(),
            'meal_date' => $plan->meal_date->toDateString(),
            'meal_type' => $plan->meal_type,
            'kind' => $plan->kind,
            'status' => $plan->status,
            'notes' => $plan->notes,
            'is_locked' => $plan->is_locked,
            'version' => $plan->version,
            'eaten_at' => $plan->eaten_at?->toDateTimeString(),
            'dishes' => $plan->items()
                ->orderBy('position')
                ->get()
                ->map(fn (MealPlanItem $item): array => [
                    'id' => $item->getKey(),
                    'menu_item_id' => $item->menu_item_id,
                    'role' => $item->role,
                    'position' => $item->position,
                    'name' => $item->name_snapshot,
                    'description' => $item->description_snapshot,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function menuItemOptions(Household $household): array
    {
        return $household->menuItems()
            ->active()
            ->with(['tags', 'mealTypeAssignments'])
            ->orderBy('name')
            ->get()
            ->map(fn (MenuItem $item): array => [
                'id' => $item->getKey(),
                'name' => $item->name,
                'description' => $item->description,
                'category' => $item->category->value,
                'category_label' => $item->category->label(),
                'estimated_minutes' => $item->estimated_minutes,
                'is_favorite' => $item->is_favorite,
                'is_archived' => $item->isArchived(),
                'version' => $item->version,
                'meal_types' => $item->mealTypeValues(),
                'tags' => $item->tags->map(fn (Tag $tag): array => [
                    'id' => $tag->getKey(),
                    'name' => $tag->name,
                ])->all(),
            ])
            ->values()
            ->all();
    }

    private function household(Request $request): Household
    {
        $household = $request->attributes->get('household');

        abort_unless($household instanceof Household, 500);

        return $household;
    }

    private function staleResponse(): RedirectResponse
    {
        return redirect()
            ->route('planner')
            ->withErrors(['version' => 'This plan changed in another tab. Reload and try again.'])
            ->with('error', 'That plan changed elsewhere. Nothing was overwritten.');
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

            $normalized[] = [
                'menu_item_id' => $dish['menu_item_id'] ?? null,
                'role' => (string) ($dish['role'] ?? 'main'),
                'name' => (string) ($dish['name'] ?? ''),
                'description' => $dish['description'] ?? null,
            ];
        }

        return $normalized;
    }
}
