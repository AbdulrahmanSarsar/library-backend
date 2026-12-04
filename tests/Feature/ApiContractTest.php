<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Checks the shared response envelope from docs/api/openapi.yaml.
 * Add one test per endpoint as you build it.
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_returns_the_envelope(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data' => ['version', 'time']])
            ->assertJson(['success' => true]);
    }

    public function test_unknown_endpoint_returns_the_error_envelope(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => __('Not found.'), 'code' => 'not_found']);
    }

    public function test_protected_endpoint_without_token_returns_401(): void
    {
        $this->app['router']->middleware('auth:sanctum')->get('/api/v1/_probe', fn () => 'ok');

        $this->getJson('/api/v1/_probe')
            ->assertUnauthorized()
            ->assertJson(['success' => false, 'code' => 'unauthenticated']);
    }

    public function test_docs_page_is_served(): void
    {
        $this->get('/docs')->assertOk();
    }
}
