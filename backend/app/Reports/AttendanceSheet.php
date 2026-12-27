<?php

namespace App\Reports;

use App\Models\Employee;
use App\Models\Holiday;
use App\Tracking\WorkCalendar;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Monthly attendance grid: one row per employee, one cell per day. */
final class AttendanceSheet
{
    /** AttendanceDay status → cell code ('LT' = present but late, set below) */
    private const CODES = [
        'present' => 'P', 'half_day' => 'H', 'auto_checkout' => 'AC', 'absent' => 'A',
        'off' => 'O', 'leave' => 'L', 'working' => 'W', 'on_break' => 'W', 'not_yet' => '',
    ];

    public const LEGEND = [
        'P' => 'Present', 'LT' => 'Present, late', 'H' => 'Half day', 'AC' => 'Forgot to check out (auto check-out)',
        'A' => 'Absent', 'O' => 'Off day / holiday', 'L' => 'Leave', 'W' => 'Working now',
    ];

    /**
     * @param  string  $month  Y-m
     * @return array{month: Carbon, days: array<string, ?string>, rows: array}
     *                                                                         days: date => company off reason (null = working day)
     *                                                                         rows: [employee, cells: date => [code, title], totals: [present, late, half_day, absent, off, leave, worked_min]]
     */
    public static function build(string $month): array
    {
        $tz = config('app.display_timezone');
        $first = Carbon::parse("$month-01", $tz);
        $holidays = Holiday::all();

        $days = [];
        for ($d = $first->copy(); $d->month === $first->month; $d->addDay()) {
            $days[$d->toDateString()] = WorkCalendar::offReason($d, $holidays);   // column tint: company calendar
        }

        // Same people, join dates, leave and day logic as the Daily page (Step 11.8)
        $rows = Employee::attendanceDays(array_key_first($days), array_key_last($days))->map(function (array $row) {
            $cells = [];
            $totals = ['present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'off' => 0, 'leave' => 0, 'worked_min' => 0];

            foreach ($row['days'] as $date => $s) {
                if ($s === null) {                                  // future, or before the employee was added
                    $cells[$date] = ['code' => '', 'title' => ''];

                    continue;
                }

                $code = $s['status'] === 'present' && $s['late_min'] ? 'LT' : self::CODES[$s['status']];
                $cells[$date] = ['code' => $code, 'title' => implode(' · ', array_filter([
                    $s['in'] ? $s['in']->format('H:i').($s['out'] ? '–'.$s['out']->format('H:i') : '') : null,
                    $s['late_min'] ? "late {$s['late_min']} min" : null,
                    count($s['sessions'] ?? []) > 1 ? count($s['sessions']).' sessions' : null,
                    $s['worked_min'] !== null ? sprintf('%d:%02d worked', intdiv($s['worked_min'], 60), $s['worked_min'] % 60) : null,
                    in_array($s['status'], ['off', 'leave'], true) ? $s['off_reason'] : null,
                ]))];

                match ($s['status']) {
                    'present', 'auto_checkout', 'working', 'on_break' => $totals['present']++,
                    'half_day' => $totals['half_day']++,
                    'absent' => $totals['absent']++,
                    'off' => $totals['off']++,
                    'leave' => $totals['leave']++,
                    default => null,
                };
                $totals['late'] += $s['late_min'] ? 1 : 0;
                $totals['worked_min'] += $s['worked_min'] ?? 0;
            }

            return ['employee' => $row['employee'], 'cells' => $cells, 'totals' => $totals];
        });

        return ['month' => $first, 'days' => $days, 'rows' => $rows->values()->all()];
    }

    /** Excel download (ExportController, 15.4). */
    public static function xlsx(string $month): StreamedResponse
    {
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1, 404);
        $sheet = self::build($month);

        return Export::xlsx(
            "attendance-{$month}.xlsx",
            array_merge(['Employee', 'Phone'], array_map(fn ($d) => (int) substr($d, 8), array_keys($sheet['days'])),
                ['Present', 'Late', 'Half day', 'Absent', 'Off', 'Leave', 'Worked (h)']),
            array_map(fn (array $r) => array_merge(
                [$r['employee']->name, $r['employee']->phone],
                array_column($r['cells'], 'code'),
                [$r['totals']['present'], $r['totals']['late'], $r['totals']['half_day'], $r['totals']['absent'],
                    $r['totals']['off'], $r['totals']['leave'], round($r['totals']['worked_min'] / 60, 1)],
            ), $sheet['rows']),
        );
    }
}
