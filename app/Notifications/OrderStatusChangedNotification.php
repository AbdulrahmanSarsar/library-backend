<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderStatusChangedNotification extends Notification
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
        $statusAr = __('statuses.order.' . $this->order->status->value, [], 'ar');
        $statusEn = __('statuses.order.' . $this->order->status->value, [], 'en');

        $payload = [
            'type' => 'status_changed',
            'order_id' => $this->order->id,
            'book_id' => null,
            'title_ar' => 'تحديث حالة الطلب',
            'title_en' => 'Order Status Updated',
            'body_ar' => "طلبك {$this->order->code} أصبح: {$statusAr}",
            'body_en' => "Your order {$this->order->code} is now: {$statusEn}",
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
//نناديلو بقلب سيرفر اوردر