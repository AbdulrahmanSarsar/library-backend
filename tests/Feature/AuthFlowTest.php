<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_token_revocation_use_the_documented_contract(): void
    {
        $credentials = ['phone' => '0991234567', 'password' => 'test-password'];
        $fields = ['id', 'name', 'phone', 'email', 'email_verified', 'locale', 'avatar_url', 'address'];

        $this->postJson('/api/v1/auth/register', $credentials + [
            'name' => 'Library Reader',
            'email' => ' Reader@Example.Test ',
            'password_confirmation' => $credentials['password'],
            'locale' => 'en',
        ])->assertCreated()
            ->assertJsonStructure(['success', 'message', 'data' => ['user' => $fields, 'token']])
            ->assertJsonPath('data.user.locale', 'en')
            ->assertJsonPath('data.user.email', 'reader@example.test')
            ->assertJsonPath('data.user.email_verified', false);

        $this->postJson('/api/v1/auth/login', array_replace($credentials, ['password' => 'incorrect']))
            ->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_credentials');

        $login = $this->postJson('/api/v1/auth/login', $credentials)
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data' => ['user' => $fields, 'token']]);

        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me?name=ignored')
            ->assertOk()
            ->assertJsonPath('data.name', 'Library Reader')
            ->assertJsonPath('data.phone', '+963991234567');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_only_admins_can_open_the_admin_dashboard(): void
    {
        $this->withoutVite();

        $customer = User::create(['name' => 'Reader', 'phone' => '+963991234567', 'password' => 'test-password']);
        $admin = User::create(['name' => 'Admin', 'phone' => '+963991234568', 'password' => 'test-password']);
        $admin->forceFill(['role' => UserRole::Admin])->save();

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->withoutVite();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }
}
