<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Mail\EmailOtpMail;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendEmailOtp implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public int $timeout = 20;

    public function __construct(
        public readonly int $challengeId,
        private readonly string $nonce,
        private readonly string $code,
        private readonly int $expiresAt,
    ) {}

    public function backoff(): array
    {
        return [15, 30];
    }

    public function retryUntil(): \DateTimeInterface
    {
        return Carbon::createFromTimestamp($this->expiresAt);
    }

    public function handle(EmailOtpService $otp): void
    {
        if (! $otp->configured()) {
            return;
        }

        $challenge = EmailOtpChallenge::find($this->challengeId);
        if ($challenge === null || ! hash_equals($challenge->nonce, $this->nonce)) {
            return;
        }

        $user = User::find($challenge->user_id);
        if ($user === null || $user->role !== UserRole::Customer || ! $otp->active($challenge, $user)) {
            return;
        }

        try {
            // Explicitly SMTP rather than the default/failover/log transport.
            Mail::mailer('smtp')->to($challenge->email)->send(
                new EmailOtpMail($this->code, $challenge->purpose, $user->locale === 'ar' ? 'ar' : 'en')
            );
            Cache::forget(EmailOtpService::DELIVERY_FAILURE_KEY);
        } catch (Throwable) {
            Cache::put(EmailOtpService::DELIVERY_FAILURE_KEY, true, 60);

            // Do not pass through SMTP exceptions: they may contain command transcripts,
            // recipients, credentials or message body including the code.
            throw new RuntimeException('Email OTP delivery failed.');
        }
    }
}
