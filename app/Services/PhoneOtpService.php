<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Jobs\SendWhatsAppOtp;
use App\Models\PhoneOtpChallenge;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class PhoneOtpService
{
    public const RESET = 'password_reset';

    public const WHATSAPP_CONSENT = 'whatsapp_consent';

    public const MAX_ATTEMPTS = 5;

    public static function normalizePhone(string $input): ?string
    {
        $phone = preg_replace('/[ ()-]/', '', trim($input));
        if (preg_match('/^09[0-9]{8}$/D', $phone)) {
            $phone = '+963'.substr($phone, 1);
        } elseif (preg_match('/^9639[0-9]{8}$/D', $phone)) {
            $phone = '+'.$phone;
        }

        return preg_match('/^\+9639[0-9]{8}$/D', $phone) ? $phone : null;
    }

    public function request(string $phone, string $purpose, ?int $userId = null): void
    {
        $key = 'library-otp:'.$purpose.':'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 3) || RateLimiter::tooManyAttempts($key.':cooldown', 1)) {
            return;
        }

        // Count nonexistent accounts too. The HTTP response is always generic.
        RateLimiter::hit($key, 900);
        RateLimiter::hit($key.':cooldown', 60);

        DB::transaction(function () use ($phone, $purpose, $userId) {
            $user = User::query()->where('phone', $phone)->where('role', UserRole::Customer->value)
                ->when($userId !== null, fn ($query) => $query->whereKey($userId))
                ->lockForUpdate()->first();

            if (! $user) {
                return;
            }

            $existing = PhoneOtpChallenge::where('user_id', $user->id)->where('purpose', $purpose)->lockForUpdate()->first();
            if ($existing && $existing->updated_at->gt(now()->subMinute())) {
                return;
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $nonce = Str::random(40);
            $challenge = PhoneOtpChallenge::updateOrCreate(
                ['user_id' => $user->id, 'purpose' => $purpose],
                ['phone' => $phone, 'nonce' => $nonce,
                    'code_hash' => $this->digest($user->id, $purpose, $phone, $nonce, $code),
                    'attempts' => 0, 'delivery_attempted_at' => null, 'expires_at' => now()->addMinutes(5)],
            );

            // The plaintext OTP exists only in the encrypted queue payload, not
            // the challenge DB table. It is never returned to the client.
            DB::afterCommit(function () use ($challenge, $nonce, $code) {
                try {
                    SendWhatsAppOtp::dispatch($challenge->id, $nonce, $code)->onConnection('database');
                } catch (Throwable $error) {
                    // Keep the public response identical even if inserting
                    // into the queue fails for a real account.
                    Log::warning('Could not queue library verification code.', ['exception' => $error::class]);
                }
            });
        });
    }

    public function consume(string $phone, string $purpose, string $code, Closure $onSuccess, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($phone, $purpose, $code, $onSuccess, $userId) {
            $user = User::query()->where('phone', $phone)->where('role', UserRole::Customer->value)
                ->when($userId !== null, fn ($query) => $query->whereKey($userId))
                ->lockForUpdate()->first();

            if (! $user) {
                return false;
            }

            $challenge = PhoneOtpChallenge::where('user_id', $user->id)->where('purpose', $purpose)->lockForUpdate()->first();
            if (! $challenge || $challenge->phone !== $phone || $challenge->expires_at->lte(now()) || $challenge->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! hash_equals($challenge->code_hash, $this->digest($user->id, $purpose, $phone, $challenge->nonce, $code))) {
                $challenge->increment('attempts');

                return false;
            }

            // Reset/consent and token invalidation are atomic with consuming OTP.
            $onSuccess($user);
            $challenge->delete();

            return true;
        });
    }

    private function digest(int $userId, string $purpose, string $phone, string $nonce, string $code): string
    {
        return hash_hmac('sha256', implode(':', [$userId, $purpose, $phone, $nonce, $code]), (string) config('app.key'));
    }
}
