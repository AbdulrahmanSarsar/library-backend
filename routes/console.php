<?php

use App\Models\PhoneOtpChallenge;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('books:send-return-reminders')->dailyAt('09:00')->withoutOverlapping();

// External translation is opt-in through the platform's own configured key.
Schedule::command('catalog:translate-missing')->everyThirtyMinutes()->withoutOverlapping()->when(fn () => filled(config('services.translation.key')));

Schedule::call(fn () => PhoneOtpChallenge::where('expires_at', '<=', now())->delete())->daily()->name('prune-library-otp-challenges')->withoutOverlapping();
