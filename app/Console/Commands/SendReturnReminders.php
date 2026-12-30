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
        $dates = collect(config('library.reminder_days', [3, 1, 0]))
            ->map(fn ($day) => today()->addDays((int) $day)->toDateString())->all();

        OrderItem::activeBorrows()
            ->where(function ($q) use ($dates) {
                $q->whereDate('return_date', '<', today());
                foreach ($dates as $date) {
                    $q->orWhereDate('return_date', $date);
                }
            })
            ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhereDate('last_reminded_at', '<', today()))
            ->chunkById(200, function ($items) {
                foreach ($items as $item) {
                    DB::transaction(function () use ($item) {
                        $item = OrderItem::activeBorrows()->lockForUpdate()->find($item->id);
                        if (! $item || $item->last_reminded_at?->isToday()) {
                            return;
                        }
                        $item->update(['last_reminded_at' => today()]);
                        DB::afterCommit(function () use ($item) {
                            $item->loadMissing('order.user', 'book');
                            $item->order->user?->notify(new ReturnReminderNotification($item));
                        });
                    });
                }
            });

        $this->info('Return reminders sent successfully.');

        return self::SUCCESS;
    }
}
