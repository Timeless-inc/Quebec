<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('db:backup')
    ->weeklyOn(0, '02:00')
    ->timezone(config('backup.timezone'))
    ->withoutOverlapping()
    ->when(fn () => config('backup.enabled'));
