<?php

namespace App\Notifications\Channels;

use App\Services\FcmService;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $token = $notifiable->routeNotificationForFcm();
        if (! $token) {
            return;
        }

        $payload = $notification->toArray($notifiable);
        $language = $notifiable->locale === 'en' ? 'en' : 'ar';
        $data = array_intersect_key($payload, array_flip(['type', 'order_id', 'book_id', 'status']));

        app(FcmService::class)->send($token, $payload['title_'.$language], $payload['body_'.$language], array_filter($data, fn ($value) => $value !== null));
    }
}
