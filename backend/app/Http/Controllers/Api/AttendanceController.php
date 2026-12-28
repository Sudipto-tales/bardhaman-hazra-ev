<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Attendance;
use App\Models\DailySummary;
use App\Models\Holiday;
use App\Tracking\DayAnalyzer;
use App\Tracking\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function store(Request $request)
    {
        $payload = json_decode((string) $request->input('data'), true);
        abort_unless(is_array($payload), 422, 'Field "data" must be a JSON object.');

        $employee = $request->user();

        if ($existing = Attendance::where('uuid', $payload['uuid'] ?? '')->where('employee_id', $employee->id)->first()) {
            return response()->json(['id' => $existing->id]); // retry
        }

        $data = Validator::make($payload, [
            'uuid' => ['required', 'uuid', 'unique:attendances,uuid'],
            'type' => ['required', 'in:in,out,break_start,break_end'],
            'break_type' => ['required_if:type,break_start', 'nullable', Rule::in(array_keys(config('attendance.break_types')))],
            'note' => ['nullable', 'string', 'max:255'],
            'at' => ['required', 'integer'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'is_mock' => ['nullable', 'boolean'],
            'location_at' => ['nullable', 'integer'],
            'clock_suspect' => ['nullable', 'boolean'],
        ])->validate();

        $ms = fn (int $v) => Carbon::createFromTimestampMs($v)->utc();
        $office = config('attendance.office');

        // Check in again after a check-out (2026-12-27): only with today's approved, unused request
        $slot = $employee->sessionAt($ms($data['at']), $data['type']);
        $approved = null;
        if ($slot['after_checkout']) {
            $request = $employee->checkinRequestFor($ms($data['at'])->tz(config('app.display_timezone'))->toDateString());
            $approved = $request?->status === 'approved' && $request->used_by_attendance_id === null ? $request : null;
            if (! $approved) {
                return response()->json([
                    'message' => $request?->status === 'rejected'
                        ? 'Your admin rejected checking in again today.'
                        : 'You already checked out today. Ask your admin first.',
                    'code' => 'checkin_needs_approval',
                ], 422);
            }
        }

        $attendance = $employee->attendances()->create([
            'uuid' => $data['uuid'],
            'type' => $data['type'],
            'session' => $slot['session'],
            'break_type' => $data['type'] === 'break_start' ? $data['break_type'] : null,
            'note' => $data['note'] ?? null,
            'at' => $ms($data['at']),
            'lat' => $data['lat'],
            'lng' => $data['lng'],
            'accuracy' => $data['accuracy'] ?? null,
            'is_mock' => (bool) ($data['is_mock'] ?? false),
            'location_at' => isset($data['location_at']) ? $ms($data['location_at']) : null,
            'clock_suspect' => (bool) ($data['clock_suspect'] ?? false)
                || $data['at'] > now()->addMinutes(5)->getTimestampMs(),
            'distance_from_office_m' => $office ? (int) round(DayAnalyzer::distance(
                ['lat' => $office['lat'], 'lng' => $office['lng']],
                ['lat' => (float) $data['lat'], 'lng' => (float) $data['lng']],
            )) : null,
        ]);

        $approved?->update(['used_by_attendance_id' => $attendance->id]);

        if ($attendance->is_mock) {
            $employee->raiseAlert('mock_location', 'Fake GPS at '.str_replace('_', ' ', $attendance->type),
                at: $attendance->at);   // event time, not upload time (offline phones upload late)
        }

        if ($attendance->type === 'in' && $attendance->session === 1) {   // late = the day's first check-in only
            $employee->resolveAlerts('not_checked_in');

            $tz = config('app.display_timezone');
            $local = $attendance->at->copy()->tz($tz);
            $dutyStart = Carbon::parse($local->toDateString().' '.$employee->duty_start, $tz);
            $late = (int) $dutyStart->diffInMinutes($attendance->at, false);   // negative = early
            $offDay = WorkCalendar::offRule($local, Holiday::all(), $employee->id) !== null;   // no duty hours: never late
            if (! $offDay && $late > config('attendance.late_grace_min')) {
                $employee->raiseAlert('late_check_in', "Checked in {$late} min late", at: $attendance->at, dedupeMinutes: Alert::PER_DAY);
            }
        }

        if ($attendance->clock_suspect) {
            $employee->raiseAlert('clock_changed', 'Phone clock changed (attendance time may be wrong)',
                at: $attendance->at, dedupeMinutes: Alert::PER_DAY);
        }

        return response()->json(['id' => $attendance->id], 201);
    }

    /**
     * App Attendance tab (2026-12-27): one month of this employee's days, the same summaries the admin
     * Daily page uses (AttendanceDay), plus km (daily_summaries) and visit count per day.
     * `month` = Y-m (company time zone), default this month. Times are epoch ms.
     */
    public function history(Request $request)
    {
        $tz = config('app.display_timezone');
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $first = Carbon::createFromFormat('Y-m-d', ($request->input('month') ?? now($tz)->format('Y-m')).'-01', $tz)->startOfDay();
        $from = $first->toDateString();
        $to = $first->copy()->endOfMonth()->toDateString();
        $employee = $request->user();

        $km = DailySummary::where('employee_id', $employee->id)->whereBetween('date', [$from, $to])
            ->pluck('distance_m', 'date')->mapWithKeys(fn ($m, $d) => [substr((string) $d, 0, 10) => round($m / 1000, 1)]);
        $visits = $employee->visits()
            ->where('started_at', '>=', $first->copy()->utc())->where('started_at', '<', $first->copy()->addMonth()->utc())
            ->get(['started_at', 'outcome', 'total_amount'])
            ->groupBy(fn ($v) => $v->started_at->copy()->tz($tz)->toDateString());

        $ms = fn ($t) => $t ? Carbon::instance($t)->getTimestampMs() : null;
        $counts = ['present' => 0, 'late' => 0, 'absent' => 0, 'half_day' => 0, 'off' => 0, 'leave' => 0];
        $days = [];
        foreach ($employee->attendanceDaysFor($from, $to) as $date => $day) {
            if ($day === null) {
                $days[] = ['date' => $date, 'status' => null];

                continue;
            }
            $status = $day['status'];
            match ($status) {
                'present', 'working', 'on_break', 'auto_checkout' => $counts['present']++,
                'half_day' => $counts['half_day']++,
                'absent' => $counts['absent']++,
                'off' => $counts['off']++,
                'leave' => $counts['leave']++,
                default => null,   // not_yet
            };
            if ($day['late_min'] !== null) {
                $counts['late']++;
            }
            $dayVisits = $visits->get($date, collect());
            $days[] = [
                'date' => $date,
                'status' => $status,
                'off_reason' => $day['off_reason'],
                'extra_day' => $day['off_reason'] !== null && $day['in'] !== null,   // worked on an off day
                'in' => $ms($day['in']),
                'out' => $ms($day['out']),
                'worked_min' => $day['worked_min'],
                'late_min' => $day['late_min'],
                'early_min' => $day['early_min'],
                'break_min' => $day['break_min'],
                'breaks' => array_map(fn ($b) => [
                    'type' => $b['type'], 'start' => $ms($b['start']), 'end' => $ms($b['end']), 'min' => $b['min'],
                ], $day['breaks']),
                'sessions' => array_map(fn ($x) => [
                    'no' => $x['no'], 'in' => $ms($x['in']), 'out' => $ms($x['out']), 'worked_min' => $x['worked_min'],
                ], $day['sessions']),
                'km' => $km[$date] ?? null,
                'visits' => $dayVisits->count(),
                'orders' => (float) $dayVisits->where('outcome', 'order')->sum('total_amount'),
            ];
        }

        return response()->json([
            'month' => $first->format('Y-m'),
            'today' => now($tz)->toDateString(),
            'duty_start' => substr((string) ($employee->duty_start ?? '09:00'), 0, 5),
            'duty_end' => substr((string) ($employee->duty_end ?? '19:00'), 0, 5),
            'counts' => $counts,
            'days' => $days,
        ]);
    }
}
