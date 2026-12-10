<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reports:check-deadlines')->daily()->timezone('Europe/Riga');
Schedule::command('tasks:check-deadlines')->dailyAt('09:00')->timezone('Europe/Riga');
Schedule::command('digest:daily')->weekdays()->dailyAt('09:00')->timezone('Europe/Riga');
Schedule::command('gmail:watch')->dailyAt('04:00')->timezone('Europe/Riga');
Schedule::command('gmail:sync-recent')->everyTwoMinutes()->withoutOverlapping(10);

// Partner / colleague accruals: repeatable, so a daily run also picks up sites delivered mid-month
Schedule::command('partners:accrue')->dailyAt('02:15')->timezone('Europe/Riga')->when(fn () => config('features.partners'));
