<?php

namespace Tests\Unit;

use App\Tracking\LiveStatus;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LiveStatusTest extends TestCase
{
    private Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = Carbon::parse('2026-12-04 11:00', 'Asia/Kolkata');
    }

    private function at(int $minutesAgo): Carbon
    {
        return $this->now->copy()->subMinutes($minutesAgo);
    }

    private function live(?string $punch, int $punchMinAgo = 120, ?int $seenMinAgo = null, ?float $speed = null,
        array $alerts = [], ?object $stop = null): array
    {
        return LiveStatus::of(
            punch: $punch ? (object) ['type' => $punch, 'at' => $this->at($punchMinAgo)] : null,
            lastSeen: $seenMinAgo === null ? null : $this->at($seenMinAgo),
            speed: $speed, alerts: $alerts, stop: $stop, now: $this->now,
            cfg: ['fresh_min' => 5, 'offline_min' => 15, 'moving_speed_ms' => 1.0], tz: 'Asia/Kolkata',
        );
    }

    public function test_not_working(): void
    {
        $s = $this->live(null);
        $this->assertSame(['off_duty', 'Not checked in'], [$s['status'], $s['label']]);
        $this->assertSame('Off duty', $this->live('out', 60, 61)['label']);              // no times, no position
        $this->assertNull($this->live('out', 60, 61, alerts: ['gps_off' => $this->at(70)])['badge']);
    }

    public function test_on_break(): void
    {
        $s = $this->live('break_start', 25, 26);
        $this->assertSame('on_break', $s['status']);
        $this->assertSame('On break · 25 min', $s['label']);
        $this->assertNull($s['fresh']);
    }

    public function test_moving_stopped_and_freshness(): void
    {
        $this->assertSame('Moving · 36 km/h', $this->live('in', seenMinAgo: 1, speed: 10.0)['label']);

        $stop = (object) ['start_at' => $this->at(18), 'address' => 'Demo Store'];
        $this->assertSame('Stopped · 18 min at Demo Store', $this->live('in', seenMinAgo: 2, speed: 0.2, stop: $stop)['label']);

        $delayed = $this->live('in', seenMinAgo: 9, speed: 10.0);
        $this->assertSame(['moving', 'delayed', 'Delayed · last update 9 min ago'], [$delayed['status'], $delayed['fresh'], $delayed['label']]);

        $stale = $this->live('in', seenMinAgo: 42);                                       // old point, phone may still be in contact
        $this->assertSame(['no_location', 'No location · last point 42 min ago'], [$stale['status'], $stale['label']]);

        $offline = $this->live('in', seenMinAgo: 42, alerts: ['offline' => $this->at(10)]);  // Step 12 rule
        $this->assertSame(['offline', 'Offline · since 10:50'], [$offline['status'], $offline['label']]);
    }

    public function test_age_counts_from_break_end_when_no_newer_point(): void
    {
        // Last point before a 60-min break; break ended 2 min ago → not offline yet
        $this->assertSame('fresh', $this->live('break_end', 2, seenMinAgo: 62)['fresh']);
        $this->assertSame('waiting', $this->live('in', 3)['status']);
        $this->assertSame('No location since 10:40', $this->live('in', 20)['label']);
    }

    public function test_badge_priority(): void
    {
        $s = $this->live('in', seenMinAgo: 1, alerts: ['gps_off' => $this->at(30), 'mock_location' => $this->at(5)]);
        $this->assertSame('mock_location', $s['badge']);
        $this->assertSame('Fake GPS · 10:55', $s['alert']);

        $this->assertSame('Location turned off · since 10:30',
            $this->live('in', seenMinAgo: 1, alerts: ['gps_off' => $this->at(30), 'offline' => $this->at(5)])['alert']);
        $this->assertNull($this->live('in', seenMinAgo: 1, alerts: ['long_stop' => $this->at(5)])['badge']);   // warnings: no badge
    }
}
