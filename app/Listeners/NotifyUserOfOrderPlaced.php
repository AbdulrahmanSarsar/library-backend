<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Notifications\OrderPlacedNotification;

class NotifyUserOfOrderPlaced
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing('user');

        if ($order->user) {
            $order->user->notify(new OrderPlacedNotification($order));
        }
    }
}
