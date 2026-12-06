<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune')->daily()->withoutOverlapping(10);
Schedule::command('tracker:summarize')->everyFiveMinutes()->withoutOverlapping(10)
    ->thenPingIf(filled(config('services.healthchecks.summarize')), (string) config('services.healthchecks.summarize')); // dead-scheduler alert, see 17 §17.10 Monitoring
Schedule::command('tracker:geocode')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground(); // ~1 req/s Nominatim: don't delay alerts / auto check-out (11.7, 12.7)
Schedule::command('tracker:purge-employee')->daily()->withoutOverlapping(10);
