<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Stop;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 18b: Staff, Roles, Field employees pages (Blade, replaces Filament resources). */
class AdminPeopleTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    // ---------- Staff ----------

    public function test_staff_list_access_search_and_filter(): void
    {
        $admin = $this->staff('super_admin', ['name' => 'Arjun Mehra']);
        $this->staff('hr', ['name' => 'Shalini Verma']);

        $this->actingAs($admin)->get($this->adminUrl('staff'))->assertOk()
            ->assertSee('Arjun Mehra')->assertSee('Shalini Verma')->assertSee('Invite staff');
        $this->get($this->adminUrl('staff?q=shalini'))->assertSee('hr@test.local')->assertDontSee('super_admin@test.local');
        $this->get($this->adminUrl('staff?role=hr'))->assertSee('hr@test.local')->assertDontSee('super_admin@test.local');

        $this->actingAs(User::where('name', 'Shalini Verma')->first())->get($this->adminUrl('staff'))->assertForbidden();
    }

    public function test_invite_staff_validates_and_creates_with_temporary_password(): void
    {
        $this->actingAs($this->staff('super_admin'));

        $this->post($this->adminUrl('staff'), ['name' => '', 'email' => 'not-an-email', 'role' => 'hr'])
            ->assertSessionHasErrors(['name', 'email']);

        $this->post($this->adminUrl('staff'), ['name' => 'Dev Malhotra', 'email' => 'dev@test.local', 'role' => 'sales_coordinator', 'is_active' => '1'])
            ->assertRedirect()->assertSessionHas('temp_password');

        $dev = User::where('email', 'dev@test.local')->sole();
        $this->assertTrue($dev->must_change_password);
        $this->assertTrue($dev->hasRole('sales_coordinator'));
        $this->assertTrue(password_verify(session('temp_password')[2], $dev->password));
    }

    public function test_only_super_admin_manages_super_admins(): void
    {
        Role::findByName('manager', 'web')->givePermissionTo(['ViewAny:User', 'Create:User', 'Update:User']);
        $super = $this->staff('super_admin');
        $manager = $this->staff('manager');
        $this->actingAs($manager);

        $this->get($this->adminUrl('staff'))->assertOk();
        $this->put($this->adminUrl("staff/{$super->id}"), ['name' => 'X', 'email' => $super->email, 'role' => 'super_admin'])->assertForbidden();
        $this->post($this->adminUrl('staff'), ['name' => 'Y', 'email' => 'y@test.local', 'role' => 'super_admin'])->assertSessionHasErrors('role');
    }

    public function test_cannot_change_own_role_or_deactivate_self(): void
    {
        $me = $this->staff('super_admin');
        $this->actingAs($me);

        $this->put($this->adminUrl("staff/{$me->id}"), ['name' => 'Me', 'email' => $me->email, 'role' => 'hr', 'is_active' => '1'])
            ->assertSessionHasErrors('role');
        $this->assertTrue($me->fresh()->hasRole('super_admin'));

        $this->put($this->adminUrl("staff/{$me->id}"), ['name' => 'Renamed', 'email' => $me->email, 'role' => 'super_admin', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $me->fresh()->name);
    }

    public function test_reset_staff_password_and_2fa(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $hr = $this->staff('hr');

        $this->post($this->adminUrl("staff/{$hr->id}/reset"))->assertRedirect()->assertSessionHas('temp_password');

        $hr->refresh();
        $this->assertTrue($hr->must_change_password);
        $this->assertNull($hr->two_factor_secret);
        $this->assertFalse($hr->hasTwoFactorSetUp());
    }

    // ---------- Roles ----------

    public function test_roles_matrix_view_and_save(): void
    {
        $this->actingAs($this->staff('super_admin'));

        $this->get($this->adminUrl('roles?role=hr'))->assertOk()->assertSee('Roles &amp; permissions', false)
            ->assertSee('People and attendance')->assertSee('name="perms[visit][view]"', false);

        // hr: add visit view, drop employee create (seeded: employee view/create/update)
        $this->put($this->adminUrl('roles/'.Role::findByName('hr', 'web')->id), ['perms' => [
            'employee' => ['view' => '1', 'edit' => '1'],
            'visit' => ['view' => '1'],
        ]])->assertRedirect($this->adminUrl('roles?role=hr'));

        $hr = Role::findByName('hr', 'web');
        $this->assertTrue($hr->hasPermissionTo('ViewAny:Visit'));
        $this->assertTrue($hr->hasPermissionTo('View:Visit'));
        $this->assertTrue($hr->hasPermissionTo('Update:Employee'));
        $this->assertFalse($hr->hasPermissionTo('Create:Employee'));

        $this->put($this->adminUrl('roles/'.Role::findByName('super_admin', 'web')->id), ['perms' => []])->assertStatus(422);
    }

    public function test_new_role_and_access(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->post($this->adminUrl('roles'), ['name' => 'Area Manager'])->assertRedirect($this->adminUrl('roles?role=area_manager'));
        $this->assertNotNull(Role::findByName('area_manager', 'web'));
        $this->post($this->adminUrl('roles'), ['name' => 'area manager'])->assertSessionHasErrors('name');

        $this->actingAs($this->staff('manager'))->get($this->adminUrl('roles'))->assertForbidden();
    }

    // ---------- Field employees ----------

    public function test_employee_list_access_and_search(): void
    {
        Employee::create(['name' => 'Priya Patil', 'phone' => '9000000001', 'employee_code' => 'FE-101', 'password' => 'x']);
        Employee::create(['name' => 'Anil Deshmukh', 'phone' => '9000000002', 'employee_code' => 'FE-102', 'password' => 'x', 'is_active' => false]);

        $this->actingAs($this->staff('manager'))->get($this->adminUrl('employees'))->assertOk()
            ->assertSee('Priya Patil')->assertSee('Anil Deshmukh')->assertSee('New employee');
        $this->get($this->adminUrl('employees?q=FE-102'))->assertSee('Anil Deshmukh')->assertDontSee('Priya Patil');
        $this->get($this->adminUrl('employees?q=9000000001'))->assertSee('Priya Patil')->assertDontSee('Anil Deshmukh');
        $this->get($this->adminUrl('employees?active=0'))->assertSee('Anil Deshmukh')->assertDontSee('Priya Patil');

        $this->actingAs($this->staff('sales_coordinator'))->get($this->adminUrl('employees'))->assertOk()->assertDontSee('id="newBtn"', false);
        $this->actingAs($this->staff('website_editor'))->get($this->adminUrl('employees'))->assertForbidden();
    }

    public function test_create_employee_validates_and_saves(): void
    {
        Employee::create(['name' => 'Priya', 'phone' => '9000000001', 'password' => 'x']);
        $this->actingAs($this->staff('hr'));
        $valid = ['name' => 'Ritesh Kadam', 'phone' => '+91 90000 00002', 'employee_code' => 'FE-113',
            'duty_start' => '09:00', 'duty_end' => '18:00', 'password' => 'Kmrt-4821-wqpz', 'is_active' => '1'];

        $this->post($this->adminUrl('employees'), ['phone' => '91 9000000001'] + $valid)->assertSessionHasErrors('phone');
        $this->post($this->adminUrl('employees'), ['duty_end' => '08:00'] + $valid)->assertSessionHasErrors('duty_end');

        $response = $this->post($this->adminUrl('employees'), $valid);
        $response->assertSessionHasNoErrors();
        $e = Employee::where('phone', '9000000002')->sole();
        $response->assertRedirect($this->adminUrl("employees/{$e->id}"))->assertSessionHas('temp_password');
        $this->assertTrue($e->must_change_password);
        $this->assertContains($e->color, Employee::COLORS);
        $this->assertSame('09:00', substr($e->duty_start, 0, 5));

        $this->actingAs($this->staff('sales_coordinator'))->post($this->adminUrl('employees'), ['phone' => '9000000003'] + $valid)->assertForbidden();
    }

    public function test_update_deactivate_and_reset_employee(): void
    {
        $e = Employee::create(['name' => 'Priya', 'phone' => '9000000001', 'password' => 'x']);
        $e->createToken('phone');
        $this->actingAs($this->staff('manager'));

        $this->put($this->adminUrl("employees/{$e->id}"), ['name' => 'Priya Patil', 'phone' => '9000000001', 'duty_start' => '10:00',
            'duty_end' => '19:00', 'color' => Employee::COLORS[2], 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['Priya Patil', Employee::COLORS[2]], [$e->fresh()->name, $e->fresh()->color]);

        $this->post($this->adminUrl("employees/{$e->id}/reset-password"))->assertSessionHas('temp_password');
        $this->assertTrue($e->fresh()->must_change_password);
        $this->assertSame(0, $e->tokens()->count());   // password change signs the app out

        $this->put($this->adminUrl("employees/{$e->id}/active"), ['is_active' => '0'])->assertRedirect();
        $this->assertFalse($e->fresh()->is_active);
        $this->assertNotNull($e->fresh()->deactivated_at);
    }

    public function test_employee_page_shows_day_summary_timeline_and_visits(): void
    {
        $e = Employee::create(['name' => 'Priya Patil', 'phone' => '9000000001', 'password' => 'x', 'last_battery' => 12]);
        $customer = Customer::create(['name' => 'Laxmi General Stores', 'phone' => '9800000001']);
        $at = now('Asia/Kolkata')->setTime(11, 20)->utc();
        Visit::create(['uuid' => (string) Str::uuid(), 'employee_id' => $e->id, 'customer_id' => $customer->id, 'outcome' => 'order',
            'started_at' => $at->copy()->subMinutes(10), 'submitted_at' => $at, 'lat' => 18.5, 'lng' => 73.8, 'total_amount' => 43500, 'paid_amount' => 30000]);
        Stop::create(['employee_id' => $e->id, 'lat' => 18.5, 'lng' => 73.8, 'address' => 'Paud Road',
            'start_at' => $at->copy()->subHour(), 'end_at' => $at->copy()->subMinutes(38), 'duration_sec' => 1320]);
        $e->dailySummaries()->create(['date' => now('Asia/Kolkata')->toDateString(), 'distance_m' => 23400, 'moving_sec' => 11520, 'stop_count' => 9]);

        $this->actingAs($this->staff('manager'))->get($this->adminUrl("employees/{$e->id}"))->assertOk()
            ->assertSee('23.4 km')->assertSee('3 h 12 m')
            ->assertSee('Stopped · 22 min')->assertSee('Paud Road')
            ->assertSee('Visit · Laxmi General Stores')->assertSee('₹43,500 · paid ₹30,000')
            ->assertSee('battery_alert')->assertSee('id="editBtn"', false);
    }
}
