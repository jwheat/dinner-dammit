<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function today(Request $request): Response
    {
        $household = $request->attributes->get('household');

        return Inertia::render('Today', [
            'today' => now($household?->timezone ?? config('app.timezone'))->toFormattedDateString(),
        ]);
    }

    public function planner(): Response
    {
        return Inertia::render('Planner');
    }

    public function menu(): Response
    {
        return Inertia::render('Menu');
    }

    public function history(): Response
    {
        return Inertia::render('History');
    }
}
