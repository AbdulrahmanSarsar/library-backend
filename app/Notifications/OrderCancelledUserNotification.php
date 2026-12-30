<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderCancelledUserNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $payload = [
            'type' => 'order_cancelled',
            'order_id' => $this->order->id,
            'book_id' => null,
            'title_ar' => 'تم إلغاء الطلب',
            'title_en' => 'Order Cancelled',
            'body_ar' => "تم إلغاء طلبك رقم {$this->order->code}",
            'body_en' => "Your order {$this->order->code} has been cancelled",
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