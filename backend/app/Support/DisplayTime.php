<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** DB stores UTC; the admin shows local time (config app.display_timezone, Asia/Kolkata). */
class DisplayTime
{
    public static function zone(): string
    {
        return config('app.display_timezone');
    }

    public static function of(?CarbonInterface $time): ?Carbon
    {
        return $time ? Carbon::instance($time)->setTimezone(static::zone()) : null;
    }

    public static function format(?CarbonInterface $time, string $format = 'd M Y, H:i', string $empty = '—'): string
    {
        return $time ? static::of($time)->format($format) : $empty;
    }

    public static function now(): Carbon
    {
        return now(static::zone());
    }
}
