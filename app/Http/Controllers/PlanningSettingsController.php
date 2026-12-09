<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePlanningExclusionsRequest;
use App\Http\Requests\UpdatePlanningPreferencesRequest;
use App\Models\Household;
use App\Services\PlanningSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlanningSettingsController extends Controller
{
    public function __construct(private readonly PlanningSettingsService $settings) {}

    public function updatePreferences(UpdatePlanningPreferencesRequest $request): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('updatePlanning', $household);

        $updated = $this->settings->updatePreferences(
            $household,
            $request->validated(),
            (int) $request->validated('version'),
        );

        if ($updated === null) {
            return $this->staleResponse();
        }

        return back()->with('success', 'Planning preferences saved. Generation will use them next time.');
    }

    public function updateExclusions(UpdatePlanningExclusionsRequest $request): RedirectResponse
    {
        $household = $this->household($request);

        Gate::authorize('updatePlanning', $household);

        $updated = $this->settings->updateExclusions(
            $household,
            array_map('intval', (array) $request->validated('menu_item_ids', [])),
            array_map('intval', (array) $request->validated('tag_ids', [])),
            (int) $request->validated('version'),
        );

        if (! $updated) {
            return $this->staleResponse();
        }

        return back()->with('success', 'Exclusions saved. They are never relaxed automatically.');
    }

    private function staleResponse(): RedirectResponse
    {
        return back()
            ->withErrors([
                'version' => 'These planning settings changed in another tab. Reload and try again.',
            ])
            ->with('error', 'Those settings changed elsewhere. Nothing was overwritten.');
    }

    private function household(Request $request): Household
    {
        $household = $request->attributes->get('household');

        abort_unless($household instanceof Household, 500);

        return $household;
    }
}
