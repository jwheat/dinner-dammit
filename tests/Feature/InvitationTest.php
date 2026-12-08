<?php

namespace Tests\Feature;

use App\Enums\HouseholdRole;
use App\Mail\HouseholdInvitationMail;
use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    private function invitationToken(Household $household, User $inviter, string $email): string
    {
        ['token' => $token] = app(InvitationService::class)->create($household, $inviter, $email);

        return $token;
    }

    public function test_owners_can_invite_an_email_and_only_a_hash_is_stored(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->post(route('invitations.store', $household), [
                'email' => 'Friend@Example.com',
            ])
            ->assertRedirect(route('kitchen'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('invitation_url');

        Mail::assertSent(HouseholdInvitationMail::class, function (HouseholdInvitationMail $mail) use (&$token, $household): bool {
            $token = basename((string) parse_url($mail->acceptUrl, PHP_URL_PATH));

            return $mail->hasTo('friend@example.com')
                && $mail->household->is($household);
        });

        $invitation = HouseholdInvitation::query()->latest('id')->firstOrFail();

        $this->assertSame('friend@example.com', $invitation->email_normalized);
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertDatabaseMissing('household_invitations', ['token_hash' => $token]);
        $this->assertNull($invitation->accepted_at);
    }

    public function test_a_new_invitation_revokes_the_previous_pending_invitation_for_the_same_email(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $service = app(InvitationService::class);

        ['invitation' => $first] = $service->create($household, $owner, 'friend@example.com');
        ['invitation' => $second] = $service->create($household, $owner, 'friend@example.com');

        $this->assertNotNull($first->refresh()->revoked_at);
        $this->assertNull($second->refresh()->revoked_at);
    }

    public function test_a_verified_user_with_a_matching_email_can_accept_an_invitation(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->create(['email' => 'friend@example.com']);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('today'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('household_user', [
            'household_id' => $household->id,
            'user_id' => $friend->id,
            'role' => HouseholdRole::Member->value,
        ]);
        $this->assertNotNull(
            HouseholdInvitation::query()->where('token_hash', hash('sha256', $token))->value('accepted_at'),
        );
        $this->assertSame($household->id, session('current_household_id'));
    }

    public function test_guests_are_sent_to_sign_in_before_accepting(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->post(route('invitations.accept', $token))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_invitation_cannot_be_accepted_with_a_different_email(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $stranger = User::factory()->create(['email' => 'stranger@example.com']);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->actingAs($stranger)
            ->post(route('invitations.accept', $token))
            ->assertForbidden();

        $this->assertDatabaseMissing('household_user', [
            'household_id' => $household->id,
            'user_id' => $stranger->id,
        ]);
    }

    public function test_an_unverified_user_cannot_accept_an_invitation(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->unverified()->create(['email' => 'friend@example.com']);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('invitations.show', $token))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('household_user', [
            'household_id' => $household->id,
            'user_id' => $friend->id,
        ]);
    }

    public function test_expired_invitations_cannot_be_accepted(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->create(['email' => 'friend@example.com']);

        ['invitation' => $invitation, 'token' => $token] = app(InvitationService::class)
            ->create($household, $owner, 'friend@example.com');

        $invitation->forceFill(['expires_at' => now()->subDay()])->save();

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('invitations.show', $token))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('household_user', [
            'household_id' => $household->id,
            'user_id' => $friend->id,
        ]);
    }

    public function test_revoked_invitations_cannot_be_accepted(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->create(['email' => 'friend@example.com']);

        ['invitation' => $invitation, 'token' => $token] = app(InvitationService::class)
            ->create($household, $owner, 'friend@example.com');

        app(InvitationService::class)->revoke($invitation);

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('invitations.show', $token))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('household_user', [
            'household_id' => $household->id,
            'user_id' => $friend->id,
        ]);
    }

    public function test_invitations_are_single_use(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->create(['email' => 'friend@example.com']);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('today'));

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('invitations.show', $token))
            ->assertSessionHas('error');

        $this->assertSame(
            1,
            $household->members()->whereKey($friend->getKey())->count(),
        );
    }

    public function test_existing_members_cannot_accept_and_duplicate_memberships_are_prevented(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->create(['email' => 'friend@example.com']);
        $this->addMember($household, $friend);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('invitations.show', $token))
            ->assertSessionHas('error');

        $this->assertSame(
            1,
            $household->members()->whereKey($friend->getKey())->count(),
        );
    }

    public function test_members_cannot_send_invitations(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->post(route('invitations.store', $household), [
                'email' => 'friend@example.com',
            ])
            ->assertForbidden();
    }

    public function test_owners_can_revoke_an_invitation(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $friend = User::factory()->create(['email' => 'friend@example.com']);

        ['invitation' => $invitation, 'token' => $token] = app(InvitationService::class)
            ->create($household, $owner, 'friend@example.com');

        $this->actingAs($owner)
            ->delete(route('invitations.revoke', [$household, $invitation]))
            ->assertRedirect();

        $this->assertNotNull($invitation->refresh()->revoked_at);

        $this->actingAs($friend)
            ->post(route('invitations.accept', $token))
            ->assertSessionHas('error');
    }

    public function test_the_invitation_page_is_public_and_reports_its_status(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $token = $this->invitationToken($household, $owner, 'friend@example.com');

        $this->get(route('invitations.show', $token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invitations/Show')
                ->where('invitationStatus', 'pending')
                ->where('householdName', $household->name)
                ->where('email', 'friend@example.com')
                ->where('signedInEmail', null));
    }

    public function test_an_unknown_invitation_token_shows_a_safe_state(): void
    {
        $this->get(route('invitations.show', 'not-a-real-token'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invitations/Show')
                ->where('invitationStatus', 'not_found')
                ->where('householdName', null));
    }
}
