<?php

namespace App\Notifications;

use App\Models\OrderItem;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReturnReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public OrderItem $item)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $daysLeft = (int) now()->startOfDay()->diffInDays($this->item->return_date->startOfDay(), false);
        $bookTitle = $this->item->book?->title ?? '';
        $date = $this->item->return_date->toDateString();

        if ($daysLeft > 0) {
            $titleAr = "باقي {$daysLeft} أيام";
            $titleEn = "{$daysLeft} days left";
            $bodyAr = "موعد إرجاع «{$bookTitle}» يوم {$date}";
            $bodyEn = "Return «{$bookTitle}» by {$date}";
        } elseif ($daysLeft === 0) {
            $titleAr = 'اليوم آخر يوم للإرجاع';
            $titleEn = 'Due today';
            $bodyAr = "اليوم موعد إرجاع «{$bookTitle}»";
            $bodyEn = "«{$bookTitle}» is due today";
        } else {
            $overdueDays = abs($daysLeft);
            $titleAr = "تأخرت {$overdueDays} أيام";
            $titleEn = "{$overdueDays} days overdue";
            $bodyAr = "تأخر إرجاع «{$bookTitle}» (الموعد كان {$date})";
            $bodyEn = "«{$bookTitle}» was due on {$date}";
        }

        $payload = [
            'type' => 'return_reminder',
            'order_id' => $this->item->order_id,
            'book_id' => $this->item->book_id,
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
        ];

        $token = $notifiable->routeNotificationForFcm();
        if ($token) {
            $isEn = ($notifiable->locale ?? 'ar') === 'en';
            app(FcmService::class)->send(
                $token,
                $isEn ? $payload['title_en'] : $payload['title_ar'],
                $isEn ? $payload['body_en'] : $payload['body_ar'],
                [
                    'type' => $payload['type'],
                    'order_id' => $payload['order_id'],
                    'book_id' => $payload['book_id'],
                ]
            );
        }

        return $payload;
    }
}
//نناديله بقلب الكونسول