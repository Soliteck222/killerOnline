<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Background faction activity simulation (development-friendly schedule).
Schedule::command('game:simulate-faction-activity')
    ->everyMinute()
    ->withoutOverlapping();

// World events tick (lightweight scheduler).
Schedule::command('game:tick-world-events')
    ->everyFiveMinutes()
    ->withoutOverlapping();
