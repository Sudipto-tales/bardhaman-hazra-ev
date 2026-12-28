<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\CheckinRequest;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/** App part 5 (2026-12-27): why a phone was signed out, optional update version, the bell list. */
class AppSignedOutAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Employee $rahul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 12:00', 'Asia/Kolkata'));
        $this->rahul = Employee::create(['name' => 'Rahul', 'phone' => '9000000001', 'password' => 'secret123']);
    }

    private function api(string $method, string $path, ?string $token, array $body = [])
    {
        $headers = ['X-App-Version' => '12', 'Accept' => 'application/json'] + ($token ? ['Authorization' => "Bearer $token"] : []);

        return $this->json($method, 'http://'.config('app.api_domain').$path, $body, $headers);
    }

    private function token(): string
    {
        $this->app['auth']->forgetGuards();

        return $this->rahul->createToken('Pixel')->plainTextToken;
    }

    public function test_deactivated_account_says_account_off(): void
    {
        $token = $this->token();
        $this->rahul->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->api('GET', '/me', $token)->assertUnauthorized()->assertJson(['code' => 'signed_out', 'reason' => 'account_off']);
    }

    public function test_admin_password_reset_says_password_reset(): void
    {
        $token = $this->token();
        $this->rahul->update(['password' => 'newtemp123', 'must_change_password' => true]);
        $this->app['auth']->forgetGuards();

        $this->api('GET', '/me', $token)->assertUnauthorized()->assertJson(['reason' => 'password_reset']);
    }

    public function test_login_on_another_phone_says_other_phone(): void
    {
        $token = $this->token();
        $this->api('POST', '/login', null, ['phone' => '9000000001', 'password' => 'secret123', 'device_name' => 'New'])->assertOk();
        $this->app['auth']->forgetGuards();

        $this->api('GET', '/me', $token)->assertUnauthorized()->assertJson(['reason' => 'other_phone']);
    }

    public function test_unknown_token_is_a_plain_401(): void
    {
        $this->api('GET', '/me', '999|nope')->assertUnauthorized()->assertJsonMissing(['code' => 'signed_out']);
    }

    public function test_me_carries_latest_app_version(): void
    {
        config(['tracker.latest_app_version' => 15]);

        $this->api('GET', '/me', $this->token())->assertOk()->assertJsonPath('employee.latest_app_version', 15);
    }

    public function test_bell_lists_follow_ups_long_breaks_answers_and_update(): void
    {
        config(['tracker.latest_app_version' => 15, 'tracker.apk_url' => 'https://example.com/tracker.apk']);
        $visit = function (Customer $c, string $outcome, ?string $followUp, string $at) {
            Visit::create(['uuid' => (string) Str::uuid(), 'employee_id' => $this->rahul->id, 'customer_id' => $c->id,
                'outcome' => $outcome, 'follow_up_on' => $followUp, 'total_amount' => 0, 'paid_amount' => 0,
                'started_at' => Carbon::parse($at, 'Asia/Kolkata')->utc(), 'submitted_at' => Carbon::parse($at, 'Asia/Kolkata')->utc(),
                'lat' => 22.57, 'lng' => 88.36, 'distance_from_store_m' => 10]);
        };
        $sharma = Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111', 'lat' => 22.57, 'lng' => 88.36]);
        $om = Customer::create(['name' => 'Om Sai', 'phone' => '9811111112', 'lat' => 22.57, 'lng' => 88.36]);
        $later = Customer::create(['name' => 'Far Future', 'phone' => '9811111113', 'lat' => 22.57, 'lng' => 88.36]);
        $visit($sharma, 'follow_up', '2026-12-10', '2026-12-03 11:00');           // due today
        $visit($om, 'follow_up', '2026-12-09', '2026-12-02 11:00');               // followed up already ↓
        $visit($om, 'order', null, '2026-12-09 15:00');
        $visit($later, 'follow_up', '2026-12-20', '2026-12-08 11:00');            // not due yet
        Alert::create(['employee_id' => $this->rahul->id, 'type' => 'long_break', 'message' => 'Break of 95 min.',
            'occurred_at' => now()->subHour()]);
        CheckinRequest::create(['employee_id' => $this->rahul->id, 'date' => '2026-12-10', 'reason' => 'Client call',
            'status' => 'approved', 'decided_at' => now()->subMinutes(5), 'note' => 'OK']);

        $items = collect($this->api('GET', '/notifications', $this->token())->assertOk()->json('items'));

        $this->assertSame(['follow_up', 'long_break', 'request', 'update'], $items->pluck('kind')->sort()->values()->all());
        $this->assertSame('Follow up: Sharma Traders', $items->firstWhere('kind', 'follow_up')['title']);
        $this->assertSame('Due today.', $items->firstWhere('kind', 'follow_up')['text']);
        $this->assertStringContainsString('“OK”', $items->firstWhere('kind', 'request')['text']);
        $this->assertSame($items->pluck('at')->sortDesc()->values()->all(), $items->pluck('at')->all());   // newest first
    }

    public function test_bell_skips_update_when_the_phone_is_current(): void
    {
        config(['tracker.latest_app_version' => 12, 'tracker.apk_url' => 'https://example.com/tracker.apk']);

        $this->api('GET', '/notifications', $this->token())->assertOk()->assertExactJson(['items' => []]);
    }
}
