<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\Employee;
use App\Models\Holiday;
use App\Tracking\AlertNotifier;
use App\Tracking\WorkCalendar;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CheckAlerts extends Command
{
    protected $signature = 'alerts:check';

    protected $description = 'Raise / resolve alerts that need time to pass: offline, no location, long stop, long break, not checked in';

    public function handle(): int
    {
        $cfg = config('alerts');
        $tz = config('app.display_timezone');
        $now = now();
        $local = $now->copy()->tz($tz);
        $holidays = Holiday::all();
        $longAgo = $now->copy()->subYear();

        // One bell notification per staff member for everything this run raises
        AlertNotifier::digest(fn () => Employee::where('is_active', true)->each(function (Employee $e) use ($cfg, $tz, $now, $local, $holidays, $longAgo) {
            $offDay = WorkCalendar::offRule($local, $holidays, $e->id) !== null;   // holiday, weekly off or leave
            $last = $e->attendances()->where('at', '>=', $local->copy()->startOfDay()->utc())
                ->latest('at')->latest('id')->first();
            $working = in_array($last?->type, ['in', 'break_end'], true);
            $onBreak = $last?->type === 'break_start';
            $state = $e->device_state ?? [];

            $toggle = function (string $type, bool $on, string $message, array $data = []) use ($e) {
                $on ? $e->raiseAlert($type, $message, $data, dedupeMinutes: 10) : $e->resolveAlerts($type);
            };

            // Not checked in: working day, from duty start + N min until duty end, nothing recorded today.
            // Outside that window it is resolved, so someone absent all day doesn't block tomorrow's alert.
            $dutyStart = Carbon::parse($local->toDateString().' '.$e->duty_start, $tz);
            $dutyEnd = Carbon::parse($local->toDateString().' '.$e->duty_end, $tz);
            if (! $last && ! $offDay && $now->between($dutyStart->copy()->addMinutes($cfg['not_checked_in_after_min']), $dutyEnd)) {
                $e->raiseAlert('not_checked_in', 'Not checked in · duty started '.$dutyStart->format('H:i'), dedupeMinutes: Alert::PER_DAY);
            } else {
                $e->resolveAlerts('not_checked_in');
            }

            // Long break (no limit for the employee; the manager is told)
            $breakMin = $onBreak ? (int) $last->at->diffInMinutes($now, true) : 0;
            $toggle('long_break', $breakMin >= $cfg['long_break_min'],
                "On break for {$breakMin} min (".(config('attendance.break_types')[$last?->break_type ?? ''] ?? 'break').')');

            // Offline: working, and the phone hasn't called the API for a while
            $contactMin = (int) ($e->last_contact_at ?? $longAgo)->diffInMinutes($now, true);
            $offline = $working && $contactMin >= $cfg['offline_after_min'];
            $toggle('offline', $offline, "No contact for {$contactMin} min (no internet, phone off, or app killed)");

            // No location: phone in contact, GPS on, nothing waiting, but no new point since check-in / break end
            $sinceMin = $working ? (int) $last->at->diffInMinutes($now, true) : 0;
            $pointMin = min((int) ($e->last_seen_at ?? $longAgo)->diffInMinutes($now, true), $sinceMin);
            $toggle('no_location', $working && ! $offline && ($state['gps_on'] ?? true)
                && ($state['pending_points'] ?? 0) === 0 && $pointMin >= $cfg['no_location_after_min'],
                "No location for {$pointMin} min (weak GPS indoors, or tracking blocked by the phone)");

            // Phone-reported problems don't matter while not working (tracking is off on purpose)
            if (! $working) {
                foreach (['gps_off', 'permission_removed', 'tracking_stopped'] as $type) {
                    $e->resolveAlerts($type);
                }
            }

            // Long stop at a place that isn't a customer (Step 6 stops, recomputed every 5 min)
            $stop = $working
                ? $e->stops()->where('end_at', '>=', $now->copy()->subMinutes(15))->latest('start_at')->first()
                : null;
            $stopMin = intdiv($stop?->duration_sec ?? 0, 60);
            $toggle('long_stop', $stopMin >= $cfg['long_stop_min'] && ! $stop?->customer_id,
                "Stopped {$stopMin} min at ".($stop?->address ?? 'an unknown place'),
                $stop ? ['lat' => (float) $stop->lat, 'lng' => (float) $stop->lng] : []);
        }));

        return self::SUCCESS;
    }
}
