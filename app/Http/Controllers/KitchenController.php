<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\MenuItem;
use App\Models\Tag;
use App\Models\User;
use App\Services\PlanningSettingsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KitchenController extends Controller
{
    public function show(Request $request, PlanningSettingsService $settings): Response
    {
        /** @var Household $household */
        $household = $request->attributes->get('household');
        $user = $request->user();
        $isOwner = $household->isOwnedBy($user);
        $preference = $settings->preferences($household);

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
            'planning' => [
                'version' => $preference->version,
                'default_duration' => $preference->default_duration,
                'repeat_days' => $preference->repeat_days,
                'prefer_quick_weekdays' => $preference->prefer_quick_weekdays,
                'prefer_variety' => $preference->prefer_variety,
                'prefer_favorites' => $preference->prefer_favorites,
                'include_leftovers' => $preference->include_leftovers,
                'excluded_menu_item_ids' => $settings->excludedMenuItemIds($household),
                'excluded_tag_ids' => $settings->excludedTagIds($household),
            ],
            'planningOptions' => [
                'durations' => PlanningSettingsService::durationOptions(),
                'repeatWindows' => PlanningSettingsService::repeatWindowOptions(),
            ],
            'menuItemOptions' => $household->menuItems()
                ->active()
                ->orderBy('name')
                ->get()
                ->map(fn (MenuItem $item): array => [
                    'id' => $item->getKey(),
                    'name' => $item->name,
                    'category_label' => $item->category->label(),
                ])
                ->values()
                ->all(),
            'tagOptions' => $household->tags()
                ->orderBy('name')
                ->get()
                ->map(fn (Tag $tag): array => [
                    'id' => $tag->getKey(),
                    'name' => $tag->name,
                ])
                ->values()
                ->all(),
        ]);
    }
}
