<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Exceptions\InvalidMealPlanTransitionException;
use App\Exceptions\MealPlanConflictException;
use App\Http\Requests\HaveItAgainRequest;
use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Services\MealPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    public function __construct(private readonly MealPlanService $plans) {}

    public function index(Request $request): Response
    {
        $household = $this->household($request);
        $search = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 24), 1), 24);

        $meals = $this->plans->history($household, $search, $perPage);

        $lastEaten = $household->mealPlans()
            ->with('items')
            ->eaten()
            ->orderByDesc('meal_date')
            ->orderByDesc('id')
            ->first();

        $eatenCount = $household->mealPlans()->eaten()->count();

        return Inertia::render('History', [
            'meals' => $this->presentedMeals($meals),
            'filters' => [
                'q' => $search,
                'has_active' => $search !== '',
            ],
            'mealTypeOptions' => MealType::options(),
            'lastEaten' => $lastEaten === null ? null : $this->present($lastEaten),
            'counts' => [
                'eaten' => $eatenCount,
            ],
        ]);
    }

    public function haveItAgain(HaveItAgainRequest $request): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('create', [MealPlan::class, $household]);

        try {
            $plan = $this->plans->haveItAgain($household, $request->user(), $request->validated());
        } catch (MealPlanConflictException $exception) {
            return back()->withErrors([
                'meal_plan' => $exception->getMessage(),
            ])->with('error', $exception->getMessage());
        } catch (InvalidMealPlanTransitionException $exception) {
            return back()->withErrors([
                'meal_plan' => $exception->getMessage(),
            ])->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('history')
            ->with('success', 'That idea is planned again. The original meal stays in the books.');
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
     * @return LengthAwarePaginator<array<string, mixed>>
     */
    private function presentedMeals(LengthAwarePaginator $meals): LengthAwarePaginator
    {
        $collection = $meals->getCollection()
            ->map(fn (MealPlan $meal): array => $this->present($meal))
            ->values();

        return (new LengthAwarePaginator(
            $collection->all(),
            $meals->perPage(),
            $meals->currentPage(),
            $meals->total(),
        ))->withQueryString();
    }

    private function household(Request $request): Household
    {
        $household = $request->attributes->get('household');

        abort_unless($household instanceof Household, 500);

        return $household;
    }
}
