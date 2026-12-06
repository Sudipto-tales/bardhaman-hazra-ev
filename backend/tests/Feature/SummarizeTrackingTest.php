<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Stop;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class SummarizeTrackingTest extends TestCase
{
    use RefreshDatabase;

    /** $minutes of points every 10 s at one place, starting at local time $from. */
    private function stay(Employee $employee, string $from, int $minutes, array $extra = []): void
    {
        $start = Carbon::parse($from, 'Asia/Kolkata')->utc();
        $rows = [];
        for ($sec = 0; $sec <= $minutes * 60; $sec += 10) {
            $rows[] = $extra + [
                'employee_id' => $employee->id, 'lat' => 22.57, 'lng' => 88.36, 'accuracy' => 5,
                'is_mock' => false, 'recorded_at' => $start->copy()->addSeconds($sec), 'received_at' => now(),
            ];
        }
        Location::insert($rows);
    }

    public function test_stop_crossing_midnight_is_split(): void
    {
        $employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        $this->stay($employee, '2026-12-01 23:50', 20);

        $this->artisan('tracker:summarize')->assertSuccessful();

        $this->assertEquals(2, Stop::count());
        $this->assertEquals(['2026-12-01', '2026-12-02'], DailySummary::orderBy('date')->pluck('date')->all());
        $this->assertTrue(Stop::orderBy('start_at')->first()->end_at->lte(Carbon::parse('2026-12-02', 'Asia/Kolkata')));
    }

    public function test_late_visit_names_stop_on_next_incremental_run(): void
    {
        $this->freezeTime();
        $employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        $this->stay($employee, '2026-12-01 10:00', 15, ['received_at' => now()->subMinutes(10)]); // not re-picked by run 2
        $this->artisan('tracker:summarize')->assertSuccessful();
        $this->assertNull(Stop::sole()->visit_id);

        $this->travel(5)->minutes();
        $store = Customer::create(['name' => 'S', 'phone' => '9800000001']);
        $visit = Visit::create([
            'uuid' => (string) Str::uuid(), 'employee_id' => $employee->id, 'customer_id' => $store->id,
            'outcome' => 'follow_up', 'lat' => 22.57, 'lng' => 88.36,
            'started_at' => Carbon::parse('2026-12-01 10:05', 'Asia/Kolkata')->utc(),
            'submitted_at' => Carbon::parse('2026-12-01 10:10', 'Asia/Kolkata')->utc(),
        ]);
        $this->artisan('tracker:summarize')->assertSuccessful(); // no new points, only the visit

        $this->assertSame($visit->id, Stop::sole()->visit_id);
        $this->assertSame($store->id, Stop::sole()->customer_id);
    }

    public function test_incremental_cursor_overlap_catches_rows_committed_during_previous_run(): void
    {
        $this->freezeTime();
        $employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        $this->artisan('tracker:summarize')->assertSuccessful(); // cursor = now

        // Row committed 30 s before the cursor, after the previous run's query
        $this->stay($employee, '2026-12-01 10:00', 10, ['received_at' => now()->subSeconds(30)]);
        $this->travel(5)->minutes();
        $this->artisan('tracker:summarize')->assertSuccessful();

        $this->assertEquals(1, DailySummary::where('date', '2026-12-01')->count());
    }

    public function test_builds_summary_and_stops_idempotently(): void
    {
        $employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        $start = Carbon::parse('2026-12-01 10:00', 'Asia/Kolkata')->utc();
        $row = fn (float $lng, int $sec) => [
            'employee_id' => $employee->id, 'lat' => 22.57, 'lng' => $lng, 'accuracy' => 5,
            'is_mock' => false, 'recorded_at' => $start->copy()->addSeconds($sec), 'received_at' => now(),
        ];

        $rows = [];
        for ($i = 0; $i <= 60; $i++) {
            $rows[] = $row(88.36, $i * 10);                       // 10 min at one place
        }
        for ($i = 1; $i <= 30; $i++) {
            $rows[] = $row(88.36 + $i * 0.000325, 600 + $i * 10); // drive east ~1 km
        }
        Location::insert($rows);

        $this->artisan('tracker:summarize', ['--date' => '2026-12-01'])->assertSuccessful();
        Stop::sole()->update(['address' => 'Kolkata']);
        $this->artisan('tracker:summarize', ['--date' => '2026-12-01'])->assertSuccessful();

        $summary = DailySummary::sole();
        $this->assertEquals(1, $summary->stop_count);
        $this->assertEqualsWithDelta(935, $summary->distance_m, 30); // 1 km minus ~67 m inside stop radius
        $this->assertSame('Kolkata', Stop::sole()->address);          // address kept on recompute
    }
}
