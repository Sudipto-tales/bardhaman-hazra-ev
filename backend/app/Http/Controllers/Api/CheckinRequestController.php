<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckinRequest;
use App\Models\User;
use App\Notifications\AlertNotification;
use App\Support\DisplayTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/** "Check in again" after a check-out (2026-12-27): the phone asks, an admin decides on the employee page. */
class CheckinRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $employee = $request->user();
        $today = DisplayTime::now()->toDateString();

        if (! $employee->attendanceToday()['checked_out']) {
            return response()->json(['message' => 'You can ask only after checking out.', 'code' => 'not_checked_out'], 422);
        }
        if ($employee->checkinRequests()->whereDate('date', $today)->where('status', 'rejected')->exists()) {
            return response()->json(['message' => 'Your admin rejected checking in again today.', 'code' => 'rejected_today'], 422);
        }

        // Already waiting, or approved and not used yet → same request (retry / double tap)
        $open = $employee->checkinRequests()->whereDate('date', $today)->whereNull('used_by_attendance_id')
            ->whereIn('status', ['pending', 'approved'])->latest('id')->first();
        $req = $open ?? $employee->checkinRequests()->create(['date' => $today, 'reason' => $data['reason'], 'status' => 'pending']);

        if (! $open) {
            self::notifyStaff($req);
        }

        return response()->json(['request' => ['id' => $req->id, 'status' => $req->state(), 'note' => $req->note]], $open ? 200 : 201);
    }

    /** Bell row for every active staff member who can decide (Update:Attendance); opens the employee page. */
    private static function notifyStaff(CheckinRequest $req): void
    {
        $staff = User::where('is_active', true)->get()->filter(fn (User $u) => $u->can('Update:Attendance'));
        if ($staff->isEmpty()) {
            return;
        }

        Notification::send($staff, new AlertNotification([
            'title' => "{$req->employee->name} asked to check in again",
            'body' => $req->reason.' · '.DisplayTime::format($req->created_at, 'H:i'),
            'icon' => 'how_to_reg',
            'color' => 'warn',
            'url' => route('admin.employees.show', $req->employee_id),
        ]));
    }
}
