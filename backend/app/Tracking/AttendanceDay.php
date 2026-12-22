<?php

namespace App\Tracking;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class AttendanceDay
{
    /** Same-second ties (check-out during a break writes break_end + out together) */
    private const ORDER = ['in' => 0, 'break_end' => 1, 'break_start' => 2, 'out' => 3];

    /**
     * One employee, one local date.
     *
     * status: working | on_break | present | half_day | auto_checkout | absent | not_yet | off | leave
     *
     * @param  iterable<object>  $records  objects with ->type, ->at (DateTimeInterface), ->source ('app'|'admin'|'auto'), ->break_type
     * @param  array{late_grace_min:int, early_checkout_grace_min:int, half_day_min:int}  $cfg
     * @param  ?string  $offReason  WorkCalendar::offReason() for $date; null = working day
     * @param  bool  $leave  the off rule is this employee's leave (WorkCalendar::isLeave())
     */
    public static function summarize(
        string $dutyStart, string $dutyEnd, iterable $records, string $date, string $tz,
        DateTimeInterface $now, array $cfg, ?string $offReason = null, bool $leave = false,
    ): array {
        $zone = new DateTimeZone($tz);
        $at = fn (string $time) => new DateTimeImmutable("$date $time", $zone);
        $local = fn (DateTimeInterface $t) => DateTimeImmutable::createFromInterface($t)->setTimezone($zone);
        $dayEnd = $at('00:00')->modify('+1 day')->getTimestamp();   // 12 midnight
        $isAuto = fn (object $r) => ($r->source ?? 'app') === 'auto';

        $list = [];
        foreach ($records as $r) {
            $list[] = $r;
        }
        usort($list, fn ($a, $b) => [$a->at->getTimestamp(), self::ORDER[$a->type]] <=> [$b->at->getTimestamp(), self::ORDER[$b->type]]);

        // Real actions only: the midnight auto records (11.7) never beat real ones that arrived late
        $real = array_values(array_filter($list, fn ($r) => ! $isAuto($r)));

        $in = $out = null;
        foreach ($real as $r) {
            if ($r->type === 'in' && ! $in) {
                $in = $r;                       // first check-in
            } elseif ($r->type === 'out' && $in) {
                $out = $r;                      // last check-out after it
            }
        }

        $start = $at($dutyStart);
        $result = [
            'status' => null,
            'in' => $in ? $local($in->at) : null,
            'out' => $out ? $local($out->at) : null,
            'worked_min' => null,
            'late_min' => null,
            'early_min' => null,
            'breaks' => [],                     // [type, start, end, min, ended: app|auto|open]
            'break_min' => 0,
            'off_reason' => $offReason,
            'records' => $list,
        ];

        if (! $in) {
            $result['status'] = match (true) {
                $offReason !== null => $leave ? 'leave' : 'off',
                $now->getTimestamp() < $start->getTimestamp() + $cfg['late_grace_min'] * 60 => 'not_yet',
                default => 'absent',
            };

            return $result;
        }

        // Late / early only on working days (an off day or leave has no duty hours)
        $late = intdiv($in->at->getTimestamp() - $start->getTimestamp(), 60);
        if ($offReason === null && $late > $cfg['late_grace_min']) {
            $result['late_min'] = $late;
        }

        // Breaks: break_start … next break_end (or check-out). Still open → until now / midnight.
        $addBreak = function (object $from, ?object $to) use (&$result, $local, $now, $dayEnd, $isAuto) {
            $toTs = $to ? $to->at->getTimestamp() : min($now->getTimestamp(), $dayEnd);
            $result['breaks'][] = [
                'type' => $from->break_type ?? null,
                'start' => $local($from->at),
                'end' => $to ? $local($to->at) : null,
                'min' => intdiv(max(0, $toTs - $from->at->getTimestamp()), 60),
                'ended' => $to ? ($isAuto($to) ? 'auto' : 'app') : 'open',
            ];
        };
        $open = null;
        foreach ($list as $r) {
            if ($r->type === 'break_start') {
                $open ??= $r;
            } elseif ($open && in_array($r->type, ['break_end', 'out'], true)) {
                $addBreak($open, $r);
                $open = null;
            }
        }
        if ($open) {
            $addBreak($open, null);
        }
        $result['break_min'] = array_sum(array_column($result['breaks'], 'min'));

        if ($out && end($real)->type === 'out') {
            $worked = max(0, intdiv($out->at->getTimestamp() - $in->at->getTimestamp(), 60) - $result['break_min']);
            $result['worked_min'] = $worked;
            $result['status'] = $worked < $cfg['half_day_min'] ? 'half_day' : 'present';

            $early = intdiv($at($dutyEnd)->getTimestamp() - $out->at->getTimestamp(), 60);
            if ($offReason === null && $early > $cfg['early_checkout_grace_min']) {
                $result['early_min'] = $early;
            }
        } else {
            // Still checked in: working / on break until 12 midnight, then the day is closed automatically
            $result['status'] = match (true) {
                $now->getTimestamp() >= $dayEnd => 'auto_checkout',
                $open !== null => 'on_break',
                default => 'working',
            };
        }

        return $result;
    }
}
