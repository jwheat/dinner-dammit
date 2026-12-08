<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KitchenController extends Controller
{
    public function show(Request $request): Response
    {
        /** @var Household $household */
        $household = $request->attributes->get('household');
        $user = $request->user();
        $isOwner = $household->isOwnedBy($user);

        $members = $household->members()
            ->orderBy('name')
            ->get()
            ->map(fn (User $member): array => [
                'id' => $member->getKey(),
                'name' => $member->name,
                'email' => $member->email,
                'role' => (string) $member->pivot->role,
                'is_self' => $member->getKey() === $user->getKey(),
                'is_verified' => $member->hasVerifiedEmail(),
            ])
            ->values();

        return Inertia::render('Kitchen', [
            'household' => [
                'id' => $household->getKey(),
                'name' => $household->name,
                'timezone' => $household->timezone,
                'version' => $household->version,
                'enabled_meal_types' => $household->enabledMealTypeValues(),
            ],
            'mealTypeOptions' => MealType::options(),
            'members' => $members,
            'invitations' => $isOwner
                ? $household->pendingInvitations()
                    ->latest()
                    ->get()
                    ->map(fn (HouseholdInvitation $invitation): array => [
                        'id' => $invitation->getKey(),
                        'email' => $invitation->email_normalized,
                        'expires_at' => $invitation->expires_at->toIso8601String(),
                    ])
                    ->values()
                : [],
            'can_manage' => $isOwner,
            'current_user_id' => $user->getKey(),
            'invitation_url' => $request->session()->get('invitation_url'),
        ]);
    }
}
