<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Support\DisplayTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * reports-distance.html (Step 14 §14.7, replaces the doc's DailySummaryResource): one row per employee per day
 * from the nightly summary (Step 6). Week / month = the date filter; "Group by employee" = per-employee totals rows.
 * Excel download: Step 15.
 */
class DistanceReportController extends Controller
{
    public const SORTS = ['date' => 'date', 'employee' => 'employees.name', 'distance' => 'distance_m', 'stops' => 'stop_count',
        'moving' => 'moving_sec', 'stopped' => 'stopped_sec'];

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('ViewAny:DistanceReport'), 403);

        [$from, $to] = self::range($request);
        $group = $request->boolean('group');
        $query = self::query($request, $from, $to);

        // Sort: grouping keeps employees together, then the chosen order inside
        $sort = (string) $request->query('sort', '-date');
        $col = self::SORTS[ltrim($sort, '-')] ?? 'date';
        $dir = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $rows = (clone $query)->select('daily_summaries.*')->join('employees', 'employees.id', '=', 'daily_summaries.employee_id')
            ->with('employee')
            ->when($group, fn ($q) => $q->orderBy('employees.name')->orderBy('daily_summaries.employee_id'))
            ->orderBy($col, $dir)->orderBy('daily_summaries.id', 'desc')
            ->paginate(50)->withQueryString();

        $totals = (clone $query)->selectRaw('COUNT(*) AS days, COALESCE(SUM(distance_m),0) AS distance_m, COALESCE(SUM(moving_sec),0) AS moving_sec,
            COALESCE(SUM(stopped_sec),0) AS stopped_sec, COALESCE(SUM(stop_count),0) AS stop_count, COALESCE(MAX(longest_stop_sec),0) AS longest_stop_sec,
            COALESCE(MAX(max_speed),0) AS max_speed, COALESCE(SUM(mock_points),0) AS mock_points')->toBase()->first();
        $perEmployee = $group
            ? (clone $query)->groupBy('employee_id')->selectRaw('employee_id, COUNT(*) AS days, SUM(distance_m) AS distance_m, SUM(moving_sec) AS moving_sec,
                SUM(stopped_sec) AS stopped_sec, SUM(stop_count) AS stop_count, MAX(longest_stop_sec) AS longest_stop_sec, MAX(max_speed) AS max_speed,
                SUM(mock_points) AS mock_points')->toBase()->get()->keyBy('employee_id')
            : collect();

        // Previous period of the same length → "↑ 4.1%"
        $days = (int) round($from->diffInDays($to)) + 1;
        $prev = (clone self::query($request, $from->copy()->subDays($days), $from->copy()->subDay()))->sum('distance_m');

        $perDay = (clone $query)->groupBy('date')->selectRaw('date, SUM(distance_m) AS m')->orderBy('date')->pluck('m', 'date');
        $bars = collect();
        if ($days <= 31) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $bars->push(['l' => $days <= 7 ? $d->format('D') : $d->format('j'), 'v' => round(($perDay[$d->toDateString()] ?? 0) / 1000)]);
            }
        } else {   // long ranges: one bar per month
            $perDay->groupBy(fn ($m, $date) => substr($date, 0, 7), true)
                ->each(fn ($g, $month) => $bars->push(['l' => Carbon::parse($month.'-01')->format('M'), 'v' => round($g->sum() / 1000)]));
        }

        return view('admin.reports.distance', [
            'rows' => $rows,
            'totals' => $totals,
            'perEmployee' => $perEmployee,
            'group' => $group,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'days' => $days,
            'change' => $prev > 0 ? round(($totals->distance_m - $prev) / $prev * 100, 1) : null,
            'bars' => $bars->values(),
            'employees' => Employee::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** from/to as local dates; default the last 7 days. Swapped if reversed, capped at 366 days. */
    public static function range(Request $request): array
    {
        $today = DisplayTime::now()->startOfDay();
        $parse = function (?string $v, Carbon $default) {
            try {
                return $v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::parse($v, DisplayTime::zone())->startOfDay() : $default;
            } catch (\Throwable) {
                return $default;
            }
        };
        $from = $parse($request->query('from'), $today->copy()->subDays(6));
        $to = $parse($request->query('to'), $today->copy());
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        if ((int) round($from->diffInDays($to)) > 365) {
            $from = $to->copy()->subDays(365);
        }

        return [$from, $to];
    }

    /** Filtered summaries (date range, employee, name search). Also used by the Excel export (Step 15). */
    public static function query(Request $request, Carbon $from, Carbon $to): Builder
    {
        return DailySummary::query()
            ->whereBetween('daily_summaries.date', [$from->toDateString(), $to->toDateString()])
            ->when($request->query('employee'), fn ($q, $id) => $q->where('daily_summaries.employee_id', $id))
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('employee', fn ($e) => $e->where('name', 'like', '%'.$s.'%')));
    }
}
