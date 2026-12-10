<?php

use App\Http\Controllers\ErrorPreviewController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PlanningSettingsController;
use App\Http\Controllers\StarterMenuController;
use App\Http\Middleware\EnsureHouseholdMember;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/today');

/*
|--------------------------------------------------------------------------
| Invitations
|--------------------------------------------------------------------------
|
| The invitation page is publicly reachable so guests can see who invited
| them. Acceptance itself still requires an authenticated, verified user.
|
*/

Route::get('/invitations/{token}', [InvitationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('invitations.show');

Route::middleware('auth')->group(function () {
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])
        ->middleware('throttle:10,1')
        ->name('invitations.accept');

    Route::get('/onboarding', [HouseholdController::class, 'create'])->name('households.create');
    Route::post('/households', [HouseholdController::class, 'store'])->name('households.store');
    Route::post('/households/{household}/switch', [HouseholdController::class, 'switch'])
        ->name('households.switch');

    Route::middleware(EnsureHouseholdMember::class)->group(function () {
        Route::get('/today', [PageController::class, 'today'])->name('today');
        Route::get('/planner', [MealPlanController::class, 'index'])->name('planner');
        Route::get('/history', [HistoryController::class, 'index'])->name('history');

        Route::get('/menu', [MenuController::class, 'index'])->name('menu');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::get('/menu/starters', [StarterMenuController::class, 'show'])->name('starters.show');
        Route::post('/menu/starters', [StarterMenuController::class, 'import'])->name('starters.import');
        Route::patch('/menu/{menuItem}', [MenuController::class, 'update'])->name('menu.update');
        Route::patch('/menu/{menuItem}/favorite', [MenuController::class, 'favorite'])->name('menu.favorite');
        Route::patch('/menu/{menuItem}/archive', [MenuController::class, 'archive'])->name('menu.archive');

        Route::get('/calendar/plans', [MealPlanController::class, 'index'])->name('calendar');
        Route::post('/calendar/plans', [MealPlanController::class, 'store'])->name('calendar.store');
        Route::patch('/calendar/plans/{mealPlan}', [MealPlanController::class, 'update'])->name('calendar.update');
        Route::patch('/calendar/plans/{mealPlan}/status', [MealPlanController::class, 'status'])->name('calendar.status');
        Route::delete('/calendar/plans/{mealPlan}', [MealPlanController::class, 'destroy'])->name('calendar.destroy');

        Route::post('/planner/preview', [PlannerController::class, 'preview'])->name('planner.preview');
        Route::post('/planner/commit', [PlannerController::class, 'commit'])->name('planner.commit');

        Route::post('/history/have-it-again', [HistoryController::class, 'haveItAgain'])->name('history.have-it-again');

        Route::get('/kitchen', [KitchenController::class, 'show'])->name('kitchen');

        Route::patch('/kitchen/planning', [PlanningSettingsController::class, 'updatePreferences'])
            ->name('kitchen.planning.update');
        Route::patch('/kitchen/planning/exclusions', [PlanningSettingsController::class, 'updateExclusions'])
            ->name('kitchen.planning.exclusions.update');

        Route::patch('/households/{household}', [HouseholdController::class, 'update'])
            ->name('households.update');
        Route::patch('/households/{household}/meal-types', [HouseholdController::class, 'updateMealTypes'])
            ->name('households.meal-types.update');
        Route::delete('/households/{household}', [HouseholdController::class, 'destroy'])
            ->name('households.destroy');
        Route::post('/households/{household}/leave', [HouseholdController::class, 'leave'])
            ->name('households.leave');
        Route::delete('/households/{household}/members/{member}', [HouseholdController::class, 'removeMember'])
            ->name('households.members.destroy');

        Route::post('/households/{household}/invitations', [InvitationController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('invitations.store');
        Route::delete('/households/{household}/invitations/{invitation}', [InvitationController::class, 'revoke'])
            ->name('invitations.revoke');
    });
});

/*
|--------------------------------------------------------------------------
| Error page preview (local only)
|--------------------------------------------------------------------------
|
| A design tool, not application code: it renders the branded error views at
| their real status codes so they can be reviewed without breaking anything
| first. Registered only when APP_ENV=local, so these routes do not exist in
| production or in the test suite.
|
*/

if (app()->isLocal()) {
    Route::get('/dev/errors', [ErrorPreviewController::class, 'index'])
        ->name('dev.errors.index');

    Route::get('/dev/errors/{status}', [ErrorPreviewController::class, 'show'])
        ->whereNumber('status')
        ->name('dev.errors.show');
}
