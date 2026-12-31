<?php

namespace App\Services;

use App\Jobs\SendEmailOtp;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EmailOtpService
{
    private const MAX_ATTEMPTS = 5;

    public const DELIVERY_FAILURE_KEY = 'email-otp:delivery-unavailable';

    /** OTP must use the explicit SMTP transport, never log/failover. */
    public function available(): bool
    {
        return $this->configured() && ! Cache::get(self::DELIVERY_FAILURE_KEY, false)
            && Schema::hasTable(config('queue.connections.database.table', 'jobs'));
    }

    public function configured(): bool
    {
        $smtp = config('mail.mailers.smtp');
        $queueConnection = config('queue.connections.database.connection');

        return config('email_otp.enabled') === true
            && filled(config('app.key'))
            && config('mail.driver') === null
            && ($smtp['transport'] ?? null) === 'smtp'
            // The Laravel MAIL_URL parser can override transport, host and TLS options.
            // Require the individually validated SMTP options rather than accepting a URL.
            && ! isset($smtp['url'])
            && in_array($smtp['scheme'] ?? null, [null, 'smtp', 'smtps'], true)
            && filled($smtp['host'] ?? null)
            && filled($smtp['username'] ?? null)
            && filled($smtp['password'] ?? null)
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false
            && ($smtp['require_tls'] ?? false) === true
            && config('queue.connections.database.driver') === 'database'
            && ($queueConnection === null || $queueConnection === config('database.default'));
    }

    /** Apply identical address throttles for every syntactically valid email, known or not. */
    public function allowRequest(string $purpose, string $email, ?int $userId = null): bool
    {
        $addressKey = $purpose.':address:'.$email;
        $hourly = RateLimiter::hit($this->limiterKey($addressKey.':hour'), 3600);
        $minute = RateLimiter::hit($this->limiterKey($addressKey.':minute'), 60);
        $accountHourly = $userId === null ? 0 : RateLimiter::hit(
            $this->limiterKey($purpose.':account:'.$userId.':hour'),
            3600
        );
        $accountMinute = $userId === null ? 0 : RateLimiter::hit(
            $this->limiterKey($purpose.':account:'.$userId.':minute'),
            60
        );

        return $hourly <= 5 && $minute <= 1 && $accountHourly <= 5 && $accountMinute <= 1;
    }

    /** For callers that already hold the user's DB row lock within a transaction. */
    public function issue(User $user, string $email, string $purpose): void
    {
        // Prevent a rare random collision from making the previous challenge's code
        // usable after a resend, even if the original code has not expired.
        $previous = EmailOtpChallenge::where('user_id', $user->id)
            ->where('purpose', $purpose)->lockForUpdate()->first();

        do {
            $code = sprintf('%06d', random_int(0, 999999));
        } while ($previous !== null && hash_equals(
            $previous->code_hash,
            $this->codeHash($previous->nonce, $purpose, $user->id, $previous->email, $code)
        ));

        $nonce = (string) Str::uuid();
        $expiresAt = now()->addMinutes(5);

        $challenge = EmailOtpChallenge::updateOrCreate([
            'user_id' => $user->id,
            'purpose' => $purpose,
        ], [
            'email' => $email,
            'nonce' => $nonce,
            'code_hash' => $this->codeHash($nonce, $purpose, $user->id, $email, $code),
            'password_fingerprint' => $this->passwordFingerprint($user),
            'attempts' => 0,
            'expires_at' => $expiresAt,
        ]);

        // Enqueue on the same database transaction: do not send synchronously or
        // leave an email job without its challenge if this transaction rolls back.
        SendEmailOtp::dispatch($challenge->id, $nonce, $code, $expiresAt->timestamp)
            ->onConnection('database')
            ->onQueue(config('email_otp.queue', 'default'))
            ->beforeCommit();
    }

    /** The caller must hold the user's DB row lock. Failed attempts are committed. */
    public function consume(User $user, string $email, string $purpose, string $code): bool
    {
        $challenge = EmailOtpChallenge::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->lockForUpdate()
            ->first();

        if ($challenge === null || ! $this->active($challenge, $user)) {
            return false;
        }

        $valid = hash_equals($challenge->email, $email)
            && hash_equals(
                $challenge->code_hash,
                $this->codeHash($challenge->nonce, $purpose, $user->id, $email, $code)
            );

        if ($valid) {
            $challenge->delete();

            return true;
        }

        $challenge->increment('attempts');

        return false;
    }

    public function active(EmailOtpChallenge $challenge, User $user): bool
    {
        if ($challenge->expires_at->lte(now())
            || $challenge->attempts >= self::MAX_ATTEMPTS
            || ! hash_equals($challenge->password_fingerprint, $this->passwordFingerprint($user))) {
            return false;
        }

        return $challenge->purpose !== EmailOtpChallenge::RESET
            || ($user->email_verified_at !== null && $user->email === $challenge->email);
    }

    private function passwordFingerprint(User $user): string
    {
        return $this->digest('password-fingerprint:'.$user->getAuthPassword());
    }

    private function codeHash(string $nonce, string $purpose, int $userId, string $email, string $code): string
    {
        return $this->digest(json_encode([$nonce, $purpose, $userId, $email, $code], JSON_THROW_ON_ERROR));
    }

    private function limiterKey(string $input): string
    {
        return 'email-otp:'.$this->digest('rate-limit:'.$input);
    }

    private function digest(string $input): string
    {
        return hash_hmac('sha256', $input, (string) config('app.key'));
    }
}
