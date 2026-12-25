<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['attendance.office' => ['lat' => 22.5726, 'lng' => 88.3639, 'radius_m' => 200]]);
        $this->employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        Sanctum::actingAs($this->employee);
    }

    private function send(array $override = [])
    {
        $data = array_merge([
            'uuid' => (string) Str::uuid(), 'type' => 'in', 'at' => now()->getTimestampMs(),
            'lat' => 22.5726, 'lng' => 88.3639, 'accuracy' => 9, 'is_mock' => false,
            'location_at' => now()->getTimestampMs(), 'clock_suspect' => false,
        ], $override);

        return $this->post('http://'.config('app.api_domain').'/attendance', [
            'data' => json_encode($data),
        ], ['Accept' => 'application/json', 'X-App-Version' => '12']);   // ≥ tracker.min_app_version (Step 4)
    }

    public function test_check_in_records_distance(): void
    {
        $this->send(['lat' => 22.5826])->assertCreated();   // ~1.1 km north

        $this->assertEqualsWithDelta(1112, Attendance::sole()->distance_from_office_m, 5);
    }

    public function test_retry_is_idempotent(): void
    {
        $uuid = (string) Str::uuid();
        $id = $this->send(['uuid' => $uuid])->assertCreated()->json('id');
        $this->send(['uuid' => $uuid])->assertOk()->assertJsonPath('id', $id);
        $this->assertSame(1, Attendance::count());
    }

    public function test_check_in_and_check_out_need_no_photo(): void
    {
        $this->send()->assertCreated();                   // check-in, GPS only
        $this->send(['type' => 'out'])->assertCreated();  // check-out, GPS only
    }

    public function test_mock_location_raises_alert(): void
    {
        $this->send(['is_mock' => true])->assertCreated();
        $this->assertTrue(Alert::where('type', 'mock_location')->exists());
    }

    public function test_midnight_auto_checkout(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 10:00', 'Asia/Kolkata'));
        $this->send()->assertCreated();
        $this->artisan('attendance:auto-checkout')->assertSuccessful();
        $this->assertSame(1, Attendance::count());                 // same day: still working

        $this->travelTo(Carbon::parse('2026-12-05 00:20', 'Asia/Kolkata'));
        $this->artisan('attendance:auto-checkout')->assertSuccessful();
        $this->artisan('attendance:auto-checkout')->assertSuccessful(); // safe to run again

        $out = Attendance::where('source', 'auto')->sole();
        $this->assertSame('out', $out->type);
        $this->assertSame('2026-12-04 23:59:59', $out->at->tz('Asia/Kolkata')->format('Y-m-d H:i:s'));
    }

    public function test_break_needs_a_type_and_midnight_closes_an_open_break(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 10:00', 'Asia/Kolkata'));
        $this->send()->assertCreated();
        $this->send(['type' => 'break_start'])
            ->assertUnprocessable()->assertJsonValidationErrors('break_type');
        $this->send(['type' => 'break_start', 'break_type' => 'lunch'])->assertCreated();

        $this->getJson('http://'.config('app.api_domain').'/me')
            ->assertJsonPath('employee.attendance_today.break_type', 'lunch');

        $this->travelTo(Carbon::parse('2026-12-05 00:20', 'Asia/Kolkata'));
        $this->artisan('attendance:auto-checkout')->assertSuccessful();

        $this->assertSame(['break_end', 'out'], Attendance::where('source', 'auto')->orderBy('id')->pluck('type')->all());
    }

    public function test_check_out_during_a_break_is_not_closed_again_at_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 10:00', 'Asia/Kolkata'));
        $this->send()->assertCreated();
        $this->send(['type' => 'break_start', 'break_type' => 'tea', 'at' => now()->addHours(3)->getTimestampMs()])->assertCreated();
        $at = now()->addHours(8)->getTimestampMs();                  // 18:00: break_end + out in the same ms
        $this->send(['type' => 'out', 'at' => $at])->assertCreated();   // stored in either order (admin adds, retries)
        $this->send(['type' => 'break_end', 'at' => $at])->assertCreated();

        $this->travelTo(Carbon::parse('2026-12-04 19:00', 'Asia/Kolkata'));   // login on a new phone: not checked in
        $this->getJson('http://'.config('app.api_domain').'/me')
            ->assertJsonPath('employee.attendance_today.checked_in', false);

        $this->travelTo(Carbon::parse('2026-12-05 00:20', 'Asia/Kolkata'));
        $this->artisan('attendance:auto-checkout')->assertSuccessful();

        $this->assertSame(0, Attendance::where('source', 'auto')->count());
    }

    public function test_me_reports_checked_in_today(): void
    {
        $this->send()->assertCreated();

        $this->getJson('http://'.config('app.api_domain').'/me')
            ->assertJsonPath('employee.attendance_today.checked_in', true);
    }
}
