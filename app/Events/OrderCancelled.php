<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Bus\Dispatchable;
class OrderCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order)
    {
    }
}