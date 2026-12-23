<?php

namespace Tests\Feature;

use App\Models\DailySummary;
use App\Models\Employee;
use App\Models\Holiday;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 14/15: dashboard cards with real data, each card only for roles that can see its page. */
class DashboardTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-10 11:00', 'Asia/Kolkata'));   // Thursday
    }

    public function test_cards_show_real_numbers_for_super_admin(): void
    {
        $rahul = Employee::create(['name' => 'Rahul Das', 'phone' => '9000000001', 'password' => 'x', 'created_at' => now()->subMonth()]);
        Employee::create(['name' => 'Asha Roy', 'phone' => '9000000002', 'password' => 'x', 'created_at' => now()->subMonth()]);
        $rahul->attendances()->create(['uuid' => (string) Str::uuid(), 'type' => 'in', 'at' => now()->subHour(), 'lat' => 22.57, 'lng' => 88.36]);
        $rahul->update(['last_lat' => 22.58, 'last_lng' => 88.37, 'last_speed' => 8.0, 'last_seen_at' => now()->subMinute()]);
        $rahul->raiseAlert('gps_off', 'Location turned off on the phone', dedupeMinutes: 10);
        DailySummary::create(['employee_id' => $rahul->id, 'date' => '2026-12-10', 'distance_m' => 42300]);
        Holiday::create(['type' => 'once', 'date' => '2026-12-25', 'reason' => 'Christmas']);

        $this->actingAs($this->staff('super_admin'));
        $this->get($this->adminUrl('/'))->assertOk()
            ->assertSee('On duty now')->assertSee('of 2 field employees')
            ->assertSee('42.3')                                   // team km today
            ->assertSee('Alerts open now')->assertSee('Location turned off · since')
            ->assertSee('Attendance today')->assertSee('1 of 2 expected')
            ->assertSee('Christmas')->assertSee('15 days')
            ->assertSee('Field team')->assertSee('Rahul Das')
            ->assertSee('1 high alert need a look.');
    }

    public function test_cards_follow_role_permissions(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->get($this->adminUrl('/'))->assertOk()
            ->assertDontSee('On duty now')->assertDontSee('Team distance')->assertDontSee('Alerts open now')
            ->assertDontSee('Attendance today')->assertDontSee('Snapshot')->assertDontSee('Employees currently on duty');

        $this->actingAs($this->staff('sales_coordinator'));
        $this->get($this->adminUrl('/'))->assertOk()
            ->assertSee('Snapshot')->assertSee('Order value')->assertSee('Collected today')
            ->assertDontSee('Attendance today')->assertDontSee('Employees currently on duty');

        $this->actingAs($this->staff('hr'));
        $this->get($this->adminUrl('/'))->assertOk()
            ->assertSee('Attendance today')->assertSee('Late check-ins')->assertSee('Team distance')->assertDontSee('Snapshot');
    }
}
