<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $payload = [
            'type' => 'order_placed',
            'order_id' => $this->order->id,
            'title_ar' => 'تم إنشاء طلبك',
            'title_en' => 'Order Placed',
            'body_ar' => "تم إنشاء طلبك رقم #{$this->order->id} بنجاح.",
            'body_en' => "Your order #{$this->order->id} has been placed successfully.",
            'status' => $this->order->status->value,
        ];

        $token = $notifiable->routeNotificationForFcm();
        if ($token) {
            $isEn = ($notifiable->locale ?? 'ar') === 'en';
            app(FcmService::class)->send(
                $token,
                $isEn ? $payload['title_en'] : $payload['title_ar'],
                $isEn ? $payload['body_en'] : $payload['body_ar'],
                [
                    'type' => $payload['type'],
                    'order_id' => $payload['order_id'],
                ]
            );
        }

        return $payload;
    }
}