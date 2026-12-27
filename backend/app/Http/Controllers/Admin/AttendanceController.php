<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CheckinRequest;
use App\Models\Employee;
use App\Models\Holiday;
use App\Support\DisplayTime;
use App\Support\ListQuery;
use App\Tracking\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * attendance-daily.html + attendance-records.html (replaces the Filament AttendanceResource, 11.8).
 * Daily page: one row per employee for a date. All records: raw check-ins / outs. Add-record by hand.
 */
class AttendanceController extends Controller
{
    /** status => [label, badge kind] */
    public const STATUS = [
        'working' => ['Working', 'info'],
        'on_break' => ['On break', 'info'],
        'present' => ['Present', 'success'],
        'half_day' => ['Half day', 'warn'],
        'auto_checkout' => ['Auto check-out 12 AM', 'warn'],
        'absent' => ['Absent', 'alert'],
        'not_yet' => ['Not checked in', 'neutral'],
        'off' => ['Off', 'neutral'],
        'leave' => ['Leave', 'neutral'],
    ];

    public function daily(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $today = DisplayTime::now()->toDateString();
        $date = (string) $request->query('date', $today);
        $ok = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        abort_unless($ok && $date <= $today, 404);

        $days = Employee::attendanceDays($date, $date)
            ->map(fn (array $row) => ['employee' => $row['employee'], 'day' => $row['days'][$date]])
            ->filter(fn (array $row) => $row['day'] !== null)
            ->values();

        $summaries = $days->pluck('day');
        $companyOff = WorkCalendar::offReason(Carbon::parse($date, DisplayTime::zone()), Holiday::whereNull('employee_id')->get());

        return view('admin.attendance.daily', [
            'date' => $date,
            'today' => $today,
            'rows' => $days,
            'companyOff' => $companyOff,
            'canAdd' => auth()->user()->can('create', Attendance::class),
            'pendingRequests' => $date === $today ? CheckinRequest::pendingToday()->pluck('employee_id')->all() : [],
            'stats' => [
                'present' => $summaries->whereNotNull('in')->count(),
                'late' => $summaries->whereNotNull('late_min')->count(),
                'absent' => $summaries->where('status', 'absent')->count(),
                'auto' => $summaries->where('status', 'auto_checkout')->count(),
            ],
        ]);
    }

    public function records(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $query = Attendance::query()->with(['employee', 'createdBy']);

        $query->when($request->query('employee'), fn ($q, $id) => $q->where('employee_id', $id))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('source'), fn ($q, $s) => $q->where('source', $s));

        $today = DisplayTime::now()->startOfDay();
        [$from, $to] = match ($request->query('period')) {
            'today' => [$today, $today->copy()->endOfDay()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()->endOfDay()],
            '7d' => [$today->copy()->subDays(6), $today->copy()->endOfDay()],
            '30d' => [$today->copy()->subDays(29), $today->copy()->endOfDay()],
            default => [null, null],
        };
        if ($from) {
            $query->whereBetween('at', [$from->copy()->utc(), $to->copy()->utc()]);
        }

        ListQuery::sort($query, $request, ['when' => 'at'], '-when');

        return view('admin.attendance.records', [
            'records' => $query->paginate(ListQuery::perPage())->withQueryString(),
            'employees' => Employee::whereHas('attendances')->orderBy('name')->pluck('name', 'id'),
            'office' => config('attendance.office'),
        ]);
    }

    /** "Add record" on the Daily page: a by-hand check-in / check-out with a required note (audit trail). */
    public function addRecord(Request $request): RedirectResponse
    {
        $this->authorize('create', Attendance::class);

        $tz = DisplayTime::zone();
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date', 'before_or_equal:'.DisplayTime::now()->toDateString()],
            'type' => ['required', 'in:in,out'],
            'time' => ['required', 'date_format:H:i'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $employee = Employee::findOrFail($data['employee_id']);
        $at = Carbon::parse("{$data['date']} {$data['time']}", $tz)->utc();
        $employee->attendances()->create([
            'uuid' => (string) Str::uuid(),
            'type' => $data['type'],
            'session' => $employee->sessionAt($at, $data['type'])['session'],   // admin needs no request
            'at' => $at,
            'source' => 'admin',
            'note' => $data['note'],
            'created_by_user_id' => auth()->id(),
        ]);

        return redirect()->route('admin.attendance.daily', ['date' => $data['date']])->with('toast', 'Record added');
    }

    /** Flags for a day's records (reused by the Daily page details). */
    public static function flags(array $records): array
    {
        $office = config('attendance.office');

        return collect($records)->flatMap(fn (Attendance $a) => array_filter([
            $a->is_mock ? 'Fake GPS' : null,
            $a->clock_suspect ? 'Clock changed' : null,
            $office && $a->distance_from_office_m > $office['radius_m']
                ? ucfirst(str_replace('_', ' ', $a->type)).' '.round($a->distance_from_office_m / 1000, 1).' km from office' : null,
            $a->location_at && $a->at->diffInMinutes($a->location_at, true) > 10 ? 'Old GPS fix' : null,
            $a->source === 'admin' ? 'Added by admin' : null,
        ]))->unique()->values()->all();
    }
}
