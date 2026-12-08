<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Enums\MenuItemCategory;
use App\Http\Requests\ImportStarterMenuRequest;
use App\Models\Household;
use App\Models\MenuItem;
use App\Services\MenuItemService;
use App\Support\StarterMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StarterMenuController extends Controller
{
    public function show(Request $request, StarterMenu $starters): Response
    {
        $household = $this->household($request);

        Gate::authorize('viewAny', [MenuItem::class, $household]);

        return Inertia::render('Menu/Starters', [
            'groups' => $starters->groupsFor(
                $household->menuItems()->pluck('name')->all(),
            ),
            'existingCount' => $household->menuItems()->count(),
            'categoryOptions' => MenuItemCategory::options(),
            'mealTypeOptions' => MealType::options(),
        ]);
    }

    public function import(ImportStarterMenuRequest $request, MenuItemService $menu): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('create', [MenuItem::class, $household]);

        $starterIds = $request->starterIds();

        if ($starterIds === []) {
            return redirect()
                ->route('menu')
                ->with('info', 'Nothing selected. Your Menu remains exactly as it was.');
        }

        $result = $menu->importStarters($household, $request->user(), $starterIds);

        if ($result['imported'] === 0) {
            return redirect()
                ->route('menu')
                ->with('info', 'Those ideas are already on your Menu. Nothing was duplicated.');
        }

        $message = $result['imported'] === 1
            ? 'Added 1 starter idea to your Menu.'
            : "Added {$result['imported']} starter ideas to your Menu.";

        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} skipped because they were already there.";
        }

        return redirect()->route('menu')->with('success', $message);
    }

    private function household(Request $request): Household
    {
        $household = $request->attributes->get('household');

        abort_unless($household instanceof Household, 500);

        return $household;
    }
}
