<?php

namespace App\Listeners;

use App\Events\OrderCancelled;
use App\Models\User;
use App\Notifications\OrderCancelledNotification;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfCancelledOrder
{
    public function handle(OrderCancelled $event): void
    {
        $admins = User::where('role', 'admin')->get();

        Notification::send($admins, new OrderCancelledNotification($event->order));
    }
}
