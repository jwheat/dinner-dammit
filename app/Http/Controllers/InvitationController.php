<?php

namespace App\Http\Controllers;

use App\Exceptions\InvitationException;
use App\Http\Requests\StoreInvitationRequest;
use App\Mail\HouseholdInvitationMail;
use App\Models\HouseholdInvitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, int $household, InvitationService $invitations): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        Gate::authorize('invite', $model);

        $email = $invitations->normalizeEmail($request->validated('email'));

        $alreadyMember = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereHas('households', fn ($query) => $query->whereKey($model->getKey()))
            ->exists();

        if ($alreadyMember) {
            return back()->withErrors(['email' => 'That person is already a member of this Kitchen.']);
        }

        ['invitation' => $invitation, 'token' => $token] = $invitations->create($model, $request->user(), $email);

        Mail::to($email)->send(new HouseholdInvitationMail(
            $model,
            route('invitations.show', $token),
            $invitation->expires_at,
        ));

        return back()
            ->with('success', 'Invitation sent. They have a week to decide how committed they are to dinner.')
            ->with('invitation_url', route('invitations.show', $token));
    }

    public function revoke(Request $request, int $household, int $invitation, InvitationService $invitations): RedirectResponse
    {
        $model = $request->user()->households()->findOrFail($household);

        Gate::authorize('invite', $model);

        $record = $model->invitations()->findOrFail($invitation);

        $invitations->revoke($record);

        return back()->with('success', 'Invitation revoked.');
    }

    public function show(Request $request, string $token): Response
    {
        $invitation = HouseholdInvitation::findByToken($token);

        return Inertia::render('Invitations/Show', [
            'token' => $token,
            'invitationStatus' => $this->status($invitation),
            'householdName' => $invitation?->household?->name,
            'email' => $invitation?->email_normalized,
            'expiresAt' => $invitation?->expires_at?->toIso8601String(),
            'signedInEmail' => $request->user()?->email,
            'isVerified' => (bool) $request->user()?->hasVerifiedEmail(),
        ]);
    }

    public function accept(Request $request, string $token, InvitationService $invitations): RedirectResponse
    {
        try {
            $household = $invitations->accept($token, $request->user());
        } catch (InvitationException $exception) {
            if ($exception->status === 403) {
                abort(403, $exception->getMessage());
            }

            return redirect()
                ->route('invitations.show', $token)
                ->with('error', $exception->getMessage());
        }

        $request->session()->put('current_household_id', $household->getKey());

        return redirect()
            ->route('today')
            ->with('success', "Welcome to {$household->name}.");
    }

    private function status(?HouseholdInvitation $invitation): string
    {
        return match (true) {
            $invitation === null => 'not_found',
            $invitation->isAccepted() => 'accepted',
            $invitation->isRevoked() => 'revoked',
            $invitation->isExpired() => 'expired',
            default => 'pending',
        };
    }
}
