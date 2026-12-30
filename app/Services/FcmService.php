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

            // FCM يقبل القيم النصية فقط داخل data
            $stringData = array_map(fn ($value) => (string) $value, $data);

            $message = CloudMessage::withTarget('token', $token)
                ->withNotification(FirebaseNotification::create($title, $body))
                ->withData($stringData);

            $messaging->send($message);

            return true;
        } catch (Throwable $e) {
            Log::warning('FCM delivery failed.', ['exception' => $e::class]);

            return false;
        }
    }
}
