<?php

namespace Tests\Feature;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class HouseholdTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    public function test_users_without_a_household_are_sent_to_onboarding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/today')
            ->assertRedirect(route('households.create'));

        $this->actingAs($user)
            ->get('/onboarding')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Onboarding'));
    }

    public function test_creating_a_household_assigns_the_creator_as_owner(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/households', [
            'name' => 'The Test Kitchen',
            'timezone' => 'Europe/London',
        ]);

        $response->assertRedirect(route('starters.show'));

        $household = Household::query()->where('name', 'The Test Kitchen')->firstOrFail();

        $this->assertSame('Europe/London', $household->timezone);
        $this->assertDatabaseHas('household_user', [
            'household_id' => $household->id,
            'user_id' => $user->id,
            'role' => HouseholdRole::Owner->value,
        ]);
        $this->assertDatabaseHas('household_meal_types', [
            'household_id' => $household->id,
            'meal_type' => 'dinner',
        ]);
        $this->assertSame(
            1,
            $household->members()->wherePivot('role', HouseholdRole::Owner->value)->count(),
        );
        $this->assertSame($household->id, session('current_household_id'));
    }

    public function test_invalid_or_missing_timezones_fall_back_to_the_configured_default(): void
    {
        config(['household.fallback_timezone' => 'UTC']);

        $user = User::factory()->create();

        $this->actingAs($user)->post('/households', [
            'name' => 'Invalid Timezone Kitchen',
            'timezone' => 'Mars/Olympus_Mons',
        ])->assertRedirect(route('starters.show'));

        $this->actingAs($user)->post('/households', [
            'name' => 'Missing Timezone Kitchen',
        ])->assertRedirect(route('starters.show'));

        $this->assertSame(
            'UTC',
            Household::query()->where('name', 'Invalid Timezone Kitchen')->value('timezone'),
        );
        $this->assertSame(
            'UTC',
            Household::query()->where('name', 'Missing Timezone Kitchen')->value('timezone'),
        );
    }

    public function test_household_name_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/onboarding')
            ->post('/households', ['name' => ''])
            ->assertRedirect('/onboarding')
            ->assertSessionHasErrors('name');
    }

    public function test_the_owner_can_update_household_settings(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->patch(route('households.update', $household), [
                'name' => 'Renamed Kitchen',
                'timezone' => 'America/New_York',
                'version' => $household->version,
            ])
            ->assertRedirect();

        $household->refresh();

        $this->assertSame('Renamed Kitchen', $household->name);
        $this->assertSame('America/New_York', $household->timezone);
        $this->assertSame(2, $household->version);
    }

    public function test_stale_household_settings_are_not_overwritten(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $staleVersion = $household->version;
        $household->increment('version');

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->patch(route('households.update', $household), [
                'name' => 'Stale Rename',
                'timezone' => 'UTC',
                'version' => $staleVersion,
            ])
            ->assertRedirect(route('kitchen'))
            ->assertSessionHasErrors('version');

        $household->refresh();

        $this->assertNotSame('Stale Rename', $household->name);
        $this->assertSame(2, $household->version);
    }

    public function test_invalid_timezone_is_rejected_on_update(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner, ['timezone' => 'UTC']);

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->patch(route('households.update', $household), [
                'name' => $household->name,
                'timezone' => 'Not/A_Timezone',
                'version' => $household->version,
            ])
            ->assertRedirect(route('kitchen'))
            ->assertSessionHasErrors('timezone');

        $this->assertSame('UTC', $household->refresh()->timezone);
    }

    public function test_members_cannot_update_household_settings(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->patch(route('households.update', $household), [
                'name' => 'Member Rename',
                'timezone' => 'UTC',
                'version' => $household->version,
            ])
            ->assertForbidden();

        $this->assertNotSame('Member Rename', $household->refresh()->name);
    }

    public function test_the_owner_cannot_leave_the_household(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->from(route('kitchen'))
            ->post(route('households.leave', $household))
            ->assertRedirect(route('kitchen'))
            ->assertSessionHasErrors('household');

        $this->assertDatabaseHas('household_user', [
            'household_id' => $household->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_members_can_leave_the_household(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->post(route('households.leave', $household))
            ->assertRedirect(route('households.create'));

        $this->assertDatabaseMissing('household_user', [
            'household_id' => $household->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_members_cannot_delete_the_household(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->delete(route('households.destroy', $household))
            ->assertForbidden();

        $this->assertDatabaseHas('households', ['id' => $household->id]);
    }

    public function test_the_owner_can_delete_the_household(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner)
            ->delete(route('households.destroy', $household))
            ->assertRedirect(route('households.create'));

        $this->assertDatabaseMissing('households', ['id' => $household->id]);
        $this->assertDatabaseMissing('household_user', ['household_id' => $household->id]);
    }

    public function test_the_owner_can_remove_a_member(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $this->addMember($household, $member);

        $this->actingAs($owner)
            ->delete(route('households.members.destroy', [$household, $member]))
            ->assertRedirect();

        $this->assertDatabaseMissing('household_user', [
            'household_id' => $household->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_members_cannot_remove_other_members(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create();
        $other = User::factory()->create();
        $this->addMember($household, $member);
        $this->addMember($household, $other);

        $this->actingAs($member)
            ->delete(route('households.members.destroy', [$household, $other]))
            ->assertForbidden();

        $this->assertDatabaseHas('household_user', [
            'household_id' => $household->id,
            'user_id' => $other->id,
        ]);
    }

    public function test_members_can_view_the_kitchen_page(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $member = User::factory()->create(['name' => 'Sam Member']);
        $this->addMember($household, $member);

        $this->actingAs($member)
            ->get(route('kitchen'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kitchen')
                ->where('can_manage', false)
                ->where('household.id', $household->id)
                ->has('members', 2)
                ->has('invitations', 0));
    }

    public function test_owners_see_pending_invitations_in_the_kitchen(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $household->invitations()->create([
            'invited_by' => $owner->id,
            'email_normalized' => 'pending@example.com',
            'token_hash' => hash('sha256', 'a-token'),
            'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($owner)
            ->get(route('kitchen'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kitchen')
                ->where('can_manage', true)
                ->has('invitations', 1)
                ->where('invitations.0.email', 'pending@example.com'));
    }
}
