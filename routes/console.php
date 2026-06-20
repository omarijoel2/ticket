<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Fire every minute; the command itself only texts players whose
// first-play time of day matches the current minute (once per day).
Schedule::command('reminders:send-play')->everyMinute()->withoutOverlapping();
