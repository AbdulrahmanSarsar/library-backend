<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderCancelledNotification extends Notification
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
        return [
            'type' => 'order_cancelled',
            'order_id' => $this->order->id,
            'title_ar' => 'إلغاء طلب',
            'title_en' => 'Order Cancelled',
            'body_ar' => "قام {$this->order->user->name} بإلغاء الطلب {$this->order->code}",
            'body_en' => "{$this->order->user->name} cancelled order {$this->order->code}",
        ];
    }
}