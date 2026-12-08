<?php

namespace App\Http\Middleware;

use App\Models\Household;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the household the signed-in user is currently working in.
 *
 * The current household is stored in the session and always verified against
 * the user's memberships. Users without a household are sent to onboarding.
 */
class EnsureHouseholdMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $households = $user->households()->orderBy('households.name')->get();

        if ($households->isEmpty()) {
            return redirect()->route('households.create');
        }

        $currentId = (int) $request->session()->get('current_household_id', 0);
        $household = $households->firstWhere('id', $currentId) ?? $households->first();

        $request->session()->put('current_household_id', $household->getKey());
        $request->attributes->set('household', $household);

        return $next($request);
    }
}
