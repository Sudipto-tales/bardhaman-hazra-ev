<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Support\DisplayTime;
use App\Support\Settings;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 18e: Settings page (Blade) + config overrides. */
class AdminSettingsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /** Every editable field at its current value (what the browser posts), then $changes on top. */
    private function payload(array $changes = []): array
    {
        $data = [];
        foreach (Settings::editable() as $key => [, , $type]) {
            $v = Settings::value($key);
            data_set($data, $key, match ($type) {
                'bool' => $v ? '1' : '0',
                'emails' => implode(', ', $v ?? []),
                'office' => $v ?? ['lat' => '', 'lng' => '', 'radius_m' => 200],
                default => $v,
            });
        }
        foreach ($changes as $key => $value) {
            data_set($data, $key, $value);
        }

        return $data;
    }

    public function test_only_super_admin_sees_settings(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->get($this->adminUrl('settings'))->assertOk()
            ->assertSee('Record every (moving)')->assertSee('Privacy notice')->assertSee('Email critical alerts to');

        foreach (['manager', 'hr'] as $role) {
            $this->actingAs($this->staff($role, ['email' => "$role-x@test.local"]));
            $this->get($this->adminUrl('settings'))->assertForbidden();
            $this->put($this->adminUrl('settings'), $this->payload())->assertForbidden();
            $this->get($this->adminUrl('/'))->assertDontSee('href="'.route('admin.settings').'"', false);
        }
    }

    public function test_save_persists_overrides_config_and_records_history(): void
    {
        $admin = $this->staff('super_admin');
        $this->actingAs($admin);

        $this->put($this->adminUrl('settings'), $this->payload([
            'tracker.upload_every_min' => 5,
            'alerts.low_battery_pct' => 20,
            'alerts.email_critical' => '1',
            'alerts.email_to' => 'a@x.test, b@x.test',
            'attendance.office' => ['lat' => '18.52', 'lng' => '73.85', 'radius_m' => 300],
            'company.support_phone' => '+91 20 4000 1234',
        ]))->assertRedirect(route('admin.settings'))->assertSessionHas('toast', 'Settings saved');

        $this->assertSame(5, Setting::find('tracker.upload_every_min')->value);
        $this->assertSame(['a@x.test', 'b@x.test'], config('alerts.email_to'));
        $this->assertSame(['lat' => 18.52, 'lng' => 73.85, 'radius_m' => 300], config('attendance.office'));
        $this->assertSame(6, SettingChange::count());
        $this->assertSame($admin->id, SettingChange::first()->user_id);

        // A fresh boot reads the saved rows back into config() (what every feature uses)
        config(['tracker.upload_every_min' => 3, 'alerts.low_battery_pct' => 15]);
        Cache::flush();
        Settings::apply();
        $this->assertSame(5, config('tracker.upload_every_min'));
        $this->assertSame(20, config('alerts.low_battery_pct'));

        // Page re-renders the new value; the app gets it on /me
        $this->get($this->adminUrl('settings'))->assertOk()->assertSee('value="5"', false)->assertSee('a@x.test, b@x.test');
        $this->get($this->adminUrl('settings'))->assertSee('Tracking · Send to server every: 3 → 5 min');
    }

    public function test_app_gets_saved_values_on_me(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->put($this->adminUrl('settings'), $this->payload(['tracker.interval_moving_sec' => 15, 'company.support_phone' => '12345']));

        $employee = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x', 'must_change_password' => false]);
        $token = $employee->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards();   // drop the staff login from actingAs
        $this->getJson('http://'.config('app.api_domain').'/me', ['Authorization' => "Bearer $token"])
            ->assertOk()->assertJsonPath('employee.tracking.interval_moving_sec', 15)->assertJsonPath('employee.company.support_phone', '12345');
    }

    public function test_back_to_default_deletes_the_row(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->put($this->adminUrl('settings'), $this->payload(['tracker.stop_radius_m' => 100]));
        $this->assertNotNull(Setting::find('tracker.stop_radius_m'));

        $this->put($this->adminUrl('settings'), $this->payload(['tracker.stop_radius_m' => 75]));
        $this->assertNull(Setting::find('tracker.stop_radius_m'));
        $this->assertSame(75, config('tracker.stop_radius_m'));

        // Unchanged save writes nothing
        $this->put($this->adminUrl('settings'), $this->payload())->assertSessionHas('toast', 'Nothing changed');
        $this->assertSame(2, SettingChange::count());
    }

    public function test_validation(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $this->put($this->adminUrl('settings'), $this->payload([
            'tracker.interval_moving_sec' => 1,                       // below 5
            'tracker.upload_every_min' => 'abc',
            'alerts.email_to' => 'ok@x.test, not-an-email',
            'attendance.office' => ['lat' => '95', 'lng' => '', 'radius_m' => 200],
            'mail.from.address' => 'nope',
        ]))->assertSessionHasErrors([
            'tracker.interval_moving_sec', 'tracker.upload_every_min', 'alerts.email_to',
            'attendance.office.lat', 'attendance.office.lng', 'mail.from.address',
        ]);
        $this->assertSame(0, Setting::count());
    }

    public function test_publish_privacy_version_and_test_mail(): void
    {
        $this->actingAs($this->staff('super_admin'));
        $today = DisplayTime::now()->toDateString();

        $this->post($this->adminUrl('settings/privacy-version'))->assertSessionHas('toast', "Version {$today} published");
        $this->assertSame($today, config('tracker.privacy_version'));
        $this->assertSame($today, Setting::find('tracker.privacy_version')->value);
        $this->post($this->adminUrl('settings/privacy-version'))->assertSessionHas('toast', 'Already published today');

        $this->post($this->adminUrl('settings/test-mail'))->assertSessionHas('toast', 'Test email sent to you');
    }

    public function test_critical_alert_emails_go_to_the_saved_list(): void
    {
        config(['alerts.email_critical' => true, 'alerts.email_to' => ['ops@x.test']]);
        $this->staff('super_admin');
        $employee = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x']);

        $employee->raiseAlert('gps_off', 'Location turned off on the phone', dedupeMinutes: 10);
        $this->app->terminate();   // AlertNotifier mails after the response

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame(['ops@x.test'], array_map(fn ($a) => $a->getAddress(), $sent[0]->getOriginalMessage()->getTo()));
    }
}
