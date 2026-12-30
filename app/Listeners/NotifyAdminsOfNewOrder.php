<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfNewOrder
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing('user'); // هون معنا الطلب وعم نجيب المستخدم صاحب هاد الطلب
        $admins = User::where('role', 'admin')->get(); // هون عم نجيب كل الادمنات الموجودين وابعتلن اشعار انو تم انشاءطلب جديد
        // من المستخدم احمد مثلا لهيك احتجت من الطلب جيب الاسم

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new NewOrderNotification($order));
        }
    }
}
