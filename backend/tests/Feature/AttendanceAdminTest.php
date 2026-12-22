<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 11: holidays & leave CRUD, daily attendance page, add-record, private selfie route (Blade, no Filament). */
class AttendanceAdminTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_selfie_route_needs_attendance_permission(): void
    {
        Storage::fake('local');
        $e = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        $a = $e->attendances()->create(['uuid' => (string) Str::uuid(), 'type' => 'in', 'at' => now(), 'lat' => 22.57, 'lng' => 88.36,
            'selfie_path' => UploadedFile::fake()->image('s.jpg')->store('attendance', 'local')]);
        $url = $this->adminUrl('attendance-selfie/'.$a->id);

        $this->get($url)->assertForbidden();                                              // not logged in
        $this->actingAs($this->staff('website_editor'))->get($url)->assertForbidden();    // no attendance permission
        $this->actingAs($this->staff('super_admin'))->get($url)->assertOk();
    }

    public function test_hr_can_create_a_holiday(): void
    {
        $this->actingAs($this->staff('hr'));

        $this->post($this->adminUrl('holidays'), [
            'type' => 'once', 'date' => '2026-12-25', 'reason' => 'Christmas',
        ])->assertRedirect();

        $this->assertDatabaseHas('holidays', ['reason' => 'Christmas', 'type' => 'once', 'employee_id' => null]);
    }

    public function test_view_only_staff_cannot_add_or_remove_holidays(): void
    {
        $christmas = Holiday::create(['type' => 'once', 'date' => '2026-12-25', 'reason' => 'Christmas']);
        $this->actingAs($this->staff('manager'));   // holiday: view only

        $this->post($this->adminUrl('holidays'), ['type' => 'once', 'date' => '2026-12-26', 'reason' => 'Boxing Day'])
            ->assertForbidden();
        $this->delete($this->adminUrl('holidays/'.$christmas->id))->assertForbidden();

        $this->assertSame(2, Holiday::count());   // seeded Sunday + Christmas
    }

    public function test_a_weekly_rule_in_force_cannot_be_edited_or_deleted(): void
    {
        $sunday = Holiday::where('type', 'weekly')->sole();   // seeded, valid_from 2000-01-01 → locked
        $this->assertTrue($sunday->isLocked());
        $this->actingAs($this->staff('hr'));

        $this->put($this->adminUrl('holidays/'.$sunday->id), ['type' => 'weekly', 'day_of_week' => 0, 'valid_from' => '2030-01-01', 'reason' => 'x'])
            ->assertForbidden();
        $this->delete($this->adminUrl('holidays/'.$sunday->id))->assertForbidden();
    }

    public function test_leave_is_not_absent_and_only_for_that_employee(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 20:00', 'Asia/Kolkata'));   // Friday
        $rahul = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x', 'created_at' => now()->subMonth()]);
        $priya = Employee::create(['name' => 'Priya', 'phone' => '9000000002', 'password' => 'x', 'created_at' => now()->subMonth()]);
        Holiday::create(['type' => 'once', 'date' => '2026-12-04', 'employee_id' => $rahul->id, 'reason' => 'Sick']);

        $days = Employee::attendanceDays('2026-12-04', '2026-12-06');

        $this->assertSame(['leave', 'Sick'], [$days[$rahul->id]['days']['2026-12-04']['status'], $days[$rahul->id]['days']['2026-12-04']['off_reason']]);
        $this->assertSame('absent', $days[$priya->id]['days']['2026-12-04']['status']);
        $this->assertNull($days[$priya->id]['days']['2026-12-05']);                      // future: blank
    }

    public function test_daily_page_shows_statuses(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 20:00', 'Asia/Kolkata'));
        $present = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x', 'created_at' => now()->subMonth()]);
        $absent = Employee::create(['name' => 'Priya', 'phone' => '9000000002', 'password' => 'x', 'created_at' => now()->subMonth()]);
        $present->attendances()->createMany([
            ['uuid' => (string) Str::uuid(), 'type' => 'in', 'at' => Carbon::parse('2026-12-04 09:05', 'Asia/Kolkata')->utc(), 'lat' => 22.5, 'lng' => 88.3],
            ['uuid' => (string) Str::uuid(), 'type' => 'out', 'at' => Carbon::parse('2026-12-04 18:30', 'Asia/Kolkata')->utc(), 'lat' => 22.5, 'lng' => 88.3],
        ]);

        $this->actingAs($this->staff('hr'))
            ->get($this->adminUrl('attendance?date=2026-12-04'))
            ->assertOk()->assertSee('Rahul')->assertSee('Present')->assertSee('Priya')->assertSee('Absent');
    }

    public function test_hr_adds_a_record_by_hand(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 09:00', 'Asia/Kolkata'));
        $e = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x']);
        $staff = $this->staff('hr');

        $this->actingAs($staff)->post($this->adminUrl('attendance'), [
            'employee_id' => $e->id, 'date' => '2026-12-04', 'type' => 'in', 'time' => '09:10',
            'note' => 'Phone broken, confirmed on call',
        ])->assertRedirect();

        $a = Attendance::sole();
        $this->assertSame('admin', $a->source);
        $this->assertSame($staff->id, $a->created_by_user_id);
        $this->assertSame('2026-12-04 09:10:00', $a->at->tz('Asia/Kolkata')->format('Y-m-d H:i:s'));
    }
}
