<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Stop;
use App\Models\Visit;
use App\Tracking\DayAnalyzer;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SummarizeTracking extends Command
{
    protected $signature = 'tracker:summarize {--date= : Recompute this local date (Y-m-d) for all employees}';

    protected $description = 'Compute distance, stops and daily summaries from location points';

    private ?Collection $customers = null;

    public function handle(): void
    {
        if ($date = $this->option('date')) {
            // Per employee: each exists() uses the (employee_id, recorded_at) PK; a plain
            // whereBetween('recorded_at') across all employees would scan the whole table.
            $range = $this->dayRange($date);
            $count = 0;

            foreach (Employee::pluck('id') as $id) {
                if (Location::where('employee_id', $id)->whereBetween('recorded_at', $range)->exists()) {
                    $this->summarize($id, $date);
                    $count++;
                }
            }
            $this->info("Recomputed {$date} for {$count} employees");

            return;
        }

        $startedAt = now();
        $since = Carbon::createFromTimestamp(
            Cache::get('tracker:summarized_until', now()->subDay()->timestamp) - 60 // 1 min overlap: rows committed while the previous run was querying
        );

        $changed = Location::where('received_at', '>=', $since)
            ->selectRaw('employee_id, MIN(recorded_at) AS first_at, MAX(recorded_at) AS last_at')
            ->groupBy('employee_id')
            ->toBase()
            ->get();

        $tz = config('app.display_timezone');
        $days = []; // "employeeId|Y-m-d" => true

        foreach ($changed as $row) {
            $day = Carbon::parse($row->first_at, 'UTC')->tz($tz)->startOfDay();
            $lastDay = Carbon::parse($row->last_at, 'UTC')->tz($tz)->startOfDay();

            for (; $day->lte($lastDay); $day->addDay()) {
                $days[$row->employee_id.'|'.$day->toDateString()] = true;
            }
        }

        // Visit reports uploaded late (offline) rename stops of an already-summarized day → recompute it
        Visit::where('created_at', '>=', $since)->get(['employee_id', 'started_at'])
            ->each(function (Visit $visit) use (&$days, $tz) {
                $days[$visit->employee_id.'|'.$visit->started_at->copy()->tz($tz)->toDateString()] = true;
            });

        foreach (array_keys($days) as $key) {
            [$employeeId, $date] = explode('|', $key);
            $this->summarize((int) $employeeId, $date);
        }

        Cache::forever('tracker:summarized_until', $startedAt->timestamp);
        $this->info('Summarized '.count($days).' employee-days');
    }

    private function summarize(int $employeeId, string $date): void
    {
        $range = $this->dayRange($date);

        $points = Location::where('employee_id', $employeeId)
            ->whereBetween('recorded_at', $range)
            ->orderBy('recorded_at')
            ->toBase()
            ->get(['lat', 'lng', 'speed', 'is_mock', 'is_heartbeat', 'recorded_at'])
            ->map(fn ($p) => [
                'lat' => (float) $p->lat,
                'lng' => (float) $p->lng,
                'speed' => $p->speed === null ? null : (float) $p->speed,
                'is_mock' => (bool) $p->is_mock,
                'is_heartbeat' => (bool) $p->is_heartbeat,
                'ts' => strtotime($p->recorded_at.' UTC'),
            ])
            ->all();

        $cfg = config('tracker');
        $result = (new DayAnalyzer($cfg['max_speed_kmh'], $cfg['stop_radius_m'], $cfg['stop_min_minutes'] * 60))
            ->analyze($points);

        $at = fn (?int $ts) => $ts ? Carbon::createFromTimestamp($ts, 'UTC') : null;

        DB::transaction(function () use ($employeeId, $date, $range, $result, $at) {
            DailySummary::updateOrCreate(
                ['employee_id' => $employeeId, 'date' => $date],
                Arr::except($result, ['stops', 'first_ts', 'last_ts']) + [
                    'first_at' => $at($result['first_ts']),
                    'last_at' => $at($result['last_ts']),
                ],
            );

            // Replace the day's stops (new ids every run), keeping addresses already fetched for the same place
            $old = Stop::where('employee_id', $employeeId)->whereBetween('start_at', $range)->get();
            Stop::whereKey($old->modelKeys())->delete();

            // Visit reports of the day name their stops (Step 8)
            $visits = Visit::where('employee_id', $employeeId)
                ->whereBetween('started_at', [$range[0]->copy()->subHour(), $range[1]])
                ->get(['id', 'customer_id', 'started_at', 'submitted_at']);

            foreach ($result['stops'] as $s) {
                $previous = $old->first(fn ($o) => DayAnalyzer::distance(
                    ['lat' => (float) $o->lat, 'lng' => (float) $o->lng], $s) < 50);

                // A visit started or submitted during the stop (±5 min) → this stop is that visit
                $visit = $visits->first(function ($v) use ($s) {
                    foreach ([$v->started_at, $v->submitted_at] as $t) {
                        if ($t->timestamp >= $s['start_ts'] - 300 && $t->timestamp <= $s['end_ts'] + 300) {
                            return true;
                        }
                    }

                    return false;
                });

                $customer = $visit
                    ? (object) ['id' => $visit->customer_id]
                    : $this->customers()->first(fn ($c) => DayAnalyzer::distance(
                        ['lat' => (float) $c->lat, 'lng' => (float) $c->lng], $s) <= $c->radius_m);

                Stop::create([
                    'employee_id' => $employeeId,
                    'lat' => $s['lat'],
                    'lng' => $s['lng'],
                    'start_at' => $at($s['start_ts']),
                    'end_at' => $at($s['end_ts']),
                    'duration_sec' => $s['duration_sec'],
                    'customer_id' => $customer?->id,
                    'visit_id' => $visit?->id,
                    'address' => $visit ? null : $previous?->address, // visit stops get the store name from tracker:geocode
                ]);
            }
        });
    }

    /** Local day → [UTC start, UTC end] */
    private function dayRange(string $date): array
    {
        $start = Carbon::parse($date, config('app.display_timezone'))->startOfDay();

        return [$start->copy()->utc(), $start->copy()->endOfDay()->utc()];
    }

    private function customers(): Collection
    {
        return $this->customers ??= Customer::where('is_active', true)
            ->whereNotNull('lat')
            ->get(['id', 'lat', 'lng', 'radius_m']);
    }
}
