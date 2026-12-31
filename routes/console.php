<?php

use App\Models\EmailOtpChallenge;
use App\Services\BabelClient;
use App\Services\EmailOtpService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('books:send-return-reminders')->dailyAt('09:00')->withoutOverlapping();

// External translation is opt-in through the platform's own configured key.
Schedule::command('catalog:translate-missing')->everyThirtyMinutes()->withoutOverlapping()->when(fn () => filled(config('services.translation.key')));

Schedule::command('model:prune', ['--model' => [EmailOtpChallenge::class]])->daily()->withoutOverlapping();

Artisan::command('library:integrations', function () {
    $credentials = config('services.firebase.credentials');
    $firebase = is_string($credentials) && $credentials !== ''
        && is_readable(str_starts_with($credentials, DIRECTORY_SEPARATOR) ? $credentials : base_path($credentials));
    $this->line('SMTP OTP: '.(app(EmailOtpService::class)->available() ? 'configured (delivery not tested)' : 'not enabled/ready'));
    $this->line('Babel Express: '.(app(BabelClient::class)->configured() ? 'configured (no shipment sent)' : 'not enabled/ready'));
    $this->line('Firebase: '.($firebase ? 'credentials readable (delivery not tested)' : 'not configured/readable'));
})->purpose('Report integration readiness without exposing credentials or sending messages');
