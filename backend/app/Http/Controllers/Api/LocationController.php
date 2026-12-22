<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LocationController extends Controller
{
    public function batch(Request $request)
    {
        $data = $request->validate([
            'points' => ['required', 'array', 'min:1', 'max:500'],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'points.*.accuracy' => ['required', 'numeric', 'min:0'],
            'points.*.speed' => ['nullable', 'numeric', 'min:0'],
            'points.*.bearing' => ['nullable', 'numeric', 'min:0', 'max:360'],
            'points.*.activity' => ['nullable', 'in:still,walking,vehicle,unknown'],
            'points.*.battery' => ['nullable', 'integer', 'between:0,100'],
            'points.*.is_mock' => ['nullable', 'boolean'],
            'points.*.is_heartbeat' => ['nullable', 'boolean'],
            'points.*.recorded_at' => ['required', 'integer'],
        ]);

        $employee = $request->user();
        $now = now();
        $minMs = $now->copy()->subDays(config('tracker.max_backlog_days'))->getTimestampMs();
        $maxMs = $now->copy()->addMinutes(5)->getTimestampMs();
        $maxAccuracy = config('tracker.max_accuracy_m');
        $maxHeartbeatAccuracy = config('tracker.max_heartbeat_accuracy_m');

        $rows = collect($data['points'])
            ->filter(fn ($p) => $p['accuracy'] <= (($p['is_heartbeat'] ?? false) ? $maxHeartbeatAccuracy : $maxAccuracy)
                && $p['recorded_at'] >= $minMs
                && $p['recorded_at'] <= $maxMs)
            ->sortBy('recorded_at')
            ->map(fn ($p) => [
                'employee_id' => $employee->id,
                'lat' => $p['lat'],
                'lng' => $p['lng'],
                'accuracy' => $p['accuracy'],
                'speed' => $p['speed'] ?? null,
                'bearing' => isset($p['bearing']) ? (int) round($p['bearing']) % 360 : null,
                'activity' => $p['activity'] ?? null,
                'battery' => $p['battery'] ?? null,
                'is_mock' => (bool) ($p['is_mock'] ?? false),
                'is_heartbeat' => (bool) ($p['is_heartbeat'] ?? false),
                'recorded_at' => Carbon::createFromTimestampMs($p['recorded_at'])->utc(),
                'received_at' => $now,
            ])
            ->values();

        $stored = $rows->isEmpty() ? 0 : Location::insertOrIgnore($rows->all());

        $last = $rows->last();

        if ($last && (! $employee->last_seen_at || $last['recorded_at']->gt($employee->last_seen_at))) {
            $employee->update([
                'last_lat' => $last['lat'],
                'last_lng' => $last['lng'],
                'last_bearing' => $last['bearing'],
                'last_speed' => $last['speed'],
                'last_battery' => $last['battery'],
                'last_seen_at' => $last['recorded_at'],
            ]);
        }

        if ($mock = $rows->firstWhere('is_mock', true)) {
            $employee->raiseAlert('mock_location', 'Fake GPS app detected', at: $mock['recorded_at']);
        }

        // Only a fresh point says anything about the battery now (an old backlog point doesn't)
        if ($last && $last['battery'] !== null && $last['battery'] < config('alerts.low_battery_pct')
            && $last['recorded_at']->gt($now->copy()->subMinutes(15))) {
            $employee->raiseAlert('low_battery', "Battery at {$last['battery']}%", at: $last['recorded_at']);
        }

        return [
            'received' => count($data['points']),
            'stored' => $stored,
            'server_time' => $now->getTimestampMs(),
            'tracking' => config('tracker'),
        ];
    }
}
