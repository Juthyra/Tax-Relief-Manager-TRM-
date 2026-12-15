<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** The front end is wired: Inertia answers with a page component and its props (ADR-001). */
class FrontEndTest extends TestCase
{
    public function test_home_page_is_an_inertia_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('appName', config('app.name')));
    }

    public function test_an_inertia_visit_gets_json_not_html(): void
    {
        // An Inertia visit must send the asset version, or the server answers 409 (the version depends on public/build or public/hot).
        $version = app(HandleInertiaRequests::class)->version(Request::create('/'));
        $response = $this->get('/', ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => (string) $version]);

        $response->assertOk()->assertHeader('X-Inertia', 'true');
        $this->assertSame('Home', $response->json('component'));
    }

    public function test_the_root_view_has_the_inertia_mount_point(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('data-page=', $html);
        $this->assertStringContainsString('<title inertia>', $html);
    }
}
