<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Listing lifecycle automation. Times are evaluated in app.timezone
// (Asia/Dhaka), configured in config/app.php.
Schedule::command('listings:send-expiry-reminders')->dailyAt('09:00');
Schedule::command('listings:expire')->dailyAt('00:05');
Schedule::command('listings:archive-expired')->dailyAt('02:30');
Schedule::command('promotions:expire')->dailyAt('00:15');
Schedule::command('koifind:auto-cancel-overdue')->dailyAt('00:10');
