<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\HouseholdInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class HouseholdIsolationTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    public function test_guessed_household_ids_do_not_disclose_or_mutate_another_household(): void
    {
        $ownerA = User::factory()->create();
        $householdA = $this->createHouseholdFor($ownerA);

        $ownerB = User::factory()->create();
        $this->createHouseholdFor($ownerB);

        $invitationA = HouseholdInvitation::factory()->create([
            'household_id' => $householdA->id,
            'invited_by' => $ownerA->id,
        ]);

        $this->actingAs($ownerB);

        $this->patch(route('households.update', $householdA), [
            'name' => 'Hijacked',
            'timezone' => 'UTC',
            'version' => $householdA->version,
        ])->assertNotFound();

        $this->delete(route('households.destroy', $householdA))->assertNotFound();

        $this->post(route('households.leave', $householdA))->assertNotFound();

        $this->post(route('households.switch', $householdA))->assertNotFound();

        $this->delete(
            route('households.members.destroy', [$householdA, $ownerA]),
        )->assertNotFound();

        $this->post(route('invitations.store', $householdA), [
            'email' => 'stranger@example.com',
        ])->assertNotFound();

        $this->delete(
            route('invitations.revoke', [$householdA, $invitationA]),
        )->assertNotFound();

        $this->assertNotSame('Hijacked', $householdA->refresh()->name);
        $this->assertDatabaseHas('households', ['id' => $householdA->id]);
    }

    public function test_a_member_of_one_household_cannot_manage_another_household(): void
    {
        $ownerA = User::factory()->create();
        $householdA = $this->createHouseholdFor($ownerA);
        $memberA = User::factory()->create();
        $this->addMember($householdA, $memberA);

        $ownerB = User::factory()->create();
        $householdB = $this->createHouseholdFor($ownerB);

        $this->actingAs($memberA)
            ->patch(route('households.update', $householdB), [
                'name' => 'Hijacked',
                'timezone' => 'UTC',
                'version' => $householdB->version,
            ])
            ->assertNotFound();

        $this->assertNotSame('Hijacked', $householdB->refresh()->name);
    }

    public function test_the_current_household_is_always_verified_against_membership(): void
    {
        $ownerA = User::factory()->create();
        $householdA = $this->createHouseholdFor($ownerA);

        $ownerB = User::factory()->create();
        $householdB = $this->createHouseholdFor($ownerB);

        $this->actingAs($ownerB)
            ->withSession(['current_household_id' => $householdA->id])
            ->get('/today')
            ->assertOk();

        $this->assertSame($householdB->id, session('current_household_id'));
    }

    public function test_a_user_with_no_membership_cannot_see_any_household(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get('/today')
            ->assertRedirect(route('households.create'));

        $this->assertSame(0, $outsider->households()->count());
        $this->assertSame(1, Household::query()->count());
        $this->assertSame(1, $household->members()->count());
    }
}
