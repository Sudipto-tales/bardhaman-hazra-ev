<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use App\Support\DisplayTime;
use App\Tracking\AlertNotifier;
use App\Tracking\AttendanceDay;
use App\Tracking\WorkCalendar;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens;

    protected $hidden = ['password', 'fcm_token'];

    /** Same as the DB default, so a freshly created model has it without refresh(). */
    protected $attributes = ['must_change_password' => false];

    /** Identity colours (design/02-foundations §4.2). */
    public const COLORS = ['#2563EB', '#DB2777', '#0E7490', '#4338CA', '#A21CAF', '#78350F'];

    protected static function booted(): void
    {
        static::saving(function (Employee $employee) {
            if ($employee->isDirty('is_active')) {
                $employee->deactivated_at = $employee->is_active ? null : now();
            }
        });

        // Password changed or account disabled by admin → phone is logged out on next request.
        static::updated(function (Employee $employee) {
            if ($employee->wasChanged('is_active') && ! $employee->is_active) {
                $employee->revokeTokens('account_off');
            } elseif ($employee->wasChanged('password')) {
                $employee->revokeTokens($employee->must_change_password ? 'password_reset' : 'password_changed');
            }
        });
    }

    /**
     * Sign this employee's phone out, keeping why (app "Signed out" screen): the 401 for an old token
     * says account_off | password_reset | password_changed | admin | other_phone.
     */
    public function revokeTokens(string $reason): void
    {
        $ids = $this->tokens()->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('employee_signouts')->where('created_at', '<', now()->subDays(30))->delete();
            DB::table('employee_signouts')->insertOrIgnore($ids->map(fn ($id) => [
                'token_id' => $id, 'employee_id' => $this->id, 'reason' => $reason, 'created_at' => now(),
            ])->all());
        }
        $this->tokens()->delete();
    }

    /** Reason a token id was revoked (null = never signed out by us, e.g. a made-up token). */
    public static function signOutReason(?string $bearer): ?string
    {
        $id = $bearer && str_contains($bearer, '|') ? (int) strtok($bearer, '|') : 0;

        return $id > 0 ? DB::table('employee_signouts')->where('token_id', $id)->value('reason') : null;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
            'consented_at' => 'datetime',
            'must_change_password' => 'boolean',
            'deactivated_at' => 'datetime',
            'device_state' => 'array',
            'heartbeat_at' => 'datetime',
            'last_contact_at' => 'datetime',
        ];
    }

    /** Admin avatar (same partial as staff): initials on the identity colour */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?';
    }

    public function avatarColor(): string
    {
        return $this->color ?: self::COLORS[0];
    }

    /** Next identity colour in turn (new employees without a chosen colour) */
    public static function nextColor(): string
    {
        return self::COLORS[self::count() % count(self::COLORS)];
    }

    /** Phone normalizer: digits only, last 10 ("+91 98300-12345" → "9830012345"). Same mutator on Customer and CustomerContact; login normalizes input with it too (Step 4). */
    public static function normalizePhone(?string $phone): ?string
    {
        return $phone === null ? null : substr(preg_replace('/\D/', '', $phone), -10);
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn ($v) => self::normalizePhone($v));
    }

    /**
     * $at = when it happened on the phone (offline uploads arrive late); default now.
     * $key (e.g. "visit:123"): once ever per key (Step 5). Without: once per type in the dedupe window around $at —
     * ±$dedupeMinutes, or with Alert::PER_DAY the calendar day of $at in IST.
     * State alerts: also skipped while one of the same type is still active (unresolved).
     */
    public function raiseAlert(string $type, string $message, array $data = [], ?\DateTimeInterface $at = null,
        ?string $key = null, int $dedupeMinutes = 60): ?Alert
    {
        [, $severity, $isState] = config("alerts.types.$type", [$type, 'warning', false]);
        $at = Carbon::instance($at ?? now())->utc();

        if ($dedupeMinutes === Alert::PER_DAY) {
            $from = $at->copy()->tz(config('app.display_timezone'))->startOfDay()->utc();
            $to = $from->copy()->addDay();
        } else {
            [$from, $to] = [$at->copy()->subMinutes($dedupeMinutes), $at->copy()->addMinutes($dedupeMinutes)];
        }

        $exists = $this->alerts()->where('type', $type)
            ->where(fn ($q) => $q
                ->when($key,
                    fn ($q) => $q->where('data->key', $key),
                    fn ($q) => $q->where('occurred_at', '>=', $from)->where('occurred_at', '<', $to))
                ->when($isState, fn ($q) => $q->orWhereNull('resolved_at')))
            ->exists();

        if ($exists) {
            return null;
        }

        $alert = $this->alerts()->create([
            'type' => $type,
            'severity' => $severity,
            'message' => $message,
            'data' => ($key ? ['key' => $key] : []) + $data ?: null,
            'occurred_at' => $at,
        ]);

        AlertNotifier::send($alert);

        return $alert;
    }

    /** Condition cleared → close the active state alert(s) of this type. */
    public function resolveAlerts(string $type): void
    {
        $this->alerts()->where('type', $type)->whereNull('resolved_at')->update(['resolved_at' => now()]);
    }

    /** "GPS on · Location allowed · 54% · Battery saver · v1.0.0 · Xiaomi Redmi Note 12" */
    public function phoneSummary(): ?string
    {
        $s = $this->device_state;
        if (! $s) {
            return null;
        }

        return collect([
            $s['gps_on'] ? 'GPS on' : 'GPS OFF',
            ['granted' => 'Location allowed', 'denied' => 'Permission denied'][$s['permission']] ?? null,
            $s['precise'] ? null : 'Approximate',
            isset($s['battery']) ? $s['battery'].'%'.(($s['charging'] ?? false) ? ' charging' : '') : null,
            ($s['power_save'] ?? false) ? 'Battery saver' : null,
            ($s['battery_optimized'] ?? false) ? 'Battery optimisation ON' : null,
            ($s['notifications'] ?? true) ? null : 'Notifications off',
            ($s['pending_points'] ?? 0) ? $s['pending_points'].' points waiting' : null,
            isset($s['app_version']) ? 'v'.$s['app_version'] : null,
            $s['device'] ?? null,
        ])->filter()->join(' · ');
    }

    public function locations()
    {
        return $this->hasMany(Location::class);
    }

    public function stops()
    {
        return $this->hasMany(Stop::class);
    }

    public function dailySummaries()
    {
        return $this->hasMany(DailySummary::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function checkinRequests()
    {
        return $this->hasMany(CheckinRequest::class);
    }

    /** The latest "check in again" request for a local day (default today). */
    public function checkinRequestFor(?string $date = null): ?CheckinRequest
    {
        return $this->checkinRequests()->whereDate('date', $date ?? DisplayTime::now()->toDateString())->latest('id')->first();
    }

    /** AttendanceDay summary of one local day (Y-m-d) for this employee: status, sessions, worked time. */
    public function attendanceDay(string $date): array
    {
        $tz = config('app.display_timezone');
        $start = Carbon::parse($date, $tz)->startOfDay();
        $records = $this->attendances()->where('at', '>=', $start->copy()->utc())->where('at', '<', $start->copy()->addDay()->utc())->get();
        $rule = WorkCalendar::offRule($start, Holiday::all(), $this->id);

        return AttendanceDay::summarize($this->duty_start ?? "09:00", $this->duty_end ?? "19:00", $records, $date, $tz, now(), config("attendance"),   // fresh model: DB defaults not loaded
            $rule?->reason, WorkCalendar::isLeave($rule));
    }

    /**
     * The session a new record at $at belongs to (2026-12-27): records of that local day before it, oldest first.
     * A check-in after a check-out opens the next session; everything else stays in the current one.
     *
     * @return array{session: int, after_checkout: bool}
     */
    public function sessionAt(Carbon $at, string $type): array
    {
        $local = $at->copy()->tz(DisplayTime::zone());
        $prior = $this->attendances()
            ->where('at', '>=', $local->copy()->startOfDay()->utc())->where('at', '<=', $at->copy()->utc())
            ->oldestFirst()->get(['type', 'session']);
        $current = (int) ($prior->max('session') ?: 1);
        $afterCheckout = $prior->last()?->type === 'out';

        return [
            'session' => $type === 'in' && $afterCheckout ? $current + 1 : $current,
            'after_checkout' => $type === 'in' && $afterCheckout,
        ];
    }

    /**
     * Restores "checked in" / "on break" after login on a new phone or reinstall (11.10);
     * off_reason + date for the Home card and the check-in reminder.
     */
    public function attendanceToday(): array
    {
        $now = now(config('app.display_timezone'));
        $today = $this->attendances()->where('at', '>=', $now->copy()->startOfDay()->utc());

        $last = (clone $today)->newestFirst()->first(['type', 'at', 'break_type']);
        $checkedIn = in_array($last?->type, ['in', 'break_start', 'break_end'], true);
        $onBreak = $last?->type === 'break_start';
        $checkedOut = $last?->type === 'out';
        $request = $this->checkinRequestFor($now->toDateString());
        $day = $checkedOut ? $this->attendanceDay($now->toDateString()) : null;

        return [
            // Checked out today (2026-12-27): checking in again needs an approved request (CheckinRequest)
            'checked_out' => $checkedOut,
            'checked_out_at' => $checkedOut ? $last->at->getTimestampMs() : null,
            'worked_min' => $day['worked_min'] ?? null,
            'session' => (int) ((clone $today)->max('session') ?: 1),
            'request' => $request ? ['id' => $request->id, 'status' => $request->state(), 'note' => $request->note] : null,
            'date' => $now->toDateString(),
            'checked_in' => $checkedIn,
            'since' => $checkedIn ? (clone $today)->where('type', 'in')->latest('at')->first(['at'])?->at->getTimestampMs() : null,
            'on_break_since' => $onBreak ? $last->at->getTimestampMs() : null,
            'break_type' => $onBreak ? $last->break_type : null,
            'off_reason' => WorkCalendar::offReason($now, Holiday::all(), $this->id), // "Diwali", a leave reason, or null
        ];
    }

    /**
     * AttendanceDay summaries for local dates $from … $to (Y-m-d), one query for all employees.
     * A day belongs to an employee from the day they were added until the day they were deactivated (Step 7
     * `deactivated_at`); other days and future days → null (blank, not Absent). Same answer for any range.
     *
     * @return Collection<int, array{employee: Employee, days: array<string, ?array>}> keyed by employee id, sorted by name
     */
    public static function attendanceDays(string $from, string $to): Collection
    {
        $tz = config('app.display_timezone');
        $start = Carbon::parse($from, $tz)->startOfDay();
        $end = Carbon::parse($to, $tz)->addDay()->startOfDay();
        $now = now();
        $today = $now->copy()->tz($tz)->toDateString();
        $holidays = Holiday::whereNull('employee_id')->orWhereBetween('date', [$from, $to])->get();   // company rules + leave in range

        $records = Attendance::where('at', '>=', $start->copy()->utc())->where('at', '<', $end->copy()->utc())
            ->orderBy('at')->orderBy('id')->get()
            ->groupBy(fn (Attendance $a) => $a->employee_id.'|'.$a->at->copy()->tz($tz)->toDateString());

        return static::where('is_active', true)->orWhere('deactivated_at', '>=', $start->copy()->utc())->orderBy('name')->get()
            ->mapWithKeys(fn (Employee $e) => [$e->id => ['employee' => $e, 'days' => $e->daysBetween($start, $end, $holidays, $records)]]);
    }

    /**
     * This employee's AttendanceDay summaries for local dates $from … $to (Y-m-d): same rules as
     * attendanceDays() (null before joining, after leaving, and in the future). App Attendance tab.
     *
     * @return array<string, ?array>
     */
    public function attendanceDaysFor(string $from, string $to): array
    {
        $tz = config('app.display_timezone');
        $start = Carbon::parse($from, $tz)->startOfDay();
        $end = Carbon::parse($to, $tz)->addDay()->startOfDay();
        $holidays = Holiday::whereNull('employee_id')->orWhere('employee_id', $this->id)->get();   // company rules (annual = any year) + own leave
        $records = $this->attendances()->where('at', '>=', $start->copy()->utc())->where('at', '<', $end->copy()->utc())
            ->orderBy('at')->orderBy('id')->get()
            ->groupBy(fn (Attendance $a) => $a->employee_id.'|'.$a->at->copy()->tz($tz)->toDateString());

        return $this->daysBetween($start, $end, $holidays, $records);
    }

    /** One AttendanceDay per local day in [$start, $end); $records grouped by "employee_id|Y-m-d". */
    private function daysBetween(Carbon $start, Carbon $end, Collection $holidays, Collection $records): array
    {
        $tz = config('app.display_timezone');
        $now = now();
        $today = $now->copy()->tz($tz)->toDateString();
        $joined = $this->created_at->copy()->tz($tz)->toDateString();
        $left = $this->is_active ? null : $this->deactivated_at?->copy()->tz($tz)->toDateString();
        $days = [];
        for ($d = $start->copy(); $d->lt($end); $d->addDay()) {
            $date = $d->toDateString();
            if ($date > $today || $date < $joined || ($left && $date > $left)) {
                $days[$date] = null;

                continue;
            }
            $rule = WorkCalendar::offRule($d, $holidays, $this->id);
            $days[$date] = AttendanceDay::summarize($this->duty_start ?? '09:00', $this->duty_end ?? '19:00', $records->get("{$this->id}|$date", []),   // fresh model: DB defaults not loaded
                $date, $tz, $now, config('attendance'), $rule?->reason, WorkCalendar::isLeave($rule));
        }

        return $days;
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function enquiries()
    {
        return $this->hasMany(Enquiry::class, 'assigned_employee_id');
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
