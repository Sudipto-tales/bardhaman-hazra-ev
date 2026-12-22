<?php

namespace App\Tracking;

use DateTimeInterface;

final class WorkCalendar
{
    /**
     * The rule that makes $date an off day, or null for a working day.
     * Priority: one time → every year → weekly → leave ($employeeId's own rules; other employees' leave is ignored).
     *
     * @param  DateTimeInterface  $date  in the company time zone
     * @param  iterable<object>  $rules  Holiday models (or objects with type, day_of_week, weeks, date, valid_from, employee_id, reason)
     */
    public static function offRule(DateTimeInterface $date, iterable $rules, ?int $employeeId = null): ?object
    {
        $once = $annual = $weekly = $leave = null;
        $day = $date->format('Y-m-d');
        $dow = (int) $date->format('w');                       // 0 = Sunday
        $nth = intdiv((int) $date->format('j') - 1, 7) + 1;    // 1st … 5th of this weekday in the month

        // Weekly pattern in force: the weekly rules with the newest valid_from on or before $date
        $pattern = null;
        foreach ($rules as $r) {
            $from = $r->type === 'weekly' ? $r->valid_from->format('Y-m-d') : null;
            if ($from !== null && $from <= $day && $from > (string) $pattern) {
                $pattern = $from;
            }
        }

        foreach ($rules as $r) {
            if (! empty($r->employee_id)) {
                if ((int) $r->employee_id === $employeeId && $r->date->format('Y-m-d') === $day) {
                    $leave ??= $r;
                }
            } elseif ($r->type === 'once' && $r->date->format('Y-m-d') === $day) {
                $once ??= $r;
            } elseif ($r->type === 'annual' && $r->date->format('m-d') === $date->format('m-d')) {
                $annual ??= $r;
            } elseif ($r->type === 'weekly' && $r->valid_from->format('Y-m-d') === $pattern
                && (int) $r->day_of_week === $dow && (empty($r->weeks) || in_array($nth, $r->weeks))) {
                $weekly ??= $r;
            }
        }

        return $once ?? $annual ?? $weekly ?? $leave;
    }

    public static function offReason(DateTimeInterface $date, iterable $rules, ?int $employeeId = null): ?string
    {
        return self::offRule($date, $rules, $employeeId)?->reason;
    }

    /** Off because of the employee's own leave (status Leave), not a company holiday (status Off). */
    public static function isLeave(?object $rule): bool
    {
        return ! empty($rule?->employee_id);
    }
}
