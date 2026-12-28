<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** GET /attendance/history (app Attendance tab, 2026-12-27). */
class AttendanceHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    private Employee $rahul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 15:00', 'Asia/Kolkata'));   // Thursday
        $this->rahul = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x',
            'created_at' => Carbon::parse('2026-12-01 08:00', 'Asia/Kolkata')]);
    }

    private function ist(string $at): Carbon
    {
        return Carbon::parse($at, 'Asia/Kolkata')->utc();
    }

    private function record(Employee $e, string $type, string $at, ?string $break = null): void
    {
        $e->attendances()->create(['uuid' => (string) Str::uuid(), 'type' => $type, 'at' => $this->ist($at),
            'lat' => 22.57, 'lng' => 88.36, 'break_type' => $break]);
    }

    private function history(?string $month = null)
    {
        Sanctum::actingAs($this->rahul);

        return $this->getJson('http://'.config('app.api_domain').'/attendance/history'.($month ? "?month=$month" : ''),
            ['X-App-Version' => '12']);
    }

    private function day(array $json, string $date): array
    {
        return collect($json['days'])->firstWhere('date', $date);
    }

    public function test_month_of_days_with_times_breaks_km_and_visits(): void
    {
        // Tue 8 Dec: late check-in, lunch break, full day, 12.5 km, one order
        $this->record($this->rahul, 'in', '2026-12-08 09:40');
        $this->record($this->rahul, 'break_start', '2026-12-08 13:00', 'lunch');
        $this->record($this->rahul, 'break_end', '2026-12-08 13:30');
        $this->record($this->rahul, 'out', '2026-12-08 19:05');
        DailySummary::create(['employee_id' => $this->rahul->id, 'date' => '2026-12-08', 'distance_m' => 12500]);
        $store = Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111', 'city' => 'Pune', 'lat' => 22.57, 'lng' => 88.36]);
        Visit::create(['uuid' => (string) Str::uuid(), 'employee_id' => $this->rahul->id, 'customer_id' => $store->id,
            'outcome' => 'order', 'total_amount' => 1840, 'paid_amount' => 0, 'payment_mode' => 'cash',
            'started_at' => $this->ist('2026-12-08 11:00'), 'submitted_at' => $this->ist('2026-12-08 11:20'),
            'lat' => 22.57, 'lng' => 88.36, 'distance_from_store_m' => 10]);
        // Mon 7 Dec: company holiday; someone else's record must not show up
        Holiday::create(['type' => 'once', 'date' => '2026-12-07', 'reason' => 'Festival']);
        $other = Employee::create(['name' => 'Priya', 'phone' => '9000000002', 'password' => 'x']);
        $this->record($other, 'in', '2026-12-09 09:00');

        $json = $this->history('2026-12')->assertOk()->json();

        $this->assertSame('2026-12', $json['month']);
        $this->assertSame('2026-12-10', $json['today']);
        $this->assertCount(31, $json['days']);

        $tue = $this->day($json, '2026-12-08');
        $this->assertSame('present', $tue['status']);
        $this->assertSame(40, $tue['late_min']);
        $this->assertSame($this->ist('2026-12-08 09:40')->getTimestampMs(), $tue['in']);
        $this->assertSame($this->ist('2026-12-08 19:05')->getTimestampMs(), $tue['out']);
        $this->assertSame(30, $tue['break_min']);
        $this->assertSame('lunch', $tue['breaks'][0]['type']);
        $this->assertSame(9 * 60 + 25 - 30, $tue['worked_min']);
        $this->assertSame(12.5, $tue['km']);
        $this->assertSame(1, $tue['visits']);
        $this->assertEquals(1840, $tue['orders']);
        $this->assertCount(1, $tue['sessions']);

        $this->assertSame('off', $this->day($json, '2026-12-07')['status']);
        $this->assertSame('Festival', $this->day($json, '2026-12-07')['off_reason']);
        $this->assertSame('absent', $this->day($json, '2026-12-09')['status']);   // Priya's check-in isn't Rahul's
        $this->assertNull($this->day($json, '2026-12-11')['status']);             // future → blank, not absent

        $this->assertSame(1, $json['counts']['present']);
        $this->assertSame(1, $json['counts']['late']);
        $this->assertGreaterThanOrEqual(1, $json['counts']['off']);
    }

    public function test_default_month_is_this_month_and_days_before_joining_are_blank(): void
    {
        $this->rahul->forceFill(['created_at' => Carbon::parse('2026-12-05 08:00', 'Asia/Kolkata')])->save();

        $json = $this->history()->assertOk()->json();

        $this->assertSame('2026-12', $json['month']);
        $this->assertNull($this->day($json, '2026-12-04')['status']);
        $this->assertNotNull($this->day($json, '2026-12-09')['status']);
    }

    public function test_worked_on_a_holiday_is_an_extra_day(): void
    {
        Holiday::create(['type' => 'once', 'date' => '2026-12-07', 'reason' => 'Festival']);
        $this->record($this->rahul, 'in', '2026-12-07 10:00');
        $this->record($this->rahul, 'out', '2026-12-07 14:00');

        $mon = $this->day($this->history('2026-12')->assertOk()->json(), '2026-12-07');

        $this->assertTrue($mon['extra_day']);
        $this->assertNull($mon['late_min']);   // no duty hours on an off day
    }

    public function test_bad_month_is_rejected(): void
    {
        $this->history('2026-13')->assertStatus(422);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('http://'.config('app.api_domain').'/attendance/history', ['X-App-Version' => '12'])->assertUnauthorized();
    }
}
