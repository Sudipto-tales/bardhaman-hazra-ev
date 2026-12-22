<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Tracking\DayAnalyzer;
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

        $data = Validator::make($payload + ['selfie' => $request->file('selfie')], [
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
            'selfie' => [
                Rule::requiredIf(($payload['type'] ?? null) === 'in'
                    || (($payload['type'] ?? null) === 'out' && config('attendance.selfie_on_checkout'))),
                'nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120',
            ],
        ])->validate();

        $ms = fn (int $v) => Carbon::createFromTimestampMs($v)->utc();
        $office = config('attendance.office');

        $attendance = $employee->attendances()->create([
            'uuid' => $data['uuid'],
            'type' => $data['type'],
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
            // Private disk: storage/app/private, never web-reachable (11.8 serves it to staff)
            'selfie_path' => isset($data['selfie'])
                ? $data['selfie']->store('attendance/'.now()->format('Y/m'), 'local')
                : null,
        ]);

        if ($attendance->is_mock) {
            $employee->raiseAlert('mock_location', 'Fake GPS at '.str_replace('_', ' ', $attendance->type),
                at: $attendance->at);   // event time, not upload time (offline phones upload late)
        }

        return response()->json(['id' => $attendance->id], 201);
    }
}
