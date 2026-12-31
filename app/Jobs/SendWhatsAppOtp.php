<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Models\PhoneOtpChallenge;
use App\Models\User;
use App\Services\PhoneOtpService;
use App\Services\YaSendClient;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendWhatsAppOtp implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 35;

    public function __construct(public int $challengeId, public string $nonce, public string $code) {}

    public function handle(YaSendClient $client): void
    {
        if (! $client->otpEnabled()) {
            return;
        }

        $challenge = PhoneOtpChallenge::find($this->challengeId);
        if (! $challenge || ! hash_equals($challenge->nonce, $this->nonce) || $challenge->expires_at->lte(now()) || $challenge->attempts >= PhoneOtpService::MAX_ATTEMPTS) {
            return;
        }

        $user = User::find($challenge->user_id);
        if (! $user || $user->role !== UserRole::Customer || $user->phone !== $challenge->phone) {
            return;
        }

        if ($challenge->purpose === PhoneOtpService::RESET) {
            $text = $user->locale === 'en'
                ? "Library password reset code: {$this->code}. Expires in 5 minutes. Do not share this code."
                : "رمز استرجاع كلمة مرور المكتبة: {$this->code}. صالح لمدة 5 دقائق. لا تشارك الرمز مع أحد.";
            $template = 'otp_password_reset';
        } elseif ($challenge->purpose === PhoneOtpService::WHATSAPP_CONSENT) {
            $text = $user->locale === 'en'
                ? "Library WhatsApp order updates verification code: {$this->code}. Expires in 5 minutes. Do not share it."
                : "رمز تفعيل إشعارات الطلبات من المكتبة عبر واتساب: {$this->code}. صالح لمدة 5 دقائق. لا تشارك الرمز.";
            $template = 'otp_whatsapp_consent';
        } else {
            return;
        }

        // Claim this exact nonce before the network request; even a manually
        // retried or duplicated queue job must not send this code twice.
        $claimed = PhoneOtpChallenge::whereKey($challenge->id)
            ->where('nonce', $this->nonce)
            ->whereNull('delivery_attempted_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', PhoneOtpService::MAX_ATTEMPTS)
            ->update(['delivery_attempted_at' => now()]);
        if ($claimed !== 1) {
            return;
        }

        if (! $client->send($challenge->phone, $text, $template)) {
            Log::warning('Library WhatsApp OTP delivery unconfirmed.');
        }
    }
}
