<?php

namespace Tests\Feature;

use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\Attendance;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role, array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => $role, 'email' => $role.'@test.local', 'password' => 'password-123456',
        ]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_inactive_staff_cannot_access_panel(): void
    {
        $user = $this->staff('manager', ['is_active' => false]);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_non_super_admin_cannot_edit_or_delete_super_admin(): void
    {
        $admin = $this->staff('super_admin');
        $manager = $this->staff('manager');

        $this->assertFalse($manager->can('update', $admin));
        $this->assertFalse($manager->can('delete', $admin));
    }

    public function test_admin_reset_keeps_flag_and_self_change_clears_it(): void
    {
        $user = $this->staff('hr', ['must_change_password' => false]);

        $user->update(['password' => 'temporary-pass-1', 'must_change_password' => true]);
        $this->assertTrue($user->fresh()->must_change_password);

        $user->update(['password' => 'my-own-password-1']);
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_employee_changes_password_and_gets_new_token(): void
    {
        $employee = Employee::create([
            'name' => 'A', 'phone' => '9000000001', 'password' => 'temp1234', 'must_change_password' => true,
        ]);
        $token = $employee->createToken('phone')->plainTextToken;

        $newToken = $this->withToken($token)
            ->putJson('http://'.config('app.api_domain').'/password', [
                'current_password' => 'temp1234',
                'password' => 'newpass99',
                'password_confirmation' => 'newpass99',
            ])
            ->assertOk()
            ->json('token');

        $this->assertNotSame($token, $newToken);
        $this->assertFalse($employee->fresh()->must_change_password);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('http://'.config('app.api_domain').'/me')->assertUnauthorized();
    }

    public function test_password_gate_blocks_api_until_changed(): void
    {
        $api = 'http://'.config('app.api_domain');
        Sanctum::actingAs(Employee::create([
            'name' => 'A', 'phone' => '9000000001', 'password' => 'temp1234', 'must_change_password' => true,
        ]));

        $this->putJson("$api/fcm-token", ['fcm_token' => 'x'])
            ->assertForbidden()->assertJson(['code' => 'password_change_required']);
        $this->getJson("$api/me")->assertOk()->assertJsonPath('employee.must_change_password', true);
        $this->postJson("$api/consent", ['version' => config('tracker.privacy_version')])->assertNoContent();
    }

    public function test_first_login_staff_goes_through_mfa_setup_then_password_change(): void
    {
        $admin = 'http://'.config('app.admin_domain');
        $user = $this->staff('manager', ['must_change_password' => true]);
        $this->actingAs($user);

        // 1. Required 2FA not set up → Filament sends to MFA setup; ForcePasswordChange must let it through
        $setup = $this->get("$admin/")->assertRedirect()->headers->get('Location');
        $this->assertStringNotContainsString('profile', $setup);
        $this->get($setup)->assertOk();

        // 2. 2FA set up (column/setup per installed Filament MFA docs) → forced to the profile page
        $user->forceFill(['app_authentication_secret' => encrypt('JBSWY3DPEHPK3PXP')])->save();
        $this->get("$admin/")->assertRedirect(route('filament.admin.auth.profile'));
    }

    public function test_employee_actions_check_the_record_policy(): void
    {
        $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']); // per installed Shield version
        $this->seed(RoleSeeder::class);
        $employee = Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs($this->staff('sales_coordinator')); // employees: view only
        Livewire::test(ListEmployees::class)
            ->assertTableActionHidden('forceLogout', $employee)
            ->assertTableActionHidden('resetPassword', $employee);

        $this->actingAs($this->staff('hr'));                // employees: edit
        Livewire::test(ListEmployees::class)->assertTableActionVisible('forceLogout', $employee);
    }

    public function test_purge_anonymises_old_deactivated_employee(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $e = Employee::create(['name' => 'Ravi', 'phone' => '9000000001', 'password' => 'x', 'email' => 'r@x.test']);
        $recent = Employee::create(['name' => 'Asha', 'phone' => '9000000002', 'password' => 'x']);
        $e->update(['is_active' => false]);
        $recent->update(['is_active' => false]);
        $e->forceFill(['deactivated_at' => now()->subMonths(13)])->saveQuietly();

        Location::insert(['employee_id' => $e->id, 'lat' => 22.5, 'lng' => 88.3, 'accuracy' => 5,
            'recorded_at' => now(), 'received_at' => now()]);
        Storage::disk('local')->put('selfies/s.jpg', 'x');
        Storage::disk('public')->put('visits/p.jpg', 'x');
        Attendance::create(['uuid' => (string) Str::uuid(), 'employee_id' => $e->id, 'type' => 'in',
            'lat' => 22.5, 'lng' => 88.3, 'at' => now()->subYear(), 'selfie_path' => 'selfies/s.jpg']);
        $visit = Visit::create(['uuid' => (string) Str::uuid(), 'employee_id' => $e->id,
            'customer_id' => Customer::create(['name' => 'S', 'phone' => '9800000001'])->id, 'outcome' => 'order',
            'started_at' => now()->subYear(), 'submitted_at' => now()->subYear(), 'lat' => 22.5, 'lng' => 88.3,
            'total_amount' => 5000]);
        $visit->photos()->create(['path' => 'visits/p.jpg', 'source' => 'camera']);

        $this->artisan('tracker:purge-employee')->assertSuccessful();

        $e->refresh();
        $this->assertSame("Former employee #{$e->id}", $e->name);
        $this->assertNull($e->email);
        $this->assertSame(0, Location::where('employee_id', $e->id)->count());
        $this->assertSame(0, $visit->photos()->count());
        $this->assertNull(Attendance::sole()->selfie_path);
        Storage::disk('local')->assertMissing('selfies/s.jpg');
        Storage::disk('public')->assertMissing('visits/p.jpg');
        $this->assertEquals(5000, (float) $visit->fresh()->total_amount); // sales history kept
        $this->assertSame('Asha', $recent->fresh()->name);                // < 12 months: untouched
    }
}
