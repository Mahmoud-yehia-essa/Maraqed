<?php

use App\Services\ScheduledNotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('notifications:dispatch-scheduled', function () {
    $count = ScheduledNotificationService::dispatchDueNotifications();
    $this->info("Dispatched {$count} due scheduled notification(s).");
})->purpose('Dispatch due scheduled push notifications');

Schedule::command('notifications:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping();
