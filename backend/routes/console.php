<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('telegram:remind --soon')->everyMinute();
Schedule::command('telegram:remind --digest')->dailyAt('08:30');
Schedule::command('telegram:remind')->dailyAt('18:00');
