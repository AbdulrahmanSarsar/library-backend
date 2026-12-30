<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
// هاد الكلاس وظيفته الحارس الامني تبع الطلبات يعني
// في حال مستعير يحاول يفتخح تفاصيل ؤرابط مستعير تاني مابيقدر
// كمان في حال قرر ابلمستعير انو يغير حالة الطلب تبعه مارح يقدر
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    public function cancel(User $user, Order $order): Response
    {
        if ($order->user_id !== $user->id) {
            return Response::deny(__('messages.order_unauthorized'));
        }
        if ($order->status !== OrderStatus::Preparing) {
            return Response::deny(__('messages.order_cannot_be_cancelled'));
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the model.
     */
}
