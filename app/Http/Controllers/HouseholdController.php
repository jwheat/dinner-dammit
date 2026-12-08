<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHouseholdRequest;
use App\Http\Requests\UpdateHouseholdRequest;
use App\Http\Requests\UpdateMealTypesRequest;
use App\Models\Household;
use App\Services\HouseholdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HouseholdController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Onboarding');
    }

    public function store(StoreHouseholdRequest $request, HouseholdService $households): RedirectResponse
    {
        $household = $households->create(
            $request->user(),
            $request->validated('name'),
            $request->validated('timezone'),
        );

        $request->session()->put('current_household_id', $household->getKey());

        return redirect()
            ->route('starters.show')
            ->with('success', 'Kitchen created. Dinner is officially a shared problem now.');
    }

    public function update(UpdateHouseholdRequest $request, int $household): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        Gate::authorize('update', $model);

        $validated = $request->validated();

        $updated = Household::query()
            ->whereKey($model->getKey())
            ->where('version', $validated['version'])
            ->update([
                'name' => $validated['name'],
                'timezone' => $validated['timezone'],
                'version' => $validated['version'] + 1,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return back()
                ->withErrors([
                    'version' => 'These settings changed in another tab. Reload and try again.',
                ])
                ->with('error', 'Those settings changed elsewhere. Nothing was overwritten.');
        }

        return back()->with('success', 'Kitchen settings saved.');
    }

    public function updateMealTypes(UpdateMealTypesRequest $request, int $household): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        Gate::authorize('update', $model);

        $mealTypes = array_values(array_unique($request->validated('meal_types')));
        $version = (int) $request->validated('version');

        $updated = DB::transaction(function () use ($model, $mealTypes, $version): bool {
            $current = Household::query()->lockForUpdate()->findOrFail($model->getKey());

            if ($current->version !== $version) {
                return false;
            }

            DB::table('household_meal_types')
                ->where('household_id', $current->getKey())
                ->whereNotIn('meal_type', $mealTypes)
                ->delete();

            foreach ($mealTypes as $mealType) {
                DB::table('household_meal_types')->insertOrIgnore([
                    'household_id' => $current->getKey(),
                    'meal_type' => $mealType,
                ]);
            }

            $current->version = $current->version + 1;
            $current->save();

            return true;
        });

        if (! $updated) {
            return back()
                ->withErrors([
                    'version' => 'These settings changed in another tab. Reload and try again.',
                ])
                ->with('error', 'Those settings changed elsewhere. Nothing was overwritten.');
        }

        return back()->with('success', 'Meal types updated. Existing plans were left alone.');
    }

    public function destroy(Request $request, int $household, HouseholdService $households): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        Gate::authorize('delete', $model);

        $households->delete($model);

        $this->forgetIfCurrent($request, $model);

        return $this->redirectAfterRemoval($request, 'Kitchen deleted. The fridge is emptier than usual.');
    }

    public function leave(Request $request, int $household): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        if ($model->isOwnedBy($request->user())) {
            return back()->withErrors([
                'household' => 'Owners cannot leave their own Kitchen. Delete it instead or transfer ownership once that exists.',
            ]);
        }

        $model->members()->detach($request->user()->getKey());

        $this->forgetIfCurrent($request, $model);

        return $this->redirectAfterRemoval($request, 'You left the Kitchen.');
    }

    public function removeMember(Request $request, int $household, int $member): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        Gate::authorize('removeMember', $model);

        $memberUser = $model->members()->whereKey($member)->firstOrFail();

        if ($model->isOwnedBy($memberUser)) {
            abort(403, 'The owner cannot be removed from their own Kitchen.');
        }

        $model->members()->detach($memberUser->getKey());

        return back()->with('success', "{$memberUser->name} was removed from the Kitchen.");
    }

    public function switch(Request $request, int $household): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        $request->session()->put('current_household_id', $model->getKey());

        return redirect()->route('today')->with('success', "Now cooking in {$model->name}.");
    }

    private function forgetIfCurrent(Request $request, Household $household): void
    {
        if ((int) $request->session()->get('current_household_id') === $household->getKey()) {
            $request->session()->forget('current_household_id');
        }
    }

    private function redirectAfterRemoval(Request $request, string $message): RedirectResponse
    {
        return $request->user()->households()->exists()
            ? redirect()->route('today')->with('success', $message)
            : redirect()->route('households.create')->with('success', $message);
    }
}
