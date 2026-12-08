<?php

namespace App\Http\Middleware;

use App\Enums\MealType;
use App\Models\Household;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'email_verified_at']),
            ],
            'currentHousehold' => function () use ($request) {
                $household = $request->attributes->get('household');

                return $household instanceof Household
                    ? $household->only(['id', 'name', 'timezone'])
                    : null;
            },
            'households' => function () use ($request) {
                $user = $request->user();

                if ($user === null) {
                    return [];
                }

                return $user->households()
                    ->orderBy('households.name')
                    ->get(['households.id', 'households.name'])
                    ->map(fn (Household $household): array => [
                        'id' => $household->getKey(),
                        'name' => $household->name,
                    ])
                    ->all();
            },
            'enabledMealTypes' => function () use ($request) {
                $household = $request->attributes->get('household');

                return $household instanceof Household
                    ? $household->enabledMealTypeValues()
                    : [MealType::Dinner->value];
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'status' => fn () => $request->session()->get('status'),
            'errors' => function () use ($request) {
                $errors = $request->session()->get('errors');

                if ($errors === null) {
                    return (object) [];
                }

                return collect($errors->getBag('default')->getMessages())
                    ->map(fn (array $messages): string => $messages[0] ?? '')
                    ->all();
            },
        ];
    }
}
