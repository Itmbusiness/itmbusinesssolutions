<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('compliance:send-reminders')->dailyAt('08:00')->timezone('Africa/Harare')->withoutOverlapping();
Schedule::command('inbox:sync-email')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('gtm:send-due')->hourly()->timezone('Africa/Harare')->withoutOverlapping();
