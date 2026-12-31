<?php

namespace Tests\Feature;

use App\Jobs\SendEmailOtp;
use App\Mail\EmailOtpMail;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use ReflectionProperty;
use RuntimeException;
use Tests\TestCase;

class EmailAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'email_otp.enabled' => true,
            'mail.mailers.smtp.host' => 'smtp.example.test',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.username' => 'synthetic-user',
            'mail.mailers.smtp.password' => 'synthetic-secret',
            'mail.mailers.smtp.require_tls' => true,
            'mail.from.address' => 'library@example.test',
        ]);
    }

    public function test_registration_requires_normalized_unique_email_and_never_sends_automatically(): void
    {
        Queue::fake();
        config(['email_otp.enabled' => false]);

        $data = [
            'name' => 'Reader',
            'phone' => '0990000001',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
        ];

        $this->postJson('/api/v1/auth/register', $data)->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/auth/register', $data + ['email' => ' Reader@Example.Test '])
            ->assertCreated()->assertJsonPath('data.user.email', 'reader@example.test')
            ->assertJsonPath('data.user.email_verified', false);

        $this->postJson('/api/v1/auth/register', array_replace($data, [
            'phone' => '0990000002', 'email' => 'READER@example.test',
        ]))->assertUnprocessable()->assertJsonValidationErrors('email');

        Queue::assertNothingPushed();
        $this->assertDatabaseHas('users', [
            'email' => 'reader@example.test', 'email_verified_at' => null,
        ]);
    }

    public function test_legacy_readers_can_login_and_verify_new_email_with_password(): void
    {
        Queue::fake();
        Mail::fake();
        $user = $this->reader(null);
        $this->postJson('/api/v1/auth/login', ['phone' => $user->phone, 'password' => 'old-password'])
            ->assertOk()->assertJsonPath('data.user.email', null)->assertJsonPath('data.user.email_verified', false);

        $this->postJson('/api/v1/profile/email/request', [
            'email' => 'unauthenticated@example.test', 'password' => 'old-password',
        ])->assertUnauthorized();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/profile/email/request', [
            'email' => 'wrong@example.test', 'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonPath('code', 'invalid_credentials');
        Queue::assertNothingPushed();

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/profile/email/request', [
            'email' => ' New@Example.Test ', 'password' => 'old-password',
        ])->assertStatus(202);

        $job = $this->latestJob();
        $code = $this->code($job);
        $this->assertNull($user->fresh()->email);
        $challenge = EmailOtpChallenge::where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame($code, $challenge->code_hash);
        $this->assertSame(64, strlen($challenge->code_hash));
        $job->handle(app(EmailOtpService::class));
        Mail::assertSent(EmailOtpMail::class, fn ($mail) => $mail->hasTo('new@example.test') && str_contains($mail->render(), $code));

        $this->postJson('/api/v1/profile/email/confirm', [
            'email' => 'new@example.test', 'code' => $code,
        ])->assertOk()->assertJsonPath('data.email', 'new@example.test')->assertJsonPath('data.email_verified', true);

        $this->postJson('/api/v1/profile/email/confirm', [
            'email' => 'new@example.test', 'code' => $code,
        ])->assertUnprocessable()->assertJsonPath('code', 'invalid_code');
    }

    public function test_forgot_generic_and_uniformly_unavailable_for_verified_unknown_and_unverified_addresses(): void
    {
        Queue::fake();
        $verified = $this->reader('verified@example.test', true);
        $unverified = $this->reader('unverified@example.test');

        $known = $this->postJson('/api/v1/auth/password/forgot', ['email' => strtoupper($verified->email)])->assertStatus(202);
        $other = $this->postJson('/api/v1/auth/password/forgot', ['email' => 'missing@example.test'])->assertStatus(202);
        $unverifiedResult = $this->postJson('/api/v1/auth/password/forgot', ['email' => $unverified->email])->assertStatus(202);

        $this->assertSame($known->json(), $other->json());
        $this->assertSame($known->json(), $unverifiedResult->json());
        Queue::assertPushed(SendEmailOtp::class, 1);
        $this->assertDatabaseCount('email_otp_challenges', 1);

        config(['email_otp.enabled' => false]);
        $responses = [];
        foreach ([$verified->email, $unverified->email, 'missing@example.test'] as $email) {
            $responses[] = $this->postJson('/api/v1/auth/password/forgot', ['email' => $email])
                ->assertStatus(503)->assertJsonPath('code', 'email_unavailable')->json();
        }
        $this->assertSame($responses[0], $responses[1]);
        $this->assertSame($responses[0], $responses[2]);
    }

    public function test_reset_accepts_only_current_single_use_code_and_revokes_all_tokens(): void
    {
        Queue::fake();
        $user = $this->reader('verified@example.test', true);
        $user->createToken('phone-a');
        $user->createToken('phone-b');

        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $code = $this->code($this->latestJob());
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => $user->email, 'code' => $this->differentCode($code),
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertUnprocessable()->assertJsonPath('code', 'invalid_code');
        $this->assertDatabaseHas('email_otp_challenges', ['user_id' => $user->id, 'attempts' => 1]);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        $data = [
            'email' => $user->email, 'code' => $code,
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ];
        $this->postJson('/api/v1/auth/password/reset', $data)->assertOk();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertCount(0, $user->tokens()->get());

        $this->postJson('/api/v1/auth/password/reset', $data)->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', [
            'phone' => $user->phone, 'password' => 'new-password',
        ])->assertOk();
    }

    public function test_resend_replaces_code_and_worker_does_not_send_previous_job(): void
    {
        Queue::fake();
        Mail::fake();
        $user = $this->reader('eligible@example.test', true);
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $previous = $this->latestJob();
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        Queue::assertPushed(SendEmailOtp::class, 1);
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        Queue::assertPushed(SendEmailOtp::class, 2);
        $this->assertNotSame($this->code($previous), $this->code($this->latestJob()));

        $previous->handle(app(EmailOtpService::class));
        Mail::assertNothingSent();
        $this->latestJob()->handle(app(EmailOtpService::class));
        Mail::assertSent(EmailOtpMail::class, 1);
    }

    public function test_expiry_and_attempt_limits(): void
    {
        Queue::fake();
        $user = $this->reader('expiry@example.test', true);
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $code = $this->code($this->latestJob());

        $data = ['email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/password/reset', $data + ['code' => $this->differentCode($code)])
                ->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/password/reset', $data + ['code' => $code])->assertUnprocessable();
        $this->assertDatabaseHas('email_otp_challenges', ['user_id' => $user->id, 'attempts' => 5]);

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $newCode = $this->code($this->latestJob());
        $this->travel(5)->minutes();
        $this->postJson('/api/v1/auth/password/reset', $data + ['code' => $newCode])->assertUnprocessable();
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_email_change_preserves_old_address_until_confirmed_and_invalidates_old_recovery(): void
    {
        Queue::fake();
        $user = $this->reader('old@example.test', true);
        $this->reader('occupied@example.test', true);
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $oldCode = $this->code($this->latestJob());

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/profile/email/request', [
            'email' => 'occupied@example.test', 'password' => 'old-password',
        ])->assertUnprocessable();

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/profile/email/request', [
            'email' => 'new@example.test', 'password' => 'old-password',
        ])->assertStatus(202);
        $newCode = $this->code($this->latestJob());
        $this->assertSame('old@example.test', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->postJson('/api/v1/profile/email/confirm', [
            'email' => 'new@example.test', 'code' => $newCode,
        ])->assertOk();
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'old@example.test', 'code' => $oldCode,
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertUnprocessable();
        $this->assertDatabaseMissing('email_otp_challenges', [
            'user_id' => $user->id, 'purpose' => EmailOtpChallenge::RESET,
        ]);
    }

    public function test_real_database_queue_payload_is_encrypted_and_failure_is_sanitized(): void
    {
        $user = $this->reader('private@example.test', true);
        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertStringNotContainsString($user->email, $payload);
        $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        $job = unserialize(Crypt::decrypt($data['data']['command']));
        $this->assertInstanceOf(SendEmailOtp::class, $job);
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $this->code($job));
        $this->assertStringNotContainsString('s:6:"'.$this->code($job).'"', $payload);

        Mail::shouldReceive('mailer')->once()->with('smtp')->andThrow(new RuntimeException('SMTP transcript SECRET '.$this->code($job)));
        try {
            $job->handle(app(EmailOtpService::class));
            $this->fail('Expected sanitized exception on SMTP failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Email OTP delivery failed.', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
        $this->assertTrue(Cache::get(EmailOtpService::DELIVERY_FAILURE_KEY));
        foreach ([$user->email, 'missing@example.test'] as $email) {
            $this->postJson('/api/v1/auth/password/forgot', ['email' => $email])
                ->assertStatus(503)->assertJsonPath('code', 'email_unavailable');
        }
    }

    public function test_queue_failure_does_not_disclose_account_or_leave_a_challenge(): void
    {
        $user = $this->reader('eligible@example.test', true);

        Queue::shouldReceive('connection')->once()->with('database')
            ->andThrow(new RuntimeException('Private email queue payload'));
        Log::shouldReceive('warning')->once()->with('Email OTP enqueue failed.', [
            'exception_type' => RuntimeException::class,
        ]);

        $eligible = $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);
        $unknown = $this->postJson('/api/v1/auth/password/forgot', ['email' => 'missing@example.test'])->assertStatus(202);
        $this->assertSame($eligible->json(), $unknown->json());
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }

    public function test_email_migration_leaves_existing_users_and_credentials_unchanged(): void
    {
        // RefreshDatabase uses SQLite in-memory. Reconstruct pre-migration schema,
        // insert a reader that existed before email was supported, then migrate.
        $migration = require database_path('migrations/2026_12_31_150000_add_verified_email_to_users.php');
        $migration->down();
        $password = Hash::make('historic-password');
        $id = DB::table('users')->insertGetId([
            'name' => 'Historic reader',
            'phone' => '+963999000001',
            'password' => $password,
            'locale' => 'ar',
            'role' => 'customer',
            'created_at' => now()->subYear(),
            'updated_at' => now()->subYear(),
        ]);

        $migration->up();
        $user = User::findOrFail($id);
        $this->assertSame('Historic reader', $user->name);
        $this->assertSame('+963999000001', $user->phone);
        $this->assertSame($password, $user->password);
        $this->assertNull($user->email);
        $this->assertNull($user->email_verified_at);
        $this->postJson('/api/v1/auth/login', [
            'phone' => $user->phone, 'password' => 'historic-password',
        ])->assertOk()->assertJsonPath('data.user.email_verified', false);
    }

    public function test_email_verification_is_bound_to_authenticated_account(): void
    {
        Queue::fake();
        $first = $this->reader(null);
        $second = $this->reader(null);
        $this->actingAs($first, 'sanctum')->postJson('/api/v1/profile/email/request', [
            'email' => 'candidate@example.test', 'password' => 'old-password',
        ])->assertStatus(202);
        $code = $this->code($this->latestJob());

        $this->actingAs($second, 'sanctum')->postJson('/api/v1/profile/email/confirm', [
            'email' => 'candidate@example.test', 'code' => $code,
        ])->assertUnprocessable()->assertJsonPath('code', 'invalid_code');
        $this->assertNull($second->fresh()->email);
        $this->assertNull($first->fresh()->email);

        $this->actingAs($first, 'sanctum')->postJson('/api/v1/profile/email/confirm', [
            'email' => 'candidate@example.test', 'code' => $code,
        ])->assertOk()->assertJsonPath('data.email_verified', true);
    }

    public function test_admins_and_unverified_emails_cannot_use_password_recovery(): void
    {
        Queue::fake();
        $user = $this->reader('unverified@example.test');
        $admin = $this->reader('admin@example.test', true);
        $admin->forceFill(['role' => 'admin'])->save();

        foreach ([$user->email, $admin->email] as $email) {
            $this->postJson('/api/v1/auth/password/forgot', ['email' => $email])->assertStatus(202);
            $this->postJson('/api/v1/auth/password/reset', [
                'email' => $email, 'code' => '123456',
                'password' => 'new-password', 'password_confirmation' => 'new-password',
            ])->assertUnprocessable()->assertJsonPath('code', 'invalid_code');
        }
        Queue::assertNothingPushed();
    }

    private function reader(?string $email, bool $verified = false): User
    {
        $user = User::create([
            'name' => 'Reader',
            'phone' => '+9639'.fake()->unique()->numerify('########'),
            'password' => 'old-password',
            'email' => $email,
        ]);
        if ($verified) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user->fresh();
    }

    private function latestJob(): SendEmailOtp
    {
        return Queue::pushed(SendEmailOtp::class)->last();
    }

    private function code(SendEmailOtp $job): string
    {
        return (new ReflectionProperty(SendEmailOtp::class, 'code'))->getValue($job);
    }

    private function differentCode(string $code): string
    {
        return $code === '000000' ? '000001' : '000000';
    }
}
