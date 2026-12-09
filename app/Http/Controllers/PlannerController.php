<?php

namespace App\Http\Controllers;

use App\Exceptions\PlannerConflictException;
use App\Http\Requests\CommitPlanRequest;
use App\Http\Requests\PreviewPlanRequest;
use App\Models\Household;
use App\Models\MealPlan;
use App\Services\MealPlannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlannerController extends Controller
{
    public function __construct(private readonly MealPlannerService $planner) {}

    /**
     * Read-only preview. Returns JSON so the proposal stays ephemeral: nothing
     * is persisted, flashed or locked until the user confirms it.
     */
    public function preview(PreviewPlanRequest $request): JsonResponse
    {
        $household = $this->household($request);

        Gate::authorize('create', [MealPlan::class, $household]);

        return response()->json(
            $this->planner->preview($household, $this->input($request)),
        );
    }

    /**
     * Commit an accepted preview. Revalidation happens server-side; drift is a
     * friendly conflict rather than an overwrite.
     */
    public function commit(CommitPlanRequest $request): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('create', [MealPlan::class, $household]);

        try {
            $saved = $this->planner->commit($household, $request->user(), $this->input($request));
        } catch (PlannerConflictException $exception) {
            return back()
                ->withErrors(['planner' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            $saved === 1
                ? 'One dinner figured out. That is one fewer argument.'
                : "{$saved} meals figured out. The week stands a chance.",
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function input(Request $request): array
    {
        return [
            'start_date' => (string) $request->validated('start_date'),
            'days' => (int) $request->validated('days'),
            'meal_type' => (string) $request->validated('meal_type'),
            'repeat_days' => (int) $request->validated('repeat_days'),
            'prefer_quick_weekdays' => $request->boolean('prefer_quick_weekdays'),
            'prefer_variety' => $request->boolean('prefer_variety'),
            'prefer_favorites' => $request->boolean('prefer_favorites'),
            'include_leftovers' => $request->boolean('include_leftovers'),
            'replace_unlocked' => $request->boolean('replace_unlocked'),
            'seed' => $request->validated('seed'),
            'pinned' => $request->validated('pinned') ?? [],
            'avoid' => $request->validated('avoid') ?? [],
            'entries' => $request->validated('entries') ?? [],
        ];
    }

    private function household(Request $request): Household
    {
        $household = $request->attributes->get('household');

        abort_unless($household instanceof Household, 500);

        return $household;
    }
}
