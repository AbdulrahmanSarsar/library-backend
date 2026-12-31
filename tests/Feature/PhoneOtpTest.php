<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Jobs\SendWhatsAppOtp;
use App\Models\PhoneOtpChallenge;
use App\Models\User;
use App\Services\PhoneOtpService;
use App\Services\YaSendClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PhoneOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.yasend.enabled' => true,
            'services.yasend.otp_enabled' => true,
            'services.yasend.base_url' => 'https://yasend.example.test',
            'services.yasend.api_key' => 'fake-test-api-key',
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        ]);
        Bus::fake([SendWhatsAppOtp::class]);
        Http::preventStrayRequests();
    }

    private function customer(string $phone = '+963991234567'): User
    {
        return User::create(['name' => 'Test reader', 'phone' => $phone, 'password' => 'old-password'])->fresh();
    }

    private function code(): string
    {
        return Bus::dispatched(SendWhatsAppOtp::class)->last()->code;
    }

    private function resetPayload(string $code): array
    {
        return ['phone' => '0991234567', 'code' => $code, 'password' => 'new-password', 'password_confirmation' => 'new-password'];
    }

    public function test_reset_is_generic_and_atomic_and_revokes_tokens(): void
    {
        $user = $this->customer();
        $token = $user->createToken('test')->plainTextToken;
        $response = $this->postJson('/api/v1/auth/password/forgot', ['phone' => '0991234567'])->assertStatus(202)->json();
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => '+963998888888'])->assertStatus(202)->assertExactJson($response);
        Bus::assertDispatchedTimes(SendWhatsAppOtp::class, 1);
        $challenge = PhoneOtpChallenge::firstOrFail();
        $this->assertNotSame($this->code(), $challenge->code_hash);
        $this->assertArrayNotHasKey('code_hash', $challenge->toArray());
        $this->postJson('/api/v1/auth/password/reset', $this->resetPayload($this->code()))->assertOk();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseMissing('phone_otp_challenges', ['id' => $challenge->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/password/reset', $this->resetPayload($this->code()))->assertUnprocessable();
    }

    public function test_attempt_limit_expiry_cooldown_and_admin_exclusion(): void
    {
        $user = $this->customer();
        $admin = $this->customer('+963991234568');
        $admin->forceFill(['role' => UserRole::Admin])->save();

        $this->postJson('/api/v1/auth/password/forgot', ['phone' => $admin->phone])->assertStatus(202);
        Bus::assertNotDispatched(SendWhatsAppOtp::class);
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => $user->phone])->assertStatus(202);
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => $user->phone])->assertStatus(202);
        Bus::assertDispatchedTimes(SendWhatsAppOtp::class, 1);

        $code = $this->code();
        $wrong = $code === '111111' ? '222222' : '111111';
        for ($i = 0; $i < PhoneOtpService::MAX_ATTEMPTS; $i++) {
            $this->postJson('/api/v1/auth/password/reset', $this->resetPayload($wrong))->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/password/reset', $this->resetPayload($code))->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->travel(16)->minutes();
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => $user->phone])->assertStatus(202);
        $this->travel(6)->minutes();
        $this->postJson('/api/v1/auth/password/reset', $this->resetPayload($this->code()))->assertUnprocessable();
    }

    public function test_whatsapp_consent_requires_own_code_and_can_be_revoked(): void
    {
        $user = $this->customer();
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.whatsapp_notifications_enabled', false);
        $this->patchJson('/api/v1/profile/whatsapp-notifications', ['enabled' => true])->assertUnprocessable();
        $this->postJson('/api/v1/profile/whatsapp-notifications/request')->assertStatus(202);
        $code = $this->code();
        $this->postJson('/api/v1/profile/whatsapp-notifications/confirm', ['code' => $code])->assertOk()->assertJsonPath('data.whatsapp_notifications_enabled', true);
        $this->assertNotNull($user->fresh()->whatsapp_verified_at);
        $this->patchJson('/api/v1/profile/whatsapp-notifications', ['enabled' => false])->assertOk();
        $this->assertFalse($user->fresh()->whatsapp_notifications_enabled);
        $this->postJson('/api/v1/profile/whatsapp-notifications/confirm', ['code' => $code])->assertUnprocessable();
    }

    public function test_disabled_service_fails_uniformly_without_creating_otp(): void
    {
        $this->customer();
        config(['services.yasend.otp_enabled' => false]);
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => '0991234567'])->assertStatus(503);
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => '0998888888'])->assertStatus(503);
        $this->assertDatabaseCount('phone_otp_challenges', 0);
        Bus::assertNotDispatched(SendWhatsAppOtp::class);
    }

    public function test_queue_payload_does_not_store_the_plaintext_code(): void
    {
        $code = '418258';
        $job = new SendWhatsAppOtp(123, 'fake-nonce', $code);
        Queue::connection('database')->push($job);
        $payload = DB::table('jobs')->first()->payload;
        $decoded = json_decode($payload, true);
        $this->assertStringNotContainsString($code, $decoded['data']['command']);
        $this->assertStringNotContainsString('fake-nonce', $decoded['data']['command']);
        $this->assertSame(SendWhatsAppOtp::class, $decoded['displayName']);
    }

    public function test_otp_job_uses_provider_only_for_current_challenge(): void
    {
        $this->customer();
        $this->postJson('/api/v1/auth/password/forgot', ['phone' => '0991234567'])->assertStatus(202);
        $job = Bus::dispatched(SendWhatsAppOtp::class)->last();
        Http::fake(['https://yasend.example.test/api/send-message' => Http::response(['id' => 'fake-message', 'status' => 'sent'])]);
        $job->handle(app(YaSendClient::class));
        Http::assertSent(fn ($request) => $request->hasHeader('X-Api-Key', 'fake-test-api-key') && $request['to'] === '963991234567' && $request['templateKey'] === 'otp_password_reset' && str_contains($request['text'], $job->code));
        $job->handle(app(YaSendClient::class));
        $this->travel(6)->minutes();
        $job->handle(app(YaSendClient::class));
        Http::assertSentCount(1);
    }
}
