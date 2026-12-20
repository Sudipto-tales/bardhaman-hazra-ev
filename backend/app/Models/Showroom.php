<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Showroom or service centre shown by the website locator (Step 16c). `code` is the public id the website uses.
 * Test rides only at type "showroom". Slot rules mirror public/scripts/pages/test-ride.js.
 */
class Showroom extends Model
{
    /** Opening hours used when a showroom has no published schedule (labelled "standard slots" on the site). */
    public const DEFAULT_HOURS = ['10:00', '18:00'];

    /** How many days ahead a test ride can be booked (today included). */
    public const BOOKING_DAYS = 14;

    protected function casts(): array
    {
        return [
            'schedule' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function testRides()
    {
        return $this->hasMany(TestRide::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** [open, close] on that local date, or null when closed. */
    public function hoursOn(CarbonImmutable $date): ?array
    {
        if ($this->schedule === null) {
            return self::DEFAULT_HOURS;
        }

        return $this->schedule[(string) $date->dayOfWeek] ?? null;
    }

    /**
     * Hourly test-ride slots for a local (IST) date "Y-m-d": [['time' => '10:00', 'available' => true], …].
     * Empty when the date is outside the booking window, the showroom is closed or it takes no test rides.
     */
    public function slots(string $date): array
    {
        $tz = config('app.display_timezone');
        $now = CarbonImmutable::now($tz);
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, $tz);
        if (! $day || $day->format('Y-m-d') !== $date || $this->type !== 'showroom'
            || $day->lt($now->startOfDay()) || $day->gte($now->startOfDay()->addDays(self::BOOKING_DAYS))) {
            return [];
        }
        $hours = $this->hoursOn($day);
        if (! $hours) {
            return [];
        }

        $today = $day->isSameDay($now);
        $booked = $this->testRides()->whereDate('ride_date', $date)->where('status', '!=', 'cancelled')
            ->selectRaw('ride_time, count(*) as n')->groupBy('ride_time')->pluck('n', 'ride_time');
        $capacity = (int) config('site.test_ride_slot_capacity', 1);

        $slots = [];
        for ($h = (int) substr($hours[0], 0, 2); $h < (int) substr($hours[1], 0, 2); $h++) {
            $time = sprintf('%02d:00', $h);
            $slots[] = [
                'time' => $time,
                // today: from two hours ahead, like the page does
                'available' => ! ($today && $h <= $now->hour + 1) && ($booked[$time] ?? 0) < $capacity,
            ];
        }

        return $slots;
    }

    /** Record shape the website expects (API-INTEGRATION.md, GET /api/showrooms). */
    public function toSite(): array
    {
        return [
            'id' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'city' => $this->city,
            'state' => $this->state,
            'address' => $this->address,
            'pin' => $this->pin,
            'phone' => $this->phone,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'hours' => $this->hours,
            'schedule' => $this->schedule,
            'maps' => $this->maps_url,
        ];
    }
}
