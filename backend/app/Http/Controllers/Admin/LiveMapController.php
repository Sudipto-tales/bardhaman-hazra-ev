<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Attendance;
use App\Models\Customer;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Stop;
use App\Models\Visit;
use App\Support\DisplayTime;
use App\Tracking\DayAnalyzer;
use App\Tracking\LiveStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * live-map.html (Step 14, Blade instead of the doc's Filament page). The page polls positions() every
 * tracker.map.poll_sec; the JSON endpoints replace the doc's Livewire #[Renderless] methods.
 * Access: ViewAny:LiveMap (roles page "Live map" row).
 */
class LiveMapController extends Controller
{
    private function authorizeMap(Request $request): void
    {
        abort_unless($request->user()->can('ViewAny:LiveMap'), 403);
    }

    public function index(Request $request): View
    {
        $this->authorizeMap($request);
        $office = config('attendance.office');

        return view('admin.live-map', ['cfg' => [
            'key' => config('services.google_maps.js_key') ?: null,
            'mapId' => config('services.google_maps.map_id') ?: 'DEMO_MAP_ID',
            'center' => $office ? ['lat' => $office['lat'], 'lng' => $office['lng']] : ['lat' => 22.0, 'lng' => 79.0],
            'zoom' => $office ? 12 : 5,
            'pollSec' => config('tracker.map.poll_sec'),
            'gapSec' => config('tracker.map.gap_min') * 60,
            'today' => DisplayTime::now()->toDateString(),
            'urls' => [
                'positions' => route('admin.live-map.positions'),
                'route' => route('admin.live-map.route', ['employee' => '__ID__']),
                'customers' => route('admin.live-map.customers'),
                'employee' => route('admin.employees.show', ['employee' => '__ID__']),
            ],
        ]]);
    }

    /** Everyone's current status (14.5). */
    public function positions(Request $request): JsonResponse
    {
        $this->authorizeMap($request);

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

        return response()->json(['at' => $today->format('H:i'), 'employees' => $employees->values()->all()]);
    }

    /** One employee's route for a local date: cleaned points, stops, visits, day totals (14.5 dayRoute). */
    public function dayRoute(Request $request, Employee $employee): JsonResponse
    {
        $this->authorizeMap($request);
        $date = (string) $request->query('date', DisplayTime::now()->toDateString());
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, 422);

        $tz = config('app.display_timezone');
        $from = Carbon::parse($date, $tz)->startOfDay()->utc();
        $to = $from->copy()->addDay();
        $hm = fn ($t) => $t->copy()->tz($tz)->format('H:i');

        $raw = Location::where('employee_id', $employee->id)
            ->where('recorded_at', '>=', $from)->where('recorded_at', '<', $to)
            ->orderBy('recorded_at')
            ->toBase()
            ->get(['lat', 'lng', 'accuracy', 'is_mock', 'is_heartbeat', 'recorded_at'])
            ->map(fn ($p) => [
                'lat' => (float) $p->lat,
                'lng' => (float) $p->lng,
                'accuracy' => (float) $p->accuracy,
                'is_mock' => (bool) $p->is_mock,
                'is_heartbeat' => (bool) $p->is_heartbeat,
                'ts' => strtotime($p->recorded_at.' UTC'),
            ])
            ->all();

        $points = (new DayAnalyzer(config('tracker.max_speed_kmh')))->clean($raw);   // same filter as distance (Step 6)

        $stops = Stop::where('employee_id', $employee->id)
            ->where('start_at', '>=', $from)->where('start_at', '<', $to)
            ->orderBy('start_at')->get();
        $longest = $stops->max('duration_sec');

        $visits = Visit::with('customer:id,name')->where('employee_id', $employee->id)
            ->where('started_at', '>=', $from)->where('started_at', '<', $to)
            ->orderBy('started_at')->get();

        $summary = DailySummary::where('employee_id', $employee->id)->where('date', $date)->first();

        return response()->json([
            'points' => array_map(fn ($p) => [$p['lat'], $p['lng'], $p['ts'], $p['accuracy'] ?? null], $points),
            'stops' => $stops->map(fn (Stop $s) => [
                'lat' => (float) $s->lat,
                'lng' => (float) $s->lng,
                'from' => $hm($s->start_at),
                'to' => $hm($s->end_at),
                'min' => intdiv($s->duration_sec, 60),
                'place' => $s->address,
                'longest' => $s->duration_sec === $longest,
            ])->all(),
            'visits' => $visits->map(fn (Visit $v) => [
                'lat' => (float) $v->lat,
                'lng' => (float) $v->lng,
                'store' => $v->customer?->name,
                'at' => $hm($v->submitted_at),
                'outcome' => $v->outcome,
            ])->all(),
            'summary' => [
                'km' => round(($summary?->distance_m ?? 0) / 1000, 1),
                'stops' => $stops->count(),
                'visits' => $visits->count(),
            ],
        ]);
    }

    /** Store pins (layer "Stores"). Loaded once. */
    public function customers(Request $request): JsonResponse
    {
        $this->authorizeMap($request);

        return response()->json(Customer::where('is_active', true)->whereNotNull('lat')
            ->get(['name', 'lat', 'lng'])
            ->map(fn (Customer $c) => [$c->name, (float) $c->lat, (float) $c->lng])
            ->all());
    }
}
