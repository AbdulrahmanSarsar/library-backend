<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class YaSendClient
{
    public function enabled(): bool
    {
        $base = config('services.yasend.base_url');
        $key = config('services.yasend.api_key');
        if (! config('services.yasend.enabled') || ! is_string($base) || ! is_string($key) || trim($key) === '') {
            return false;
        }

        $parts = parse_url($base);
        if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }

        return ($parts['scheme'] ?? null) === 'https' || (($parts['scheme'] ?? null) === 'http' && in_array($parts['host'], ['localhost', '127.0.0.1', '[::1]'], true));
    }

    public function otpEnabled(): bool
    {
        return $this->enabled() && (bool) config('services.yasend.otp_enabled') && filled(config('app.key'));
    }

    public function send(string $phone, string $text, ?string $templateKey = null): bool
    {
        if (! $this->enabled() || ! preg_match('/^\+9639[0-9]{8}$/D', $phone)) {
            return false;
        }

        if ($templateKey !== null && ! $this->otpEnabled()) {
            return false;
        }

        try {
            $response = Http::withHeaders(['X-Api-Key' => config('services.yasend.api_key')])
                ->acceptJson()
                ->asJson()
                ->withoutRedirecting()
                ->connectTimeout(4)
                ->timeout(25)
                ->post(rtrim(config('services.yasend.base_url'), '/').'/api/send-message', array_filter([
                    'to' => ltrim($phone, '+'),
                    'text' => $text,
                    'templateKey' => $templateKey,
                ], fn ($value) => $value !== null));

            // A successful request means YaSend accepted the send, not that the
            // handset received it. Never retry an ambiguous result automatically.
            return $response->successful()
                && $response->json('status') === 'sent'
                && is_string($response->json('id'))
                && $response->json('id') !== '';
        } catch (Throwable $error) {
            // The request and exception message can contain the OTP, number, or
            // credentials. Never write them to logs.
            Log::warning('YaSend request failed.', ['exception' => $error::class]);

            return false;
        }
    }
}
