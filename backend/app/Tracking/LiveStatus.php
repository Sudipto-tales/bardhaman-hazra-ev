<?php

namespace App\Tracking;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Map status of one employee right now (design 03-map §3, §9).
 *
 * status: moving | stopped | offline | no_location | waiting | on_break | off_duty
 * fresh:  fresh | delayed | stale | null (not working → not tracked)
 * badge:  highest critical alert type, or null
 */
final class LiveStatus
{
    /** Red badge = the Critical alerts of Step 12.1 (fake GPS today + active state ones), highest first (design 03-map §9). */
    public const BADGE = ['mock_location', 'permission_removed', 'gps_off', 'tracking_stopped'];

    /**
     * @param  ?object  $punch  last attendance record today (->type, ->at) or null
     * @param  ?DateTimeInterface  $lastSeen  time of the last point, only if it is from today
     * @param  array<string, DateTimeInterface>  $alerts  active alert type => since
     * @param  ?object  $stop  current Step 6 stop (->start_at, ->address) or null
     * @param  array{fresh_min:int, offline_min:int, moving_speed_ms:float}  $cfg
     */
    public static function of(
        ?object $punch, ?DateTimeInterface $lastSeen, ?float $speed, array $alerts, ?object $stop,
        DateTimeInterface $now, array $cfg, string $tz,
    ): array {
        $zone = new DateTimeZone($tz);
        $hm = fn (DateTimeInterface $t) => DateTimeImmutable::createFromInterface($t)->setTimezone($zone)->format('H:i');
        $min = fn (DateTimeInterface $t) => intdiv(max(0, $now->getTimestamp() - $t->getTimestamp()), 60);

        $out = ['status' => 'off_duty', 'fresh' => null, 'label' => '', 'badge' => null, 'alert' => null,
            'age_min' => $lastSeen ? $min($lastSeen) : null];

        $type = $punch?->type;

        // Not working: tracking is off on purpose, so no freshness, no alert badge and no position (privacy)
        if ($type === null || $type === 'out') {
            $out['label'] = $type === 'out' || $lastSeen !== null ? 'Off duty' : 'Not checked in';
            $out['age_min'] = null;

            return $out;
        }

        foreach (self::BADGE as $b) {
            if (isset($alerts[$b])) {
                $out['badge'] = $b;
                $out['alert'] = config("alerts.types.$b.0", $b).($b === 'mock_location' ? ' · ' : ' · since ').$hm($alerts[$b]);
                break;
            }
        }

        if ($type === 'break_start') {
            $out['status'] = 'on_break';
            $out['label'] = 'On break · '.$min($punch->at).' min';

            return $out;
        }

        // Working (in / break_end). Age counts from the last point, or from the punch if there is none since
        $ref = $lastSeen && $lastSeen > $punch->at ? $lastSeen : $punch->at;
        $age = $min($ref);
        $out['fresh'] = $age <= $cfg['fresh_min'] ? 'fresh' : ($age <= $cfg['offline_min'] ? 'delayed' : 'stale');

        if (isset($alerts['offline'])) {                // Step 12 rule: no contact from the phone for 30 min
            $out['status'] = 'offline';
            $out['label'] = 'Offline · since '.$hm($alerts['offline']);
        } elseif ($out['fresh'] === 'stale') {          // phone may be in contact, but no new point
            $out['status'] = 'no_location';
            $out['label'] = $lastSeen
                ? 'No location · last point '.$min($lastSeen).' min ago'
                : 'No location since '.$hm($punch->at);
        } elseif (! $lastSeen) {
            $out['status'] = 'waiting';
            $out['label'] = 'Checked in · waiting for location';
        } elseif (($speed ?? 0) >= $cfg['moving_speed_ms']) {
            $out['status'] = 'moving';
            $out['label'] = 'Moving · '.round($speed * 3.6).' km/h';
        } else {
            $out['status'] = 'stopped';
            $out['label'] = 'Stopped'.($stop
                ? ' · '.$min($stop->start_at).' min'.($stop->address ? ' at '.$stop->address : '')
                : '');
        }

        // Speed and stop time are only true for fresh data (design 03-map §3.2)
        if ($out['fresh'] === 'delayed' && $out['status'] !== 'offline') {
            $out['label'] = "Delayed · last update {$age} min ago";
        }

        return $out;
    }
}
