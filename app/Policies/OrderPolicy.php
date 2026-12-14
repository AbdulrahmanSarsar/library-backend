<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
//هاد الكلاس وظيفته الحارس الامني تبع الطلبات يعني 
//في حال مستعير يحاول يفتخح تفاصيل ؤرابط مستعير تاني مابيقدر 
//كمان في حال قرر ابلمستعير انو يغير حالة الطلب تبعه مارح يقدر
{
    /**
     * Determine whether the user can view any models.
     */
  /*  public function viewAny(User $user): bool
    {
        return false;
    }*/

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Order $order): bool
    {
         return $user->isAdmin() || $order->user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
  

    /**
     * Determine whether the user can update the model.
     */
    public function updateStatus(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    
}
