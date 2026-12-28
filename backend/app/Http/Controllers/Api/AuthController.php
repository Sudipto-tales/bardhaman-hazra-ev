<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],   // raw input, normalized below
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'fcm_token' => ['nullable', 'string', 'max:255'],
        ]);

        $employee = Employee::where('phone', Employee::normalizePhone($data['phone']))->first();

        if (! $employee || ! Hash::check($data['password'], $employee->password)) {
            throw ValidationException::withMessages(['phone' => 'Invalid phone or password.']);
        }

        if (! $employee->is_active) {
            throw ValidationException::withMessages(['phone' => 'Account disabled. Contact admin.']);
        }

        $employee->revokeTokens('other_phone'); // one device per employee: the old phone is told why

        if (! empty($data['fcm_token'])) {
            $employee->update(['fcm_token' => $data['fcm_token']]);
        }

        return [
            'token' => $employee->createToken($data['device_name'])->plainTextToken,
            'employee' => $this->profile($employee),
        ];
    }

    public function me(Request $request)
    {
        return ['employee' => $this->profile($request->user())];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function consent(Request $request)
    {
        $data = $request->validate([
            'version' => ['required', 'string', Rule::in([config('tracker.privacy_version')])],
        ]);
        $request->user()->update(['consent_version' => $data['version'], 'consented_at' => now()]);

        return response()->noContent();
    }

    public function fcmToken(Request $request)
    {
        $data = $request->validate(['fcm_token' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return response()->noContent();
    }

    /** First login / after admin reset. Allowed while the password-changed gate is closed. */
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $employee = $request->user();
        $deviceName = $employee->currentAccessToken()->name;

        // Password change revokes all tokens (Step 4 hook) → issue a fresh one for this device.
        $employee->update(['password' => $data['password'], 'must_change_password' => false]);

        return ['token' => $employee->createToken($deviceName)->plainTextToken];
    }

    private function profile(Employee $employee): array
    {
        return $employee->only(['id', 'name', 'phone', 'color', 'duty_start', 'duty_end']) + [
            'photo_url' => $employee->photo_path ? Storage::disk('public')->url($employee->photo_path) : null,
            'tracking' => config('tracker'),
            'consent_version' => $employee->consent_version,
            'must_change_password' => $employee->must_change_password,
            'visit_options' => config('visits'),
            'attendance' => Arr::only(config('attendance'), [
                'office', 'office_required', 'break_types', 'break_reminder_min', 'checkin_reminder_min',
            ])
                + ['timezone' => config('app.display_timezone')],   // the day ends at 12 midnight in this zone
            'attendance_today' => $employee->attendanceToday(),
            'privacy_version' => config('tracker.privacy_version'),
            'min_app_version' => (int) config('tracker.min_app_version'),
            'latest_app_version' => (int) config('tracker.latest_app_version'),   // optional update (2026-12-27)
            'apk_url' => config('tracker.apk_url'),
            'company' => config('company'),   // Step 18e: name + support phone
        ];
    }
}
