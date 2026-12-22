<?php

namespace Tests\Feature;

use App\Models\DailySummary;
use App\Models\Employee;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 14: live map (Blade + JSON endpoints instead of the doc's Filament page) and the Distance & time report. */
class LiveMapTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-04 11:00', 'Asia/Kolkata'));
        $this->employee = Employee::create(['name' => 'Rahul Das', 'phone' => '9000000001', 'password' => 'x']);
    }

    private function point(int $minutesAgo, float $lat, float $lng, bool $mock = false): void
    {
        $this->employee->locations()->create([
            'lat' => $lat, 'lng' => $lng, 'accuracy' => 8, 'is_mock' => $mock,
            'recorded_at' => now()->subMinutes($minutesAgo), 'received_at' => now(),
        ]);
    }

    private function punch(string $type, int $minutesAgo): void
    {
        $this->employee->attendances()->create(['uuid' => (string) Str::uuid(), 'type' => $type,
            'at' => now()->subMinutes($minutesAgo), 'lat' => 22.57, 'lng' => 88.36]);
    }

    private function row(): array
    {
        return $this->getJson($this->adminUrl('live-map/positions'))->assertOk()->json('employees.0');
    }

    public function test_only_allowed_roles_can_open_the_map(): void
    {
        foreach (['super_admin', 'manager', 'hr'] as $role) {
            $this->actingAs($this->staff($role, ['email' => "$role@x.test"]));
            $this->get($this->adminUrl('live-map'))->assertOk()->assertSee('Map not set up yet');
        }

        $this->actingAs($this->staff('website_editor'));
        $this->get($this->adminUrl('live-map'))->assertForbidden();
        $this->getJson($this->adminUrl('live-map/positions'))->assertForbidden();
        $this->getJson($this->adminUrl('live-map/route/'.$this->employee->id))->assertForbidden();
        $this->getJson($this->adminUrl('live-map/customers'))->assertForbidden();
        $this->get($this->adminUrl('/'))->assertDontSee('href="'.route('admin.live-map').'"', false);
    }

    public function test_google_is_loaded_only_with_a_key(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->get($this->adminUrl('live-map'))->assertDontSee('"key":"', false);

        config(['services.google_maps.js_key' => 'AIzaTEST']);
        $this->get($this->adminUrl('live-map'))->assertSee('"key":"AIzaTEST"', false);
    }

    public function test_positions_hide_positions_from_previous_days(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->employee->update(['last_lat' => 22.57, 'last_lng' => 88.36, 'last_seen_at' => now()->subDay()]);
        $row = $this->row();
        $this->assertSame(['off_duty', 'Not checked in', 'RD'], [$row['status'], $row['label'], $row['initials']]);
        $this->assertNull($row['lat']);
    }

    public function test_positions_show_working_employee(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->punch('in', 60);
        $this->employee->update(['last_lat' => 22.58, 'last_lng' => 88.37, 'last_speed' => 8.0, 'last_seen_at' => now()->subMinute()]);
        DailySummary::create(['employee_id' => $this->employee->id, 'date' => '2026-12-04', 'distance_m' => 12345, 'stop_count' => 3]);
        $row = $this->row();
        $this->assertSame(['moving', 'fresh', 22.58, 12.3, 3], [$row['status'], $row['fresh'], $row['lat'], $row['km'], $row['stops']]);
    }

    public function test_active_alert_badge(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->punch('in', 60);
        $this->employee->update(['last_lat' => 22.58, 'last_lng' => 88.37, 'last_speed' => 0, 'last_seen_at' => now()->subMinute()]);
        $this->employee->raiseAlert('gps_off', 'Location turned off on the phone', dedupeMinutes: 10);
        $this->assertSame('gps_off', $this->row()['badge']);
    }

    public function test_checked_out_employee_has_no_marker(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->punch('in', 180);
        $this->punch('out', 60);
        $this->employee->update(['last_lat' => 22.58, 'last_lng' => 88.37, 'last_seen_at' => now()->subHour()]);
        $row = $this->row();
        $this->assertSame(['off_duty', 'Off duty'], [$row['status'], $row['label']]);
        $this->assertNull($row['lat']);
    }

    public function test_route_skips_fake_gps_and_jumps(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->point(30, 22.5700, 88.3600);
        $this->point(29, 22.5710, 88.3610);
        $this->point(28, 23.5000, 88.3610, mock: true);      // fake GPS
        $this->point(27, 22.9000, 88.3610);                  // 36 km in 1 min = jump
        $this->point(26, 22.5720, 88.3620);

        $route = $this->getJson($this->adminUrl('live-map/route/'.$this->employee->id.'?date=2026-12-04'))->assertOk()->json();
        $this->assertSame([22.57, 22.571, 22.572], array_column($route['points'], 0));

        // Other day: nothing; bad date: 422
        $this->getJson($this->adminUrl('live-map/route/'.$this->employee->id.'?date=2026-12-03'))->assertJsonPath('points', []);
        $this->getJson($this->adminUrl('live-map/route/'.$this->employee->id.'?date=yesterday'))->assertStatus(422);
    }

    public function test_distance_report_lists_totals_and_groups(): void
    {
        $other = Employee::create(['name' => 'Asha Roy', 'phone' => '9000000002', 'password' => 'x']);
        foreach (['2026-12-02' => 10000, '2026-12-03' => 20000] as $date => $m) {
            DailySummary::create(['employee_id' => $this->employee->id, 'date' => $date, 'distance_m' => $m, 'moving_sec' => 3600, 'stopped_sec' => 1800, 'stop_count' => 2]);
        }
        DailySummary::create(['employee_id' => $other->id, 'date' => '2026-12-03', 'distance_m' => 5000, 'mock_points' => 4]);
        DailySummary::create(['employee_id' => $other->id, 'date' => '2026-11-01', 'distance_m' => 99000]);   // outside the default 7 days

        $this->actingAs($this->staff('manager'));
        $this->get($this->adminUrl('reports/distance'))->assertOk()
            ->assertSee('Rahul Das')->assertSee('Asha Roy')
            ->assertSee('35.0 km')                    // total of the 3 rows in range
            ->assertDontSee('99.0 km')
            ->assertSee('Total · 3 days');

        // Employee filter + grouping (per-employee totals row)
        $this->get($this->adminUrl('reports/distance?employee='.$this->employee->id))->assertSee('30.0 km')->assertDontSee('Asha Roy</div>', false);
        $this->get($this->adminUrl('reports/distance?group=1'))->assertSee('Rahul Das · 2 days')->assertSee('Asha Roy · 1 day');

        // Custom range picks up the old row
        $this->get($this->adminUrl('reports/distance?from=2026-11-01&to=2026-11-30'))->assertSee('99.0 km')->assertDontSee('Rahul Das</div>', false);

        $this->actingAs($this->staff('website_editor'));
        $this->get($this->adminUrl('reports/distance'))->assertForbidden();
    }
}
