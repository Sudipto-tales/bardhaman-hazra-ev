<?php

namespace App\Tracking;

/**
 * Analyzes one employee's day. No DB, no framework → easy to test.
 *
 * Input points sorted by ts:
 *   ['lat' => float, 'lng' => float, 'speed' => ?float (m/s), 'is_mock' => bool, 'ts' => int (unix seconds)]
 */
class DayAnalyzer
{
    public function __construct(
        private float $maxSpeedKmh = 150,
        private float $stopRadiusM = 75,
        private int $stopMinSec = 300,
        private int $maxGapSec = 600,
    ) {}

    public function analyze(array $points): array
    {
        // 1. Drop mock points and GPS jumps
        $mock = count(array_filter($points, fn ($p) => ! empty($p['is_mock'])));
        $kept = $this->clean($points);

        // 2. Stay-point stop detection
        $n = count($kept);
        $stops = [];
        $stopOf = []; // kept index => stop index

        for ($i = 0; $i < $n;) {
            $j = $i + 1;
            while ($j < $n && self::distance($kept[$i], $kept[$j]) <= $this->stopRadiusM) {
                $j++;
            }

            $duration = $kept[$j - 1]['ts'] - $kept[$i]['ts'];

            if ($duration >= $this->stopMinSec) {
                $slice = array_slice($kept, $i, $j - $i);
                $stops[] = [
                    'lat' => array_sum(array_column($slice, 'lat')) / count($slice),
                    'lng' => array_sum(array_column($slice, 'lng')) / count($slice),
                    'start_ts' => $kept[$i]['ts'],
                    'end_ts' => $kept[$j - 1]['ts'],
                    'duration_sec' => $duration,
                ];
                for ($k = $i; $k < $j; $k++) {
                    $stopOf[$k] = count($stops) - 1;
                }
                $i = $j;
            } else {
                $i++;
            }
        }

        // 3. Distance + moving time, skipping jitter inside stops
        $distance = 0.0;
        $moving = 0;

        for ($k = 1; $k < $n; $k++) {
            if (isset($stopOf[$k], $stopOf[$k - 1]) && $stopOf[$k] === $stopOf[$k - 1]) {
                continue;
            }

            $distance += self::distance($kept[$k - 1], $kept[$k]);

            $dt = $kept[$k]['ts'] - $kept[$k - 1]['ts'];
            if ($dt <= $this->maxGapSec) {
                $moving += $dt;
            }
        }

        $maxSpeed = 0.0;
        foreach ($kept as $p) {
            $maxSpeed = max($maxSpeed, min($p['speed'] ?? 0, $this->maxSpeedKmh / 3.6));
        }

        $durations = array_column($stops, 'duration_sec');

        return [
            'distance_m' => (int) round($distance),
            'moving_sec' => $moving,
            'stopped_sec' => array_sum($durations),
            'stop_count' => count($stops),
            'longest_stop_sec' => $durations ? max($durations) : 0,
            'max_speed' => round($maxSpeed, 2),
            'mock_points' => $mock,
            'first_ts' => $n ? $kept[0]['ts'] : null,
            'last_ts' => $n ? $kept[$n - 1]['ts'] : null,
            'stops' => $stops,
        ];
    }

    /** Haversine distance in meters. */
    /** Points without fake GPS and speed jumps (also used to draw the admin route, Step 14). */
    public function clean(array $points): array
    {
        $kept = [];
        $rejectStreak = 0;

        foreach ($points as $p) {
            if (! empty($p['is_mock'])) {
                continue;
            }

            $prev = end($kept);

            // Keep-alive fix (09 §9.9): the phone only sends it when it has NOT moved, and its
            // position may be a 100 m Wi-Fi guess. Re-use the last real position with the new time:
            // stops keep growing, distance adds 0, the jump filter never sees the noisy fix.
            if (! empty($p['is_heartbeat'])) {
                if ($prev && $p['ts'] > $prev['ts']) {
                    $kept[] = ['lat' => $prev['lat'], 'lng' => $prev['lng'], 'speed' => 0.0, 'ts' => $p['ts']];
                }

                continue;
            }

            if ($prev) {
                $dt = $p['ts'] - $prev['ts'];
                if ($dt <= 0) {
                    continue;
                }

                if (self::distance($prev, $p) / $dt * 3.6 > $this->maxSpeedKmh) {
                    if (++$rejectStreak < 3) {
                        continue;
                    }
                    array_pop($kept); // 3 points in a row disagree → previous point was the bad one
                }
            }

            $rejectStreak = 0;
            $kept[] = $p;
        }

        return $kept;
    }

    public static function distance(array $a, array $b): float
    {
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;

        return 2 * 6371000 * asin(sqrt($h));
    }
}
