<?php

namespace App\Services;

use App\Enums\HouseholdRole;
use App\Exceptions\InvitationException;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationService
{
    private const TOKEN_BYTES = 48;

    /**
     * Create a single-use invitation.
     *
     * The raw token is returned once so the caller can build the invitation
     * link. Only a SHA-256 hash is persisted.
     *
     * @return array{invitation: HouseholdInvitation, token: string}
     */
    public function create(Household $household, ?User $inviter, string $email): array
    {
        $email = $this->normalizeEmail($email);
        $token = Str::random(self::TOKEN_BYTES);

        $invitation = DB::transaction(function () use ($household, $inviter, $email, $token): HouseholdInvitation {
            $household->invitations()
                ->where('email_normalized', $email)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return $household->invitations()->create([
                'invited_by' => $inviter?->getKey(),
                'email_normalized' => $email,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(max(1, (int) config('household.invitation_expiry_days', 7))),
            ]);
        });

        return ['invitation' => $invitation, 'token' => $token];
    }

    public function revoke(HouseholdInvitation $invitation): void
    {
        if ($invitation->isPending()) {
            $invitation->forceFill(['revoked_at' => now()])->save();
        }
    }

    /**
     * Accept an invitation for a verified user whose email matches.
     *
     * @throws InvitationException
     */
    public function accept(string $token, User $user): Household
    {
        return DB::transaction(function () use ($token, $user): Household {
            $invitation = HouseholdInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                throw new InvitationException('This invitation link is not valid.');
            }

            if ($invitation->isAccepted()) {
                throw new InvitationException('This invitation has already been used.');
            }

            if ($invitation->isRevoked()) {
                throw new InvitationException('This invitation has been revoked.');
            }

            if ($invitation->isExpired()) {
                throw new InvitationException('This invitation has expired.');
            }

            if (! hash_equals($invitation->email_normalized, $this->normalizeEmail($user->email))) {
                throw new InvitationException('This invitation was sent to a different email address.', 403);
            }

            if (! $user->hasVerifiedEmail()) {
                throw new InvitationException('Verify your email address before joining a Kitchen.');
            }

            if ($invitation->household->hasMember($user)) {
                throw new InvitationException('You are already a member of this Kitchen.');
            }

            $invitation->household->members()->attach($user->getKey(), [
                'role' => HouseholdRole::Member->value,
            ]);

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $invitation->household;
        });
    }

    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
