<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CheckinRequest;
use App\Models\Employee;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Check in again after a check-out (2026-12-27): request → admin approves / rejects → next session. */
class CheckinRequestTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-28 09:00', 'Asia/Kolkata'));   // a Monday
        $this->employee = Employee::create(['name' => 'Asha', 'phone' => '9000000001', 'password' => 'x']);
    }

    private function api(): string
    {
        return 'http://'.config('app.api_domain');
    }

    private function punch(string $type, string $local)
    {
        Sanctum::actingAs($this->employee);
        $at = Carbon::parse("2026-12-28 $local", 'Asia/Kolkata')->getTimestampMs();

        return $this->post($this->api().'/attendance', ['data' => json_encode([
            'uuid' => (string) Str::uuid(), 'type' => $type, 'at' => $at, 'lat' => 22.57, 'lng' => 88.36,
            'accuracy' => 8, 'is_mock' => false, 'location_at' => $at, 'clock_suspect' => false,
        ])], ['Accept' => 'application/json', 'X-App-Version' => '12']);
    }

    private function ask(string $reason = 'Dealer called me back')
    {
        Sanctum::actingAs($this->employee);

        return $this->postJson($this->api().'/attendance/requests', ['reason' => $reason], ['X-App-Version' => '12']);
    }

    private function me()
    {
        Sanctum::actingAs($this->employee);

        return $this->getJson($this->api().'/me', ['X-App-Version' => '12']);
    }

    private function checkedOut(): void
    {
        $this->punch('in', '09:00')->assertCreated();
        $this->punch('out', '12:00')->assertCreated();
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:30', 'Asia/Kolkata'));
    }

    public function test_check_in_after_check_out_needs_approval(): void
    {
        $this->checkedOut();

        $this->punch('in', '12:30')->assertStatus(422)->assertJsonPath('code', 'checkin_needs_approval');
        $this->assertSame(2, Attendance::count());
    }

    public function test_request_only_after_check_out_and_retry_returns_the_same_one(): void
    {
        $this->ask()->assertStatus(422)->assertJsonPath('code', 'not_checked_out');
        $this->checkedOut();
        $hr = $this->staff('hr');

        $id = $this->ask()->assertCreated()->assertJsonPath('request.status', 'pending')->json('request.id');
        $this->ask()->assertOk()->assertJsonPath('request.id', $id);

        $this->assertSame(1, CheckinRequest::count());
        $this->assertSame(1, $hr->notifications()->count());   // bell for staff who can decide
    }

    public function test_approved_request_opens_session_two_once(): void
    {
        $this->checkedOut();
        $req = CheckinRequest::find($this->ask()->json('request.id'));

        $this->actingAs($this->staff('hr'), 'web')
            ->post($this->adminUrl("checkin-requests/{$req->id}"), ['decision' => 'approved', 'note' => 'OK'])
            ->assertRedirect();

        $this->me()->assertJsonPath('employee.attendance_today.request.status', 'approved');
        $id = $this->punch('in', '12:40')->assertCreated()->json('id');
        $this->assertSame(2, Attendance::find($id)->session);
        $this->assertSame($id, $req->fresh()->used_by_attendance_id);
        $this->assertSame('used', $req->fresh()->state());

        $this->punch('out', '14:00')->assertCreated();
        $this->assertSame(2, Attendance::latest('id')->first()->session);
        $this->punch('in', '14:10')->assertStatus(422);   // approval used: session 3 needs a new request

        $day = $this->employee->attendanceDay('2026-12-28');
        $this->assertSame(180 + 80, $day['worked_min']);  // 09–12 + 12:40–14:00, the gap not counted
    }

    public function test_rejected_request_locks_the_day(): void
    {
        $this->checkedOut();
        $req = CheckinRequest::find($this->ask()->json('request.id'));

        $this->actingAs($this->staff('hr'), 'web')
            ->post($this->adminUrl("checkin-requests/{$req->id}"), ['decision' => 'rejected', 'note' => 'Not today'])
            ->assertRedirect();

        $this->punch('in', '12:40')->assertStatus(422)->assertJsonFragment(['message' => 'Your admin rejected checking in again today.']);
        $this->ask()->assertStatus(422)->assertJsonPath('code', 'rejected_today');
        $this->me()
            ->assertJsonPath('employee.attendance_today.checked_out', true)
            ->assertJsonPath('employee.attendance_today.request.status', 'rejected')
            ->assertJsonPath('employee.attendance_today.request.note', 'Not today');

        // Tomorrow starts fresh
        Carbon::setTestNow(Carbon::parse('2026-12-29 09:00', 'Asia/Kolkata'));
        Sanctum::actingAs($this->employee);
        $at = now()->getTimestampMs();
        $this->post($this->api().'/attendance', ['data' => json_encode([
            'uuid' => (string) Str::uuid(), 'type' => 'in', 'at' => $at, 'lat' => 22.57, 'lng' => 88.36, 'location_at' => $at,
        ])], ['Accept' => 'application/json', 'X-App-Version' => '12'])->assertCreated();
    }

    public function test_view_only_staff_cannot_decide(): void
    {
        $this->checkedOut();
        $req = CheckinRequest::find($this->ask()->json('request.id'));

        $this->actingAs($this->staff('manager'), 'web')
            ->post($this->adminUrl("checkin-requests/{$req->id}"), ['decision' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $req->fresh()->status);
    }

    public function test_employee_page_popup_and_list_flag(): void
    {
        $this->checkedOut();
        $this->ask('Second dealer visit');
        Employee::create(['name' => 'Bimal', 'phone' => '9000000002', 'password' => 'x']);

        $this->actingAs($this->staff('hr'), 'web');
        $this->get($this->adminUrl("employees/{$this->employee->id}"))->assertOk()
            ->assertSee('Asha asked to check in again')->assertSee('Second dealer visit')
            ->assertSee('09:00 – 12:00')->assertSee('Approve · start session 2');

        $this->get($this->adminUrl('employees?request=pending'))->assertOk()
            ->assertSee('Re-check-in request')->assertSee('Asha')->assertDontSee('Bimal');

        $this->actingAs($this->staff('manager'), 'web');
        $this->get($this->adminUrl("employees/{$this->employee->id}"))->assertOk()
            ->assertSee('Asha asked to check in again')->assertDontSee('Approve · start session 2');
    }

    public function test_pending_request_expires_at_midnight(): void
    {
        $this->checkedOut();
        $req = CheckinRequest::find($this->ask()->json('request.id'));

        Carbon::setTestNow(Carbon::parse('2026-12-29 08:00', 'Asia/Kolkata'));

        $this->assertSame('expired', $req->fresh()->state());
        $this->assertSame(0, CheckinRequest::pendingToday()->count());
    }
}
