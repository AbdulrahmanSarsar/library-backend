<?php

namespace App\Listeners;

use App\Events\OrderCancelled;
use App\Notifications\OrderCancelledUserNotification;

class NotifyUserOfCancelledOrder
{
    public function handle(OrderCancelled $event): void
    {
        $event->order->user->notify(new OrderCancelledUserNotification($event->order));
    }
}
