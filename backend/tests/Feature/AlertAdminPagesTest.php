<?php

namespace Tests\Feature;

use App\Models\Employee;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 12: Alerts admin page (Blade) + the shell bell. */
class AlertAdminPagesTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->employee = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x']);
    }

    public function test_alerts_page_lists_and_filters(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->employee->raiseAlert('gps_off', 'Location turned off on the phone', dedupeMinutes: 10);  // critical, active
        $this->employee->raiseAlert('late_check_in', 'Checked in 40 min late');                         // info event

        // Assert on the row message text (the filter dropdown always lists every type label).
        $this->get($this->adminUrl('alerts'))->assertOk()
            ->assertSee('Location turned off on the phone')
            ->assertSee('Checked in 40 min late')
            ->assertSee('Active');

        // Active-only hides the info event alert
        $this->get($this->adminUrl('alerts?active=1'))->assertOk()
            ->assertSee('Location turned off on the phone')
            ->assertDontSee('Checked in 40 min late');
    }

    public function test_alerts_page_needs_permission(): void
    {
        $this->actingAs($this->staff('sales_coordinator'));   // no alert permission (Step 7 matrix)
        $this->get($this->adminUrl('alerts'))->assertForbidden();
    }

    public function test_opening_the_page_marks_the_bell_read(): void
    {
        $staff = $this->staff('super_admin');
        $this->actingAs($staff);
        $this->employee->raiseAlert('gps_off', 'Location turned off on the phone', dedupeMinutes: 10);

        $this->assertSame(1, $staff->unreadNotifications()->count());
        $this->get($this->adminUrl('alerts'))->assertOk();
        $this->assertSame(0, $staff->fresh()->unreadNotifications()->count());
    }
}
