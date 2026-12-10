<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * The branded error pages are the one part of the UI that must work when the
 * rest of the application does not, so they are asserted directly rather than
 * through Inertia.
 */
class ErrorPageTest extends TestCase
{
    public function test_every_error_view_renders_standalone(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $status) {
            $html = view("errors.{$status}")->render();

            $this->assertStringContainsString('Dinner, Dammit', $html);
            $this->assertStringContainsString('<svg', $html);
            $this->assertStringContainsString('<h1>', $html);
        }
    }

    public function test_error_views_do_not_depend_on_compiled_assets(): void
    {
        // A 500 means the asset build, the session store or the database may be
        // unavailable. The page must therefore carry its own styles and art.
        $html = view('errors.500')->render();

        $this->assertStringNotContainsString('build/assets', $html);
        $this->assertStringNotContainsString('<script src', $html);
        $this->assertStringContainsString('<style>', $html);
    }

    public function test_a_real_exception_renders_the_branded_page_in_production_mode(): void
    {
        config(['app.debug' => false]);

        Route::get('/_test/kaboom', function (): never {
            throw new RuntimeException('a secret internal detail');
        });

        $response = $this->get('/_test/kaboom');

        $response->assertStatus(500)
            ->assertSee('Something boiled over.')
            ->assertSee('Back to Today');

        // The page must reassure without leaking the internals of the failure.
        $response->assertDontSee('a secret internal detail');
        $response->assertDontSee('RuntimeException');
    }

    public function test_client_error_statuses_render_branded_copy(): void
    {
        $cases = [
            403 => "That's not your kitchen.",
            419 => 'That one went cold.',
            429 => 'Easy there, chef.',
            503 => "The kitchen's closed.",
        ];

        foreach ($cases as $status => $headline) {
            Route::get("/_test/error-{$status}", fn () => abort($status));

            $this->get("/_test/error-{$status}")
                ->assertStatus($status)
                ->assertSee($headline);
        }
    }

    public function test_the_error_preview_routes_are_not_registered_outside_local(): void
    {
        // The preview is a design tool for APP_ENV=local only. The test suite
        // runs as "testing", which is the closest available proof that the
        // routes are not exposed in production.
        $this->assertFalse(Route::has('dev.errors.index'));
        $this->assertFalse(Route::has('dev.errors.show'));

        $this->get('/dev/errors')->assertNotFound();
        $this->get('/dev/errors/500')->assertNotFound();
    }

    public function test_the_not_found_page_keeps_its_approved_copy(): void
    {
        $html = view('errors.404')->render();

        // The wording is specified in DESIGN.md; do not paraphrase it.
        $this->assertStringContainsString(
            'Whatever you&#039;re looking for isn&#039;t in the fridge either.',
            $html,
        );
    }
}
