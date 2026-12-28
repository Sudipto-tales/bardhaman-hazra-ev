<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Support\DisplayTime;
use App\Support\ListQuery;
use App\Support\TempPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * employees.html + employee-view.html (replaces Filament EmployeeResource). No delete: deactivate
 * (keeps history; purge after 12 months). Live status / attendance / app version columns come with 11–14.
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);
        $today = DisplayTime::now()->startOfDay();

        $query = Employee::query()->addSelect(['km_today' => DailySummary::select('distance_m')
            ->whereColumn('employee_id', 'employees.id')->whereDate('date', $today->toDateString())->limit(1)]);
        // Waiting "check in again" request today (2026-12-27): flag on the row/card + Requests filter
        $query->withExists(['checkinRequests as pending_request' => fn ($q) => $q->pendingToday()]);
        if ($request->query('request') === 'pending') {
            $query->whereHas('checkinRequests', fn ($q) => $q->pendingToday());
        }
        ListQuery::search($query, $request->query('q'), ['name', 'employee_code', 'phone']);
        if (in_array($request->query('active'), ['0', '1'], true)) {
            $query->where('is_active', $request->query('active') === '1');
        }
        $query->orderByDesc('is_active');
        ListQuery::sort($query, $request, ['name' => 'name', 'seen' => 'last_seen_at', 'battery' => 'last_battery'], 'name');

        return view('admin.employees.index', [
            'employees' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'stats' => [
                'active' => Employee::where('is_active', true)->count(),
                'seenToday' => Employee::where('is_active', true)->where('last_seen_at', '>=', $today->copy()->utc())->count(),
                'inactive' => Employee::where('is_active', false)->count(),
            ],
            'tempPassword' => TempPassword::make(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Employee::class);
        $data = $this->validated($request);
        $data['password'] = $request->validate(['password' => ['required', 'string', 'min:8', 'max:64']])['password'];

        $employee = Employee::create($data + ['color' => Employee::nextColor(), 'must_change_password' => true]);

        return redirect()->route('admin.employees.show', $employee)
            ->with('temp_password', [$employee->name, $employee->phone, $data['password']])
            ->with('toast', __('Employee created · share the temporary password'));
    }

    public function show(Request $request, Employee $employee): View
    {
        $this->authorize('view', $employee);

        $day = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('date'), DisplayTime::zone())->startOfDay(),
            DisplayTime::now()->startOfDay(), false);
        $range = [$day->copy()->utc(), $day->copy()->endOfDay()->utc()];

        $summary = DailySummary::where('employee_id', $employee->id)->whereDate('date', $day->toDateString())->first();
        $visits = $employee->visits()->with('customer')->whereBetween('submitted_at', $range)->get();

        $timeline = collect()
            ->concat($employee->attendances()->whereBetween('at', $range)->whereIn('type', ['in', 'out'])->get()->map(fn ($a) => [
                'at' => $a->at, 'class' => 'visit', 'icon' => $a->type === 'in' ? 'how_to_reg' : 'logout',
                'time' => DisplayTime::format($a->at, 'H:i'),
                'title' => ($a->type === 'in' ? 'Checked in' : 'Checked out').($a->session > 1 ? " · session {$a->session}" : ''),
                'sub' => $a->source === 'admin' ? 'Added by admin' : 'GPS recorded',
            ]))
            // Check in again requests (2026-12-27): asked, then approved / rejected
            ->concat($employee->checkinRequests()->with('decidedBy')->whereDate('date', $day->toDateString())->get()->flatMap(fn ($r) => array_filter([
                ['at' => $r->created_at, 'class' => 'stopped', 'icon' => 'front_hand', 'time' => DisplayTime::format($r->created_at, 'H:i'),
                    'title' => 'Asked to check in again', 'sub' => $r->reason],
                $r->decided_at ? ['at' => $r->decided_at, 'class' => $r->status === 'approved' ? 'visit' : 'stopped',
                    'icon' => $r->status === 'approved' ? 'check_circle' : 'cancel', 'time' => DisplayTime::format($r->decided_at, 'H:i'),
                    'title' => ($r->status === 'approved' ? 'Approved' : 'Rejected').' by '.($r->decidedBy?->name ?? 'admin'), 'sub' => $r->note ?: ''] : null,
            ])))
            ->concat($employee->stops()->whereBetween('start_at', $range)->get()->map(fn ($s) => [
                'at' => $s->start_at, 'class' => 'stopped', 'icon' => 'pause_circle',
                'time' => DisplayTime::format($s->start_at, 'H:i').' – '.DisplayTime::format($s->end_at, 'H:i'),
                'title' => 'Stopped · '.self::duration($s->duration_sec), 'sub' => $s->address ?: number_format($s->lat, 5).', '.number_format($s->lng, 5),
            ]))
            ->concat($visits->map(fn ($v) => [
                'at' => $v->submitted_at, 'class' => 'visit', 'icon' => 'storefront', 'time' => DisplayTime::format($v->submitted_at, 'H:i'),
                'title' => 'Visit · '.$v->customer?->name, 'sub' => config("admin.outcomes.{$v->outcome}.0", $v->outcome)
                    .($v->total_amount > 0 ? ' · ₹'.number_format((float) $v->total_amount).' · paid ₹'.number_format((float) $v->paid_amount) : ''),
            ]))
            ->sortBy(fn ($item) => Carbon::parse($item['at'])->getTimestamp())->values();

        return view('admin.employees.show', [
            'employee' => $employee,
            'day' => $day,
            'summary' => $summary,
            'visitsToday' => $visits->count(),
            'timeline' => $timeline,
            'visits' => $employee->visits()->with('customer')->latest('submitted_at')->paginate(ListQuery::perPage(), ['*'], 'vpage')->withQueryString(),
            'tokens' => $employee->tokens()->count(),
            'checkinRequest' => ($r = $employee->checkinRequestFor()) && $r->state() === 'pending' ? $r : null,
            'todayDay' => $employee->attendanceDay(DisplayTime::now()->toDateString()),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);
        $data = $this->validated($request, $employee);

        if ($request->hasFile('photo')) {
            $old = $employee->photo_path;
            $data['photo_path'] = $request->file('photo')->store('employees', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $employee->update($data);   // deactivating revokes the app token (Employee::booted)

        return back()->with('toast', __('Saved'));
    }

    /** "Reset password": new temporary password; the app is signed out (password change revokes tokens). */
    public function resetPassword(Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);
        $password = TempPassword::make();
        $employee->update(['password' => $password, 'must_change_password' => true]);

        return back()->with('temp_password', [$employee->name, $employee->phone, $password])
            ->with('toast', __('Password reset'))->with('toast_icon', 'lock_reset');
    }

    public function signOut(Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);
        $employee->revokeTokens('admin');

        return back()->with('toast', __('Signed out on the phone'))->with('toast_icon', 'logout');
    }

    public function setActive(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);
        $employee->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('toast', $employee->is_active ? __('Employee activated') : __('Employee deactivated'))
            ->with('toast_icon', $employee->is_active ? 'person_check' : 'person_off');
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^\+?[\d\s-]{10,15}$/', function (string $attribute, mixed $value, \Closure $fail) use ($employee) {
                // unique on the stored form (last 10 digits)
                if (Employee::where('phone', Employee::normalizePhone((string) $value))->when($employee, fn ($q) => $q->whereKeyNot($employee->id))->exists()) {
                    $fail(__('This phone number is already used by another employee.'));
                }
            }],
            'employee_code' => ['nullable', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employee)],
            'email' => ['nullable', 'email', 'max:255'],
            'duty_start' => ['required', 'date_format:H:i'],
            'duty_end' => ['required', 'date_format:H:i', 'after:duty_start'],
            'color' => ['nullable', Rule::in(Employee::COLORS)],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        unset($data['photo']);
        $data['is_active'] = $request->boolean('is_active');
        if (empty($data['color'])) {
            unset($data['color']);   // keep the current one / next in turn on create
        }

        return $data;
    }

    public static function duration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        return $h ? "{$h} h ".str_pad((string) $m, 2, '0', STR_PAD_LEFT).' m' : "{$m} min";
    }
}
