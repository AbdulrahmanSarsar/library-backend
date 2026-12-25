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
        $credentialsPath = config('services.firebase.credentials') ?: env('FIREBASE_CREDENTIALS');

        if (! $credentialsPath || ! file_exists(base_path($credentialsPath))) {
            Log::warning('FCM skipped: Firebase credentials file not found.', [
                'path' => $credentialsPath,
            ]);
            return false;
        }

        try {
            $messaging = (new Factory)
                ->withServiceAccount(base_path($credentialsPath))
                ->createMessaging();

            // FCM يقبل القيم النصية فقط داخل data
            $stringData = array_map(fn ($value) => (string) $value, $data);

            $message = CloudMessage::withTarget('token', $token)
                ->withNotification(FirebaseNotification::create($title, $body))
                ->withData($stringData);

            $messaging->send($message);

            return true;
        } catch (Throwable $e) {
            Log::error('FCM send failed: ' . $e->getMessage());
            return false;
        }
    }
}