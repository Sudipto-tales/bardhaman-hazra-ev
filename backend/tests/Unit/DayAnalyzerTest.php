<?php

namespace Tests\Unit;

use App\Tracking\DayAnalyzer;
use PHPUnit\Framework\TestCase;

class DayAnalyzerTest extends TestCase
{
    private const LAT = 22.57;

    /** Point $x m east and $y m north of a fixed origin at second $t. */
    private function p(float $x, int $t, float $y = 0, float $speed = 3.33, bool $mock = false): array
    {
        return [
            'lat' => self::LAT + $y / 111320,
            'lng' => 88.36 + $x / (111320 * cos(deg2rad(self::LAT))),
            'speed' => $speed,
            'is_mock' => $mock,
            'ts' => $t,
        ];
    }

    /** Drive 1 km (5 min) → stop 10 min with ±10 m GPS jitter → drive 1 km (5 min). */
    private function route(): array
    {
        $points = [];
        for ($t = 0; $t <= 300; $t += 10) {
            $points[] = $this->p($t / 300 * 1000, $t);
        }
        for ($t = 310; $t <= 910; $t += 10) {
            $points[] = $this->p(1000, $t, ($t / 10) % 2 ? 10 : -10, 0);
        }
        for ($t = 920; $t <= 1220; $t += 10) {
            $points[] = $this->p(1000 + ($t - 910) / 310 * 1000, $t);
        }

        return $points;
    }

    private function sorted(array $points): array
    {
        usort($points, fn ($a, $b) => $a['ts'] <=> $b['ts']);

        return $points;
    }

    public function test_heartbeat_points_extend_stop_but_add_no_distance(): void
    {
        $t = 1_700_000_000;
        $pts = [['lat' => 22.5726, 'lng' => 88.3639, 'ts' => $t]];
        for ($m = 2; $m <= 10; $m += 2) { // 10 min still: only keep-alives, each ~80 m off (Wi-Fi fix)
            $pts[] = ['lat' => 22.5733, 'lng' => 88.3639, 'is_heartbeat' => true, 'ts' => $t + $m * 60];
        }

        $r = (new DayAnalyzer(150, 75, 300))->analyze($pts);

        $this->assertCount(1, $r['stops']);
        $this->assertSame(600, $r['stops'][0]['duration_sec']);
        $this->assertSame(0, $r['distance_m']);
    }

    public function test_distance_excludes_stop_jitter(): void
    {
        $r = (new DayAnalyzer)->analyze($this->route());

        // ~2 km driven minus the ~67 m absorbed into the stop; jitter (~1.2 km) not counted
        $this->assertEqualsWithDelta(1935, $r['distance_m'], 30);
        $this->assertSame(1, $r['stop_count']);
        $this->assertEqualsWithDelta(630, $r['longest_stop_sec'], 30);
        $this->assertSame($r['longest_stop_sec'], $r['stopped_sec']);
        $this->assertEqualsWithDelta(590, $r['moving_sec'], 30);
        $this->assertEqualsWithDelta(3.33, $r['max_speed'], 0.01);
    }

    public function test_jump_and_mock_points_ignored(): void
    {
        $points = $this->route();
        $points[] = $this->p(1000, 605, 5000, 0);                 // GPS jump 5 km away
        $points[] = $this->p(1000, 607, 8000, 0, mock: true);     // fake GPS

        $r = (new DayAnalyzer)->analyze($this->sorted($points));

        $this->assertEqualsWithDelta(1935, $r['distance_m'], 30);
        $this->assertSame(1, $r['stop_count']);
        $this->assertSame(1, $r['mock_points']);
    }

    public function test_recovers_when_first_point_is_bad(): void
    {
        $points = $this->route();
        $points[] = $this->p(0, -10, 5000); // bad first fix 5 km away

        $r = (new DayAnalyzer)->analyze($this->sorted($points));

        // bad point dropped after 3 rejections; first 2 good points (~67 m) lost
        $this->assertEqualsWithDelta(1868, $r['distance_m'], 30);
    }

    public function test_empty_day(): void
    {
        $r = (new DayAnalyzer)->analyze([]);

        $this->assertSame(0, $r['distance_m']);
        $this->assertNull($r['first_ts']);
    }
}
