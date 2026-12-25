<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class HeartbeatController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'at' => ['required', 'integer'],
            'gps_on' => ['required', 'boolean'],
            'permission' => ['required', 'in:granted,denied'],
            'precise' => ['required', 'boolean'],
            'tracking' => ['required', 'boolean'],
            'checked_in' => ['required', 'boolean'],
            'on_break' => ['required', 'boolean'],
            'battery' => ['nullable', 'integer', 'between:0,100'],
            'charging' => ['nullable', 'boolean'],
            'power_save' => ['nullable', 'boolean'],
            'battery_optimized' => ['nullable', 'boolean'],
            'pending_points' => ['nullable', 'integer', 'min:0'],
            'pending_visits' => ['nullable', 'integer', 'min:0'],
            'notifications' => ['nullable', 'boolean'],
            'device' => ['nullable', 'string', 'max:100'],
        ]);
        $data['app_version'] = substr((string) $request->header('X-App-Version'), 0, 20) ?: null;   // shared OkHttp client

        /** @var Employee $employee */
        $employee = $request->user();
        $employee->forceFill(['device_state' => $data, 'heartbeat_at' => now()]
            + (isset($data['battery']) ? ['last_battery' => $data['battery']] : []))->saveQuietly();   // newest battery for the live map

        $working = $data['checked_in'] && ! $data['on_break'];
        $permissionOk = $data['permission'] === 'granted' && $data['precise'];

        $this->toggle($employee, 'gps_off', $working && ! $data['gps_on'], 'Location turned off on the phone');

        $this->toggle($employee, 'permission_removed', $working && $data['gps_on'] && ! $permissionOk,
            $data['permission'] === 'denied' ? 'Location permission denied' : 'Location set to "Approximate" (needs "Precise")');

        $this->toggle($employee, 'tracking_stopped', $working && $data['gps_on'] && $permissionOk && ! $data['tracking'],
            'Tracking is not running on the phone (closed by the phone or the employee)');

        if (isset($data['battery']) && $data['battery'] < config('alerts.low_battery_pct') && ! ($data['charging'] ?? false)) {
            $employee->raiseAlert('low_battery', "Battery at {$data['battery']}%");
        }

        return response()->noContent();
    }

    private function toggle(Employee $employee, string $type, bool $on, string $message): void
    {
        $on ? $employee->raiseAlert($type, $message, dedupeMinutes: 10) : $employee->resolveAlerts($type);
    }
}
