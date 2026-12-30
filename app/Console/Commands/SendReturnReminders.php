<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendReturnReminders extends Command
{
    protected $signature = 'books:send-return-reminders';
    protected $description = 'Send daily return reminders for active borrows';

    public function handle(): int
    {
        $days = config('library.reminder_days', [3, 1, 0]);

        OrderItem::activeBorrows()
            ->where(function ($q) use ($days) {
                $q->whereIn(DB::raw('DATEDIFF(return_date, CURDATE())'), $days)
                  ->orWhere('return_date', '<', today());
            })
            ->where(function ($q) {//هي بتشتغل متل if وكمان بتشتغل من التحقق بقاعدة البيانات
                $q->whereNull('last_reminded_at')
                  ->orWhere('last_reminded_at', '<', today());
            })
            ->with(['order.user', 'book'])
            ->chunkById(200, function ($items) {
                foreach ($items as $item) {
                    $item->order->user->notify(new ReturnReminderNotification($item));
                    $item->update(['last_reminded_at' => today()]);
                }
            });

        $this->info('Return reminders sent successfully.');

        return self::SUCCESS;
    }
    //لايتم استدعاءه بايا كونترولر انما يتم استدعاءه مباشرة في راوت الكونسول 
}