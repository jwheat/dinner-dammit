<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\InteractsWithHouseholds;
use Tests\TestCase;

class PageRenderingTest extends TestCase
{
    use InteractsWithHouseholds, RefreshDatabase;

    public function test_public_authentication_pages_render(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/Login'));

        $this->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/Register'));

        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/ForgotPassword'));

        $this->get('/reset-password/example-token?email=ada@example.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/ResetPassword')
                ->where('token', 'example-token')
                ->where('email', 'ada@example.com'));
    }

    public function test_invitation_redirects_are_passed_to_auth_pages_and_validated(): void
    {
        $this->get('/login?redirect=/invitations/example-token')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/Login')
                ->where('redirect', '/invitations/example-token'));

        $this->get('/register?redirect=/invitations/example-token')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/Register')
                ->where('redirect', '/invitations/example-token'));

        $this->get('/login?redirect=https://example.com/phish')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/Login')
                ->where('redirect', null));

        $this->get('/login?redirect=//example.com/phish')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/Login')
                ->where('redirect', null));
    }

    public function test_unverified_users_see_the_verification_prompt(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/email/verify')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/VerifyEmail'));
    }

    public function test_authenticated_application_pages_render(): void
    {
        $owner = User::factory()->create();
        $household = $this->createHouseholdFor($owner);

        $this->actingAs($owner);

        $this->get('/today')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Today')
                ->has('today')
                ->where('auth.user.id', $owner->id)
                ->where('currentHousehold.id', $household->id)
                ->where('currentHousehold.name', $household->name)
                ->where('households.0.id', $household->id));

        $this->get('/planner')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Planner'));

        $this->get('/menu')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu')
                ->has('items.data', 0)
                ->has('categoryOptions', 8)
                ->has('mealTypeOptions', 4)
                ->where('enabledMealTypes', ['dinner']));

        $this->get('/menu/starters')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu/Starters')
                ->has('groups', 7)
                ->has('categoryOptions', 8)
                ->has('mealTypeOptions', 4));

        $this->get('/history')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('History'));

        $this->get('/kitchen')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Kitchen'));
    }

    public function test_unknown_pages_render_the_not_found_screen(): void
    {
        $user = User::factory()->create();
        $this->createHouseholdFor($user);

        $this->actingAs($user)
            ->get('/definitely-not-a-page')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Errors/NotFound'));
    }

    public function test_unknown_json_requests_receive_a_plain_404(): void
    {
        $this->getJson('/definitely-not-a-page')
            ->assertNotFound()
            ->assertJsonMissingPath('component');
    }
}
