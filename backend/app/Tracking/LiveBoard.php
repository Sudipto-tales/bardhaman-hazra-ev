<?php

namespace App\Tracking;

use App\Models\Alert;
use App\Models\Attendance;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Stop;
use App\Models\Visit;

/** Step 14: every active employee's live status right now (live map poll + dashboard cards). 6 queries. */
final class LiveBoard
{
    /** @return array{at: string, employees: list<array>} */
    public static function now(): array
    {
        $tz = config('app.display_timezone');
        $now = now();
        $today = $now->copy()->tz($tz);
        $dayStart = $today->copy()->startOfDay()->utc();
        $cfg = config('tracker.map');

        $punches = Attendance::where('at', '>=', $dayStart)->orderBy('at')->orderBy('id')->get()->groupBy('employee_id');

        $stateTypes = collect(config('alerts.types'))->filter(fn ($t) => $t[2])->keys();
        $alerts = Alert::where(fn ($q) => $q->whereNull('resolved_at')->whereIn('type', $stateTypes))
            ->orWhere(fn ($q) => $q->where('type', 'mock_location')->where('occurred_at', '>=', $dayStart))
            ->orderBy('occurred_at')
            ->get(['employee_id', 'type', 'occurred_at'])
            ->groupBy('employee_id');

        $stops = Stop::where('start_at', '>=', $dayStart)->orderBy('start_at')->get()->keyBy('employee_id'); // keeps the latest
        $summaries = DailySummary::where('date', $today->toDateString())->get()->keyBy('employee_id');
        $visits = Visit::where('started_at', '>=', $dayStart)
            ->groupBy('employee_id')->selectRaw('employee_id, COUNT(*) AS n')->pluck('n', 'employee_id');

        $employees = Employee::where('is_active', true)->orderBy('name')->get()
            ->map(function (Employee $e) use ($punches, $alerts, $stops, $summaries, $visits, $dayStart, $now, $cfg, $tz) {
                $lastSeen = $e->last_seen_at?->gte($dayStart) ? $e->last_seen_at : null;

                // Stops are recomputed every 5 min (Step 6): "current" = still running at the last point, with lag
                $stop = $stops->get($e->id);
                $stop = $stop && $lastSeen && $stop->end_at->gte($lastSeen->copy()->subMinutes(10)) ? $stop : null;

                $summary = $summaries->get($e->id);

                $status = LiveStatus::of(
                    punch: $punches->get($e->id)?->last(),
                    lastSeen: $lastSeen,
                    speed: $e->last_speed,
                    alerts: $alerts->get($e->id, collect())->mapWithKeys(fn (Alert $a) => [$a->type => $a->occurred_at])->all(),
                    stop: $stop,
                    now: $now,
                    cfg: $cfg,
                    tz: $tz,
                );
                $show = $lastSeen && $status['status'] !== 'off_duty';   // off duty: list row only, no marker (privacy)

                return $status + [
                    'id' => $e->id,
                    'name' => $e->name,
                    'initials' => $e->initials(),
                    'color' => $e->avatarColor(),
                    'phone' => $e->phone,
                    'lat' => $show ? (float) $e->last_lat : null,
                    'lng' => $show ? (float) $e->last_lng : null,
                    'battery' => $e->last_battery,
                    'km' => round(($summary?->distance_m ?? 0) / 1000, 1),
                    'stops' => $summary?->stop_count ?? 0,
                    'visits' => (int) ($visits[$e->id] ?? 0),
                ];
            });

        return ['at' => $today->format('H:i'), 'employees' => $employees->values()->all()];
    }

    /** Demo colour class of a row: alert | moving | stopped | offline | offduty. */
    public static function kind(array $row): string
    {
        return $row['badge'] ? 'alert' : match ($row['status']) {
            'moving' => 'moving', 'stopped', 'waiting' => 'stopped', 'offline', 'no_location' => 'offline', default => 'offduty',
        };
    }
}
