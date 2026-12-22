<?php

namespace Tests\Unit;

use App\Tracking\WorkCalendar;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class WorkCalendarTest extends TestCase
{
    private function d(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    private function rule(string $type, string $reason, ?int $dow = null, ?array $weeks = null, ?string $date = null,
        string $from = '2000-01-01', ?int $employee = null): object
    {
        return (object) ['id' => 1, 'type' => $type, 'reason' => $reason, 'day_of_week' => $dow, 'weeks' => $weeks,
            'date' => $date ? $this->d($date) : null, 'valid_from' => $this->d($from), 'employee_id' => $employee];
    }

    public function test_no_rules_no_off_days(): void
    {
        $this->assertNull(WorkCalendar::offReason($this->d('2026-12-06'), []));   // Sunday: only the seeded rule makes it off
    }

    public function test_weekly_rules(): void
    {
        $rules = [$this->rule('weekly', 'Weekly off', dow: 0), $this->rule('weekly', '2nd/4th Saturday', dow: 6, weeks: [2, 4])];

        $this->assertSame('2nd/4th Saturday', WorkCalendar::offReason($this->d('2026-12-12'), $rules)); // 2nd Sat
        $this->assertSame('2nd/4th Saturday', WorkCalendar::offReason($this->d('2026-12-26'), $rules)); // 4th Sat
        $this->assertNull(WorkCalendar::offReason($this->d('2026-12-19'), $rules));                     // 3rd Sat
        $this->assertSame('Weekly off', WorkCalendar::offReason($this->d('2026-12-06'), $rules));       // Sunday
    }

    public function test_new_weekly_pattern_does_not_rewrite_the_past(): void
    {
        $rules = [
            $this->rule('weekly', 'Weekly off', dow: 0),
            $this->rule('weekly', 'Saturday off', dow: 6, from: '2027-01-01'),   // new pattern from 1 Jan: Saturday only
        ];

        $this->assertSame('Weekly off', WorkCalendar::offReason($this->d('2026-12-27'), $rules));    // Sunday, old pattern
        $this->assertNull(WorkCalendar::offReason($this->d('2026-12-26'), $rules));                  // Saturday before the change
        $this->assertSame('Saturday off', WorkCalendar::offReason($this->d('2027-01-02'), $rules));
        $this->assertNull(WorkCalendar::offReason($this->d('2027-01-03'), $rules));                  // Sunday no longer in the pattern
    }

    public function test_every_year_and_one_time(): void
    {
        $rules = [
            $this->rule('weekly', 'Weekly off', dow: 0),
            $this->rule('annual', 'Republic Day', date: '2020-01-26'),
            $this->rule('once', 'Diwali', date: '2026-11-08'),
        ];

        $this->assertSame('Republic Day', WorkCalendar::offReason($this->d('2027-01-26'), $rules));
        $this->assertSame('Diwali', WorkCalendar::offReason($this->d('2026-11-08'), $rules)); // a Sunday: one-time reason wins
        $this->assertNull(WorkCalendar::offReason($this->d('2027-11-08'), $rules));
    }

    public function test_leave_is_per_employee_and_never_beats_a_holiday(): void
    {
        $rules = [
            $this->rule('once', 'Sick', date: '2026-12-04', employee: 7),
            $this->rule('once', 'Trip', date: '2026-11-08', employee: 7),
            $this->rule('once', 'Diwali', date: '2026-11-08'),
        ];

        $sick = WorkCalendar::offRule($this->d('2026-12-04'), $rules, 7);
        $this->assertSame('Sick', $sick->reason);
        $this->assertTrue(WorkCalendar::isLeave($sick));
        $this->assertNull(WorkCalendar::offRule($this->d('2026-12-04'), $rules, 8));    // someone else
        $this->assertNull(WorkCalendar::offRule($this->d('2026-12-04'), $rules));       // company calendar
        $this->assertFalse(WorkCalendar::isLeave(WorkCalendar::offRule($this->d('2026-11-08'), $rules, 7)));   // Diwali
    }
}
