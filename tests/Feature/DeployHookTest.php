<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployHookTest extends TestCase
{
    use RefreshDatabase;

    public function test_hook_is_hidden_without_a_configured_token(): void
    {
        config(['app.deploy_token' => null]);

        $this->postJson('/api/_deploy')->assertNotFound();
    }

    public function test_hook_rejects_a_wrong_token(): void
    {
        config(['app.deploy_token' => 'secret']);

        $this->postJson('/api/_deploy', [], ['X-Deploy-Token' => 'nope'])->assertNotFound();
    }
}
