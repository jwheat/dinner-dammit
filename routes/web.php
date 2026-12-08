<?php

use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PageController;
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
        Route::get('/planner', [PageController::class, 'planner'])->name('planner');
        Route::get('/menu', [PageController::class, 'menu'])->name('menu');
        Route::get('/history', [PageController::class, 'history'])->name('history');

        Route::get('/kitchen', [KitchenController::class, 'show'])->name('kitchen');

        Route::patch('/households/{household}', [HouseholdController::class, 'update'])
            ->name('households.update');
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
