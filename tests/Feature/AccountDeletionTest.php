<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_must_reauthenticate_before_deletion_and_all_tokens_are_removed(): void
    {
        $user = User::create(['name' => 'Test Reader', 'phone' => '+963991111111', 'password' => 'test-password']);
        $token = $user->createToken('first')->plainTextToken;
        $user->createToken('second');

        $this->deleteJson('/api/v1/auth/account', ['password' => 'test-password'])->assertUnauthorized();
        $this->withToken($token)->deleteJson('/api/v1/auth/account', ['password' => 'nope'])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->withToken($token)->deleteJson('/api/v1/auth/account', ['password' => 'test-password'])->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_privacy_is_public_and_web_removes_only_a_verified_reader(): void
    {
        $user = User::create(['name' => 'Test Reader', 'phone' => '+963991111111', 'password' => 'test-password']);

        $this->get('/privacy')->assertOk()->assertSee('سياسة خصوصية Library – المكتبة');
        $this->get('/account-deletion')->assertOk()->assertSee('حذف حساب Library – المكتبة');
        $this->post('/account-deletion', [
            'phone' => '0991111111',
            'password' => 'test-password',
            'confirm_deletion' => 'yes',
        ])->assertRedirect()->assertSessionHas('account_deleted', true);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_self_delete(): void
    {
        $admin = User::create(['name' => 'Test Admin', 'phone' => '+963991111111', 'password' => 'test-password']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $token = $admin->createToken('test')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/auth/account', ['password' => 'test-password'])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_linked_order_requires_review_and_leaves_records_intact(): void
    {
        $user = User::create(['name' => 'Test Reader', 'phone' => '+963991111111', 'password' => 'test-password']);
        $order = $user->orders()->create([
            'code' => 'ORD-TEST',
            'payment_method' => 'cash_on_delivery',
            'total_price' => 0,
            'address_text' => 'Test only',
            'latitude' => 0,
            'longitude' => 0,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/auth/account', ['password' => 'test-password'])
            ->assertConflict()->assertJsonPath('code', 'account_deletion_review_required');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
