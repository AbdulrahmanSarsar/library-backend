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
        $order = $event->order->loadMissing('user');
        $admins = User::admins()->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new NewOrderNotification($order));
        }
    }
}