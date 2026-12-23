<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Attendance;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Visit;
use App\Support\DisplayTime;
use App\Tracking\LiveBoard;
use App\Tracking\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** index.html: each card only for roles that can see its data (same checks as the pages it summarises). */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = DisplayTime::now();
        $today = $now->copy()->startOfDay();
        $range = fn ($from, $to) => [$from->copy()->utc(), $to->copy()->utc()];
        $todayRange = $range($today, $today->copy()->endOfDay());

        // Live statuses (map, alerts, on duty, field team)
        $canMap = $user->can('ViewAny:LiveMap');
        $canAlerts = $user->can('viewAny', Alert::class);
        $canEmployees = $user->can('viewAny', Employee::class);
        $board = $canMap || $canAlerts || $canEmployees ? collect(LiveBoard::now()['employees']) : collect();
        $kind = fn (array $r) => LiveBoard::kind($r);

        $live = null;
        if ($canAlerts) {
            $stateTypes = collect(config('alerts.types'))->filter(fn ($t) => $t[2])->keys();
            $open = Alert::whereNull('resolved_at')->whereIn('type', $stateTypes)->count();
            $openYesterday = Alert::whereIn('type', $stateTypes)->where('occurred_at', '<', $todayRange[0])
                ->where(fn ($q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', $todayRange[0]))->count();
            $live = [
                'open' => $open,
                'diff' => $open - $openYesterday,
                'split' => collect(['moving', 'stopped', 'offline', 'alert'])->mapWithKeys(fn ($k) => [$k => $board->filter(fn ($r) => $kind($r) === $k)->count()]),
                'attention' => $board->filter(fn ($r) => in_array($kind($r), ['alert', 'offline'], true))
                    ->sortBy(fn ($r) => $kind($r) === 'alert' ? 0 : 1)->take(5)->values(),
            ];
        }

        $team = $canMap
            ? $board->filter(fn ($r) => $kind($r) !== 'offduty' || $r['status'] === 'on_break')
                ->sortBy(fn ($r) => ['alert' => 0, 'offline' => 1, 'stopped' => 2, 'moving' => 3, 'offduty' => 4][$kind($r)])->take(6)->values()
            : null;

        $employees = $canEmployees
            ? ['active' => $board->count(), 'on_duty' => $board->filter(fn ($r) => $r['status'] !== 'off_duty')->count()]
            : null;

        // Distance (daily summaries)
        $distance = null;
        if ($user->can('ViewAny:DistanceReport')) {
            $perDay = DailySummary::where('date', '>=', $today->copy()->subDays(13)->toDateString())
                ->groupBy('date')->selectRaw('date, SUM(distance_m) AS m')->pluck('m', 'date');
            $days = collect(range(13, 0))->map(fn ($i) => (float) ($perDay[$today->copy()->subDays($i)->toDateString()] ?? 0) / 1000);
            $todayKm = $days->last();
            $lastWeek = $days[6];
            $max = max(1, $days->max());
            $distance = [
                'today' => round($todayKm, 1),
                'change' => $lastWeek > 0 ? round(($todayKm - $lastWeek) / $lastWeek * 100, 1) : null,
                'candles' => $days->map(fn ($km) => round($km / $max, 2))->all(),
            ];
        }

        // Attendance today (same day logic as the Daily page)
        $attendance = null;
        if ($user->can('viewAny', Attendance::class)) {
            $day = Employee::attendanceDays($today->toDateString(), $today->toDateString())
                ->map(fn ($r) => $r['days'][$today->toDateString()])->filter();
            $expected = $day->reject(fn ($s) => in_array($s['status'], ['off', 'leave'], true) && ! $s['in']);
            $present = $expected->filter(fn ($s) => $s['in'] !== null)->count();
            $attendance = [
                'pct' => $expected->count() ? (int) round($present / $expected->count() * 100) : 0,
                'present' => $present,
                'expected' => $expected->count(),
                'late' => $day->filter(fn ($s) => $s['late_min'])->count(),
                'leave' => $day->where('status', 'leave')->count(),
                'grace' => (int) config('attendance.late_grace_min'),
            ];
        }

        $holiday = $user->can('viewAny', Holiday::class) ? $this->nextHoliday($today) : null;

        // Sales (visit reports)
        $visits = null;
        if ($user->can('viewAny', Visit::class)) {
            $todayQ = Visit::whereBetween('submitted_at', $todayRange);
            $count = (clone $todayQ)->count();
            $yesterday = Visit::whereBetween('submitted_at', $range($today->copy()->subDay(), $today->copy()->subDay()->endOfDay()))->count();
            $deal = (float) (clone $todayQ)->sum('total_amount');
            $paid = (float) (clone $todayQ)->sum('paid_amount');

            $weekStart = $today->copy()->startOfWeek();
            $tz = DisplayTime::zone();
            $weekDays = Visit::whereBetween('submitted_at', $range($weekStart, $today->copy()->endOfDay()))->get(['submitted_at'])
                ->countBy(fn (Visit $v) => $v->submitted_at->copy()->tz($tz)->toDateString());
            $prevWeek = Visit::whereBetween('submitted_at', $range($weekStart->copy()->subWeek(), $today->copy()->subWeek()->endOfDay()))->count();
            $week = $weekDays->sum();

            $months = collect(range(11, 0))->map(fn ($i) => $today->copy()->startOfMonth()->subMonthsNoOverflow($i));
            $byMonth = Visit::where('submitted_at', '>=', $months->first()->copy()->utc())->get(['submitted_at', 'total_amount'])
                ->groupBy(fn (Visit $v) => $v->submitted_at->copy()->tz($tz)->format('Y-m'))->map->sum('total_amount');

            $visits = [
                'today' => $count,
                'change' => $yesterday ? round(($count - $yesterday) / $yesterday * 100) : null,
                'value' => $deal,
                'pending' => $deal - $paid,
                'paid' => $paid,
                'paid_pct' => $deal > 0 ? (int) round($paid / $deal * 100) : 0,
                'week' => $week,
                'week_change' => $prevWeek ? round(($week - $prevWeek) / $prevWeek * 100) : null,
                'week_bars' => collect(range(0, 6))->map(fn ($i) => ['l' => $weekStart->copy()->addDays($i)->format('D')[0],
                    'v' => $weekDays[$weekStart->copy()->addDays($i)->toDateString()] ?? 0])->all(),
                'months' => $months->map(fn ($m) => $m->format('M'))->all(),
                'order_value' => $months->map(fn ($m) => round(($byMonth[$m->format('Y-m')] ?? 0) / 100000, 2))->all(),
                'year_value' => (float) $byMonth->sum(),
            ];
        }

        $hour = $now->hour;
        $alertsHigh = $live ? $board->filter(fn ($r) => $r['badge'])->count() : 0;

        return view('admin.dashboard', [
            'user' => $user,
            'live' => $live,
            'team' => $team,
            'employees' => $employees,
            'distance' => $distance,
            'attendance' => $attendance,
            'holiday' => $holiday,
            'visits' => $visits,
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'),
            'note' => match (true) {
                $alertsHigh > 0 => $alertsHigh.' high '.str('alert')->plural($alertsHigh).' need a look.',
                $attendance && $attendance['late'] > 0 => $attendance['late'].' late check-'.($attendance['late'] > 1 ? 'ins' : 'in').' today.',
                $visits !== null => $visits['today'].' visits so far today.',
                default => $user->roleLabel(),
            },
        ]);
    }

    /** Next company holiday (annual / one-time rule, not a weekly off) within a year. */
    private function nextHoliday(Carbon $today): ?array
    {
        $rules = Holiday::whereNull('employee_id')->where('type', '!=', 'weekly')->get();
        if ($rules->isEmpty()) {
            return null;
        }
        for ($d = $today->copy(); $d->lte($today->copy()->addYear()); $d->addDay()) {
            if ($rule = WorkCalendar::offRule($d, $rules)) {
                return ['reason' => $rule->reason, 'date' => $d->copy(), 'in' => (int) round($today->diffInDays($d))];
            }
        }

        return null;
    }
}
