<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiLocationTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        $this->employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        Sanctum::actingAs($this->employee);
    }

    private function point(array $override = []): array
    {
        return array_merge([
            'lat' => 22.5726, 'lng' => 88.3639, 'accuracy' => 8, 'speed' => 5, 'bearing' => 90,
            'activity' => 'vehicle', 'battery' => 80, 'is_mock' => false,
            'recorded_at' => now()->subMinute()->getTimestampMs(),
        ], $override);
    }

    private function upload(array $points)
    {
        return $this->postJson('http://'.config('app.api_domain').'/locations/batch', ['points' => $points]);
    }

    public function test_stores_points_and_updates_live_position(): void
    {
        $this->upload([
            $this->point(),
            $this->point(['lat' => 22.58, 'recorded_at' => now()->getTimestampMs()]),
        ])->assertOk()->assertJson(['received' => 2, 'stored' => 2]);

        $this->assertEquals(22.58, (float) $this->employee->fresh()->last_lat);
    }

    public function test_duplicate_upload_is_ignored(): void
    {
        $points = [$this->point()];

        $this->upload($points)->assertJson(['stored' => 1]);
        $this->upload($points)->assertOk()->assertJson(['stored' => 0]);
    }

    public function test_bad_points_are_filtered_not_rejected(): void
    {
        $this->upload([
            $this->point(),
            $this->point(['accuracy' => 500, 'recorded_at' => now()->subMinutes(2)->getTimestampMs()]),
            $this->point(['recorded_at' => now()->addHour()->getTimestampMs()]),
            $this->point(['recorded_at' => now()->subDays(30)->getTimestampMs()]),
        ])->assertOk()->assertJson(['received' => 4, 'stored' => 1]);
    }

    public function test_offline_backlog_does_not_move_live_position_back(): void
    {
        $this->upload([$this->point(['lat' => 22.60])]);
        $this->upload([$this->point(['lat' => 22.50, 'recorded_at' => now()->subHour()->getTimestampMs()])]);

        $this->assertEquals(22.60, (float) $this->employee->fresh()->last_lat);
    }

    public function test_mock_location_raises_one_alert_per_hour(): void
    {
        $this->upload([$this->point(['is_mock' => true])]);
        $this->upload([$this->point(['is_mock' => true, 'recorded_at' => now()->getTimestampMs()])]);

        $this->assertEquals(1, Alert::where('type', 'mock_location')->count());
    }

    public function test_low_battery_only_from_fresh_point(): void
    {
        $this->upload([$this->point(['battery' => 5, 'recorded_at' => now()->subMinutes(30)->getTimestampMs()])]);
        $this->assertEquals(0, Alert::where('type', 'low_battery')->count());

        $this->upload([$this->point(['battery' => 5])]);
        $this->assertEquals(1, Alert::where('type', 'low_battery')->count());
    }

    public function test_alert_uses_event_time(): void
    {
        $at = now()->subHours(3);
        $this->upload([$this->point(['is_mock' => true, 'recorded_at' => $at->getTimestampMs()])]);

        $this->assertEquals($at->timestamp, Alert::first()->occurred_at->timestamp);
    }

    public function test_alert_dedupe_key(): void
    {
        $this->employee->raiseAlert('visit_far_from_store', 'Far', key: 'visit:1');
        $this->employee->raiseAlert('visit_far_from_store', 'Far', key: 'visit:1');
        $this->employee->raiseAlert('visit_far_from_store', 'Far', key: 'visit:2');

        $this->assertEquals(2, Alert::where('type', 'visit_far_from_store')->count());
    }

    public function test_heartbeat_points_allow_wider_accuracy(): void
    {
        $this->upload([
            $this->point(['accuracy' => 80, 'is_heartbeat' => true]),
            $this->point(['accuracy' => 80, 'recorded_at' => now()->subMinutes(2)->getTimestampMs()]),
            $this->point(['accuracy' => 150, 'is_heartbeat' => true, 'recorded_at' => now()->subMinutes(3)->getTimestampMs()]),
        ])->assertOk()->assertJson(['received' => 3, 'stored' => 1]);
    }

    public function test_malformed_batch_rejected(): void
    {
        $this->upload([['lat' => 'abc']])->assertUnprocessable();
    }
}
