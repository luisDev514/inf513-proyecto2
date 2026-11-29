<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_spa_fallback_serves_the_compiled_entry_for_internal_routes(): void
    {
        foreach (['/', '/convocatorias'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('id="root"', false);
        }
    }

    public function test_missing_api_routes_return_json_404_responses(): void
    {
        $this->get('/api/no-existe', ['Accept' => 'text/html'])
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonStructure(['message'])
            ->assertDontSee('id="root"', false);
    }

    public function test_user_api_route_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_sanctum_csrf_cookie_route_is_available(): void
    {
        $this->get('/sanctum/csrf-cookie')->assertSuccessful();
    }

    public function test_missing_static_assets_do_not_receive_the_spa_html(): void
    {
        $this->get('/spa/assets/missing.css')
            ->assertNotFound()
            ->assertDontSee('id="root"', false);
    }
}
