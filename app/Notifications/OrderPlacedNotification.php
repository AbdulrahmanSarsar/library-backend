<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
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

        return $payload;
    }
}
