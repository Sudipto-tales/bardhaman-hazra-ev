<?php

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The day ends at 12 midnight (Indian time, app.display_timezone). Anyone still checked in from an
// earlier day gets a check-out at 23:59:59 of that day. Every 15 min, so a missed cron run or a
// check-in uploaded late from an offline phone is still closed.
Artisan::command('attendance:auto-checkout', function () {
    $tz = config('app.display_timezone');
    $todayStart = now($tz)->startOfDay();
    $count = 0;

    foreach (Employee::pluck('id') as $employeeId) {
        // newestFirst: a check-out during a break (break_end + out, same second) counts as checked out,
        // else the closed day looks open and gets a second, wrong (auto) check-out
        $last = Attendance::where('employee_id', $employeeId)->newestFirst()->first();
        if (! in_array($last?->type, ['in', 'break_start', 'break_end'], true) || $last->at->gte($todayStart)) {
            continue; // checked out, or checked in today (still working)
        }

        $close = fn (string $type, string $note) => Attendance::create([
            'uuid' => (string) Str::uuid(),
            'employee_id' => $employeeId,
            'type' => $type,
            'session' => $last->session ?? 1,   // closes the open session (2026-12-27)
            'at' => $last->at->copy()->tz($tz)->endOfDay()->startOfSecond()->utc(),
            'source' => 'auto',
            'note' => $note,
        ]);
        if ($last->type === 'break_start') {
            $close('break_end', 'Break not ended by 12 midnight');
        }
        $close('out', 'No check-out by 12 midnight');
        $count++;
    }

    $this->info("{$count} automatic check-outs");
})->purpose('Close attendance days still open after 12 midnight');

Schedule::command('attendance:auto-checkout')->everyFifteenMinutes()->withoutOverlapping(10);

Schedule::command('model:prune')->daily()->withoutOverlapping(10);

// Time-based alerts (offline, no location, long stop, long break, not checked in). One digest per run.
Schedule::command('alerts:check')->everyFiveMinutes()->withoutOverlapping(10);
// Bell notifications are the only read state; prune after 30 days (12.2).
Schedule::call(fn () => DB::table('notifications')->where('created_at', '<', now()->subDays(30))->delete())
    ->daily()->name('notifications:prune');
Schedule::command('tracker:summarize')->everyFiveMinutes()->withoutOverlapping(10)
    ->thenPingIf(filled(config('services.healthchecks.summarize')), (string) config('services.healthchecks.summarize')); // dead-scheduler alert, see 17 §17.10 Monitoring
Schedule::command('tracker:geocode')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground(); // ~1 req/s Nominatim: don't delay alerts / auto check-out (11.7, 12.7)
Schedule::command('tracker:purge-employee')->daily()->withoutOverlapping(10);
