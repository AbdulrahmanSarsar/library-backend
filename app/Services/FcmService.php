<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;
use Throwable;

class FcmService
{
    public function send(string $token, string $title, string $body, array $data = []): bool
    {
        $credentialsPath = config('services.firebase.credentials');

        if (! $credentialsPath) {
            return false;
        }
        $path = str_starts_with($credentialsPath, DIRECTORY_SEPARATOR) ? $credentialsPath : base_path($credentialsPath);
        if (! is_file($path)) {
            Log::warning('FCM credentials file not found.');

            return false;
        }

        try {
            $messaging = (new Factory)
                ->withServiceAccount($path)
                ->createMessaging();

            $message = $this->buildMessage($token, $title, $body, $data);

            $messaging->send($message);

            return true;
        } catch (Throwable $e) {
            Log::warning('FCM delivery failed.', ['exception' => $e::class]);

            return false;
        }
    }

    public function buildMessage(string $token, string $title, string $body, array $data = []): CloudMessage
    {
        return CloudMessage::new()
            ->toToken($token)
            ->withNotification(FirebaseNotification::create($title, $body))
            ->withData(array_map(fn ($value) => (string) $value, $data));
    }
}
