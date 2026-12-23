<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Holiday;
use App\Reports\AttendanceSheet;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 15.6: monthly attendance sheet (data from the doc; page = Blade). */
class AttendanceSheetTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private function ist(string $time): Carbon
    {
        return Carbon::parse($time, 'Asia/Kolkata')->utc();
    }

    private function punch(Employee $e, string $type, string $at): void
    {
        $e->attendances()->create(['uuid' => (string) Str::uuid(), 'type' => $type, 'at' => $this->ist($at), 'lat' => 22.57, 'lng' => 88.36]);
    }

    public function test_month_grid_codes_and_totals(): void
    {
        $this->travelTo($this->ist('2026-12-10 08:00'));   // Thursday, before duty
        $rahul = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x',
            'created_at' => $this->ist('2026-11-20 10:00')]);
        $priya = Employee::create(['name' => 'Priya', 'phone' => '9000000002', 'password' => 'x',
            'created_at' => $this->ist('2026-12-05 10:00')]);

        $this->punch($rahul, 'in', '2026-12-01 09:05');
        $this->punch($rahul, 'out', '2026-12-01 18:00');   // P
        $this->punch($rahul, 'in', '2026-12-02 09:40');
        $this->punch($rahul, 'out', '2026-12-02 18:00');   // L (late 40)
        $this->punch($rahul, 'in', '2026-12-04 09:00');
        $this->punch($rahul, 'out', '2026-12-04 12:00');   // H (3 h)
        Holiday::create(['type' => 'once', 'date' => '2026-12-07', 'employee_id' => $rahul->id, 'reason' => 'Sick']); // L

        $sheet = AttendanceSheet::build('2026-12');
        $rows = collect($sheet['rows'])->keyBy(fn ($r) => $r['employee']->name);
        $codes = fn (string $name) => array_column($rows[$name]['cells'], 'code');

        // Dec 1–10: Tue P, Wed LT (late), Thu A, Fri H, Sat A, Sun O, Mon L (leave), Tue–Wed A, Thu (today, not yet) blank
        $this->assertSame(['P', 'LT', 'A', 'H', 'A', 'O', 'L', 'A', 'A', ''], array_slice($codes('Rahul'), 0, 10));
        $this->assertSame('', $codes('Rahul')[10]);                                   // future
        $this->assertSame(
            ['present' => 2, 'late' => 1, 'half_day' => 1, 'absent' => 4, 'off' => 1, 'leave' => 1, 'worked_min' => 535 + 500 + 180],
            $rows['Rahul']['totals'],
        );

        // Priya added on Dec 5 → blank before, absent after
        $this->assertSame(['', '', '', '', 'A', 'O', 'A'], array_slice($codes('Priya'), 0, 7));   // Rahul's leave isn't hers
        $this->assertCount(31, $sheet['days']);
        $this->assertSame('Weekly off', $sheet['days']['2026-12-06']);          // seeded rule (Step 11.6)
        $this->assertNull($sheet['days']['2026-12-07']);                        // leave doesn't tint the column
    }

    public function test_sheet_page_and_permissions(): void
    {
        $this->seed(RoleSeeder::class);
        $this->travelTo($this->ist('2026-12-10 12:00'));
        $rahul = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x', 'created_at' => $this->ist('2026-11-20 10:00')]);
        $this->punch($rahul, 'in', '2026-12-01 09:05');
        $this->punch($rahul, 'out', '2026-12-01 18:00');

        $this->actingAs($this->staff('hr'));
        $this->get($this->adminUrl('attendance/sheet'))->assertOk()
            ->assertSee('Attendance sheet — December 2026')->assertSee('Rahul')->assertSee('<span class="ac P">P</span>', false)
            ->assertSee('Print / Save as PDF');
        $this->get($this->adminUrl('attendance/sheet?month=2026-11'))->assertOk()->assertSee('November 2026');
        $this->get($this->adminUrl('attendance/sheet?month=2027-01'))->assertNotFound();   // future
        $this->get($this->adminUrl('attendance/sheet?month=2026-13'))->assertNotFound();

        $this->actingAs($this->staff('website_editor'));
        $this->get($this->adminUrl('attendance/sheet'))->assertForbidden();
    }
}
