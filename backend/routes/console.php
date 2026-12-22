<?php

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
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
        $last = Attendance::where('employee_id', $employeeId)->latest('at')->first();
        if (! in_array($last?->type, ['in', 'break_start', 'break_end'], true) || $last->at->gte($todayStart)) {
            continue; // checked out, or checked in today (still working)
        }

        $close = fn (string $type, string $note) => Attendance::create([
            'uuid' => (string) Str::uuid(),
            'employee_id' => $employeeId,
            'type' => $type,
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

// Delete selfie files after the retention window; the attendance record stays.
Schedule::call(function () {
    Attendance::whereNotNull('selfie_path')
        ->where('at', '<', now()->subDays(config('attendance.selfie_retention_days')))
        ->chunkById(200, function ($rows) {
            foreach ($rows as $a) {
                Storage::disk('local')->delete($a->selfie_path);
                $a->update(['selfie_path' => null]);
            }
        });
})->daily()->name('attendance:prune-selfies');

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
