<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-04 10:00', 'Asia/Kolkata'));   // Friday, working day
        $this->employee = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'x']);

        Role::findOrCreate('super_admin', 'web');                               // passes every check (Step 7 gate)
        $this->manager = User::create(['name' => 'M', 'email' => 'm@example.com', 'password' => 'x', 'is_active' => true]);
        $this->manager->assignRole('super_admin');
    }

    private function record(string $type, int $minutesAgo): void
    {
        $this->employee->attendances()->create([
            'uuid' => (string) Str::uuid(), 'type' => $type, 'at' => now()->subMinutes($minutesAgo),
            'lat' => 22.57, 'lng' => 88.36,
        ]);
    }

    private function heartbeat(array $override = [])
    {
        Sanctum::actingAs($this->employee);

        return $this->postJson('http://'.config('app.api_domain').'/heartbeat', array_merge([
            'at' => now()->getTimestampMs(), 'gps_on' => true, 'permission' => 'granted', 'precise' => true,
            'tracking' => true, 'checked_in' => true, 'on_break' => false, 'battery' => 80, 'pending_points' => 0,
        ], $override), ['X-App-Version' => '12']);
    }

    public function test_gps_off_is_critical_notifies_staff_once_and_resolves(): void
    {
        $this->heartbeat(['gps_on' => false])->assertNoContent();
        $this->heartbeat(['gps_on' => false]);                              // still off: no duplicate

        $alert = Alert::sole();
        $this->assertSame(['gps_off', 'critical'], [$alert->type, $alert->severity]);
        $this->assertSame(1, $this->manager->notifications()->count());

        $this->heartbeat();                                                 // switched back on
        $this->assertNotNull($alert->fresh()->resolved_at);
    }

    public function test_heartbeat_keeps_the_latest_battery_for_the_live_map(): void
    {
        $this->employee->forceFill(['last_battery' => 90])->save();

        $this->heartbeat(['battery' => 64])->assertNoContent();
        $this->assertSame(64, $this->employee->fresh()->last_battery);

        $this->heartbeat(['battery' => null])->assertNoContent();             // no reading: keep the last one
        $this->assertSame(64, $this->employee->fresh()->last_battery);
    }

    public function test_no_phone_alerts_while_on_break(): void
    {
        $this->heartbeat(['gps_on' => false, 'tracking' => false, 'on_break' => true])->assertNoContent();
        $this->assertSame(0, Alert::count());
    }

    public function test_offline_raised_and_resolved_by_the_check(): void
    {
        $this->record('in', 60);
        $this->employee->forceFill(['last_contact_at' => now()->subMinutes(40), 'last_seen_at' => now()->subMinutes(40)])->save();

        $this->artisan('alerts:check')->assertSuccessful();
        $offline = Alert::where('type', 'offline')->sole();

        $this->employee->forceFill(['last_contact_at' => now(), 'last_seen_at' => now()])->save();
        $this->artisan('alerts:check');
        $this->assertNotNull($offline->fresh()->resolved_at);
    }

    public function test_not_checked_in_only_on_working_days(): void
    {
        $this->artisan('alerts:check');                                     // Friday 10:00
        $this->assertTrue(Alert::where('type', 'not_checked_in')->exists());

        Alert::query()->delete();
        $this->travelTo(Carbon::parse('2026-12-06 10:00', 'Asia/Kolkata'));  // Sunday (weekly off seeded by the 11.6 migration)
        $this->artisan('alerts:check');
        $this->assertFalse(Alert::where('type', 'not_checked_in')->exists());
    }

    public function test_long_break_is_reported_and_resolves_when_it_ends(): void
    {
        $this->record('in', 200);
        $this->record('break_start', 95);
        $this->employee->forceFill(['last_contact_at' => now()])->save();

        $this->artisan('alerts:check');
        $alert = Alert::where('type', 'long_break')->sole();
        $this->assertSame('warning', $alert->severity);

        $this->record('break_end', 0);
        $this->artisan('alerts:check');
        $this->assertNotNull($alert->fresh()->resolved_at);
    }

    public function test_info_alerts_do_not_notify(): void
    {
        $this->employee->raiseAlert('late_check_in', 'Checked in 40 min late');

        $this->assertSame(1, Alert::count());
        $this->assertSame(0, $this->manager->notifications()->count());
    }

    public function test_not_checked_in_resolves_after_duty_end_and_fires_again_next_day(): void
    {
        $this->artisan('alerts:check');                                         // Fri 10:00, absent
        $friday = Alert::where('type', 'not_checked_in')->sole();

        $this->travelTo(Carbon::parse('2026-12-04 20:00', 'Asia/Kolkata'));   // after duty end
        $this->artisan('alerts:check');
        $this->assertNotNull($friday->fresh()->resolved_at);

        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'Asia/Kolkata'));   // Monday, still absent
        $this->artisan('alerts:check');
        $this->assertSame(2, Alert::where('type', 'not_checked_in')->count());
    }

    public function test_no_not_checked_in_alert_on_leave(): void
    {
        Holiday::create(['type' => 'once', 'date' => '2026-12-04', 'employee_id' => $this->employee->id, 'reason' => 'Sick']);

        $this->artisan('alerts:check');
        $this->assertFalse(Alert::where('type', 'not_checked_in')->exists());
    }

    public function test_long_stop_at_unknown_place(): void
    {
        $this->record('in', 120);
        $this->employee->forceFill(['last_contact_at' => now(), 'last_seen_at' => now()])->save();
        $this->employee->stops()->create(['start_at' => now()->subMinutes(65), 'end_at' => now(), 'duration_sec' => 65 * 60,
            'lat' => 22.57, 'lng' => 88.36]);

        $this->artisan('alerts:check');
        $this->assertSame('warning', Alert::where('type', 'long_stop')->sole()->severity);
    }

    public function test_no_location_when_phone_is_in_contact_but_sends_no_points(): void
    {
        $this->record('in', 60);
        $this->employee->forceFill(['last_contact_at' => now(), 'last_seen_at' => now()->subMinutes(25),
            'device_state' => ['gps_on' => true, 'pending_points' => 0]])->save();

        $this->artisan('alerts:check');
        $alert = Alert::where('type', 'no_location')->sole();
        $this->assertFalse(Alert::where('type', 'offline')->exists());

        $this->employee->forceFill(['last_seen_at' => now()])->save();
        $this->artisan('alerts:check');
        $this->assertNotNull($alert->fresh()->resolved_at);
    }

    public function test_daily_dedupe_is_the_ist_calendar_day_of_the_event(): void
    {
        $at = fn (string $t) => Carbon::parse($t, 'Asia/Kolkata');
        $this->employee->raiseAlert('late_check_in', 'late', at: $at('2026-12-04 09:40'), dedupeMinutes: Alert::PER_DAY);
        $this->employee->raiseAlert('late_check_in', 'late', at: $at('2026-12-04 23:50'), dedupeMinutes: Alert::PER_DAY); // same day
        $this->employee->raiseAlert('late_check_in', 'late', at: $at('2026-12-05 00:10'), dedupeMinutes: Alert::PER_DAY); // next IST day

        $this->assertSame(2, Alert::where('type', 'late_check_in')->count());
        $this->assertSame('2026-12-04 09:40', Alert::oldest('occurred_at')->first()->occurred_at->tz('Asia/Kolkata')->format('Y-m-d H:i'));
    }

    public function test_rolling_dedupe_and_key(): void
    {
        $this->employee->raiseAlert('mock_location', 'fake');
        $this->employee->raiseAlert('mock_location', 'fake', at: now()->addMinutes(30));    // within the hour
        $this->employee->raiseAlert('mock_location', 'fake', at: now()->addMinutes(90));
        $this->assertSame(2, Alert::where('type', 'mock_location')->count());

        $this->employee->raiseAlert('visit_far_from_store', 'far', key: 'visit:1');
        $this->employee->raiseAlert('visit_far_from_store', 'far', at: now()->addDay(), key: 'visit:1'); // once per key
        $this->assertSame(1, Alert::where('type', 'visit_far_from_store')->count());
    }

    public function test_check_run_sends_one_digest_notification(): void
    {
        Employee::create(['name' => 'Priya', 'phone' => '9000000002', 'password' => 'x']);

        $this->artisan('alerts:check');                                     // both not checked in

        $this->assertSame(2, Alert::where('type', 'not_checked_in')->count());
        $this->assertSame(1, $this->manager->notifications()->count());
    }

    public function test_no_late_alert_on_an_off_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 11:00', 'Asia/Kolkata'));  // Sunday
        Sanctum::actingAs($this->employee);
        $this->post('http://'.config('app.api_domain').'/attendance', [
            'data' => json_encode(['uuid' => (string) Str::uuid(), 'type' => 'in', 'at' => now()->getTimestampMs(),
                'lat' => 22.57, 'lng' => 88.36]),
        ], ['Accept' => 'application/json', 'X-App-Version' => '12'])->assertCreated();

        $this->assertFalse(Alert::where('type', 'late_check_in')->exists());
    }
}
