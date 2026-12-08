<?php

namespace Database\Seeders;

use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Owner user and household
        $owner = User::factory()->create([
            'name' => 'Test Owner',
            'email' => 'owner@example.com',
        ]);

        $ownerHousehold = Household::factory()->create([
            'name' => 'Test Kitchen',
            'timezone' => 'America/New_York',
        ]);

        $ownerHousehold->members()->attach($owner->getKey(), [
            'role' => HouseholdRole::Owner->value,
        ]);

        // Member user
        $member = User::factory()->create([
            'name' => 'Test Member',
            'email' => 'member@example.com',
        ]);

        $ownerHousehold->members()->attach($member->getKey(), [
            'role' => HouseholdRole::Member->value,
        ]);

        // Optional: a second household for multi-household testing
        $otherHousehold = Household::factory()->create([
            'name' => 'Other Kitchen',
            'timezone' => 'Europe/London',
        ]);

        $otherOwner = User::factory()->create([
            'name' => 'Other Owner',
            'email' => 'other-owner@example.com',
        ]);

        $otherHousehold->members()->attach($otherOwner->getKey(), [
            'role' => HouseholdRole::Owner->value,
        ]);

        // Optional: a member of the other household
        $otherMember = User::factory()->create([
            'name' => 'Other Member',
            'email' => 'other-member@example.com',
        ]);

        $otherHousehold->members()->attach($otherMember->getKey(), [
            'role' => HouseholdRole::Member->value,
        ]);
    }
}
