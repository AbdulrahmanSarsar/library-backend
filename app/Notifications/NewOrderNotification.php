<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order)//نحن رح نعرف انو الطلب هاد حيكون تحت مرموز له ب $this
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_order',
            'order_id' => $this->order->id,
            'title_ar' => 'طلب استعارة جديد',
            'title_en' => 'New Borrow Order',
            'body_ar' => "طلب جديد {$this->order->code} من {$this->order->user->name}",
            'body_en' => "New order {$this->order->code} from {$this->order->user->name}",
        ];
    }
}
//الليسنر هو يلي بنادي هاد