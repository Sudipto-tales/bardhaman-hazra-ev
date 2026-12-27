<?php

namespace Tests\Unit;

use App\Tracking\AttendanceDay;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class AttendanceDayTest extends TestCase
{
    private const CFG = ['late_grace_min' => 15, 'early_checkout_grace_min' => 15, 'half_day_min' => 240];

    private function r(string $type, string $local, string $source = 'app', ?string $breakType = null): object
    {
        return (object) ['type' => $type, 'source' => $source, 'break_type' => $breakType,
            'at' => new DateTimeImmutable("2026-12-04 $local", new \DateTimeZone('Asia/Kolkata'))];
    }

    private function day(array $records, string $now = '2026-12-05 10:00', string $date = '2026-12-04', ?string $off = null, bool $leave = false): array
    {
        $tz = new \DateTimeZone('Asia/Kolkata');

        return AttendanceDay::summarize('09:00:00', '19:00:00', $records, $date, 'Asia/Kolkata', new DateTimeImmutable($now, $tz), self::CFG, $off, $leave);
    }

    public function test_present_on_time(): void
    {
        $d = $this->day([$this->r('out', '18:40'), $this->r('in', '09:10')]); // any order

        $this->assertSame('present', $d['status']);
        $this->assertSame('09:10', $d['in']->format('H:i'));
        $this->assertSame(570, $d['worked_min']);
        $this->assertNull($d['late_min']);
    }

    public function test_late_counted_from_duty_start(): void
    {
        $this->assertSame(32, $this->day([$this->r('in', '09:32'), $this->r('out', '18:00')])['late_min']);
    }

    public function test_working_until_midnight_then_auto_checkout(): void
    {
        $records = [$this->r('in', '09:05')];

        $this->assertSame('working', $this->day($records, '2026-12-04 23:30')['status']);
        $this->assertSame('auto_checkout', $this->day($records, '2026-12-05 00:01')['status']);

        $closed = $this->day([...$records, $this->r('out', '23:59:59', 'auto')]);
        $this->assertSame('auto_checkout', $closed['status']);
        $this->assertNull($closed['worked_min']);
    }

    public function test_real_checkout_uploaded_late_beats_auto_checkout(): void
    {
        $d = $this->day([$this->r('in', '09:00'), $this->r('out', '23:59:59', 'auto'), $this->r('out', '18:30')]);

        $this->assertSame('present', $d['status']);
        $this->assertSame(570, $d['worked_min']);
    }

    public function test_breaks_are_counted_and_subtracted(): void
    {
        $d = $this->day([
            $this->r('in', '09:00'),
            $this->r('break_start', '13:00', breakType: 'lunch'), $this->r('break_end', '13:40'),
            $this->r('break_start', '16:00', breakType: 'tea'), $this->r('break_end', '16:12'),
            $this->r('out', '18:30'),
        ]);

        $this->assertSame(2, count($d['breaks']));
        $this->assertSame(52, $d['break_min']);
        $this->assertSame(518, $d['worked_min']);   // 570 − 52
        $this->assertSame(30, $d['early_min']);     // left 18:30, duty ends 19:00
        $this->assertSame('present', $d['status']);
    }

    public function test_on_break_and_break_closed_at_midnight(): void
    {
        $records = [$this->r('in', '09:00'), $this->r('break_start', '13:00', breakType: 'lunch')];

        $now = $this->day($records, '2026-12-04 13:30');
        $this->assertSame('on_break', $now['status']);
        $this->assertSame(30, $now['break_min']);

        $closed = $this->day([...$records, $this->r('break_end', '23:59:59', 'auto'), $this->r('out', '23:59:59', 'auto')]);
        $this->assertSame('auto_checkout', $closed['status']);
        $this->assertSame('auto', $closed['breaks'][0]['ended']);
    }

    public function test_checkout_during_break_same_second(): void
    {
        $d = $this->day([$this->r('in', '09:00'), $this->r('break_start', '17:00', breakType: 'tea'),
            $this->r('out', '19:00'), $this->r('break_end', '19:00')]);   // same time, any order

        $this->assertSame('present', $d['status']);
        $this->assertSame(120, $d['break_min']);
        $this->assertSame(480, $d['worked_min']);
    }

    public function test_half_day(): void
    {
        $this->assertSame('half_day', $this->day([$this->r('in', '09:00'), $this->r('out', '12:00')])['status']);
    }

    public function test_recheck_in_after_checkout_is_working(): void
    {
        $d = $this->day([$this->r('in', '09:00'), $this->r('out', '12:00'), $this->r('in', '12:10')], '2026-12-04 15:00');

        $this->assertSame('working', $d['status']);
    }

    public function test_two_sessions_gap_not_counted(): void
    {
        $d = $this->day([
            $this->r('in', '09:00'), $this->r('break_start', '10:00', breakType: 'tea'), $this->r('break_end', '10:20'),
            $this->r('out', '12:00'), $this->r('in', '15:00'), $this->r('out', '18:00'),
        ]);

        $this->assertSame(160 + 180, $d['worked_min']);   // 09–12 minus 20 min tea + 15–18; 12–15 not worked
        $this->assertSame('present', $d['status']);
        $this->assertSame('18:00', $d['out']->format('H:i'));
        $this->assertCount(2, $d['sessions']);
        $this->assertSame([1, 160], [$d['sessions'][0]['no'], $d['sessions'][0]['worked_min']]);
        $this->assertSame([2, 180], [$d['sessions'][1]['no'], $d['sessions'][1]['worked_min']]);
    }

    public function test_open_second_session_at_midnight_keeps_first_session(): void
    {
        $d = $this->day([$this->r('in', '07:52'), $this->r('out', '11:48'), $this->r('in', '20:20')]);

        $this->assertSame('auto_checkout', $d['status']);
        $this->assertSame(236, $d['worked_min']);          // the morning still counts
        $this->assertNull($d['sessions'][1]['out']);
        $this->assertNull($d['sessions'][1]['worked_min']);
    }

    public function test_absent_not_yet_and_off_day(): void
    {
        $this->assertSame('absent', $this->day([])['status']);
        $this->assertSame('not_yet', $this->day([], '2026-12-04 09:10')['status']);
        $this->assertSame('off', $this->day([], off: 'Diwali')['status']);
    }

    public function test_work_on_off_day_counts_as_present(): void
    {
        $d = $this->day([$this->r('in', '10:00'), $this->r('out', '14:00')], off: 'Weekly off');

        $this->assertSame('present', $d['status']);
        $this->assertSame('Weekly off', $d['off_reason']);
        $this->assertNull($d['late_min']);      // no duty hours on an off day
        $this->assertNull($d['early_min']);
    }

    public function test_leave(): void
    {
        $this->assertSame('leave', $this->day([], off: 'Sick', leave: true)['status']);
        $this->assertSame('off', $this->day([], off: 'Diwali')['status']);
    }
}
