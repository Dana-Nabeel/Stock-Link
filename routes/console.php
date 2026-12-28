<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// AC 7.13: until the job reaches an expired order, any action on it cancels it as well (AC 7.14).
Schedule::command('stocklink:expire-orders')->everyMinute()->withoutOverlapping();
