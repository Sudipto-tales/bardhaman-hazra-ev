<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function api(string $path): string
    {
        return 'http://'.config('app.api_domain').$path;
    }

    private function login(string $password = 'secret123')
    {
        return $this->postJson($this->api('/login'), [
            'phone' => '9000000001', 'password' => $password, 'device_name' => 'test',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'secret123']);
    }

    public function test_login_me_logout(): void
    {
        $token = $this->login()
            ->assertOk()
            ->assertJsonStructure(['token', 'employee' => ['id', 'name', 'color', 'tracking']])
            ->json('token');

        $this->withToken($token)->getJson($this->api('/me'))->assertOk();
        $this->withToken($token)->postJson($this->api('/logout'))->assertNoContent();

        $this->app['auth']->forgetGuards(); // tests reuse the resolved user between requests
        $this->withToken($token)->getJson($this->api('/me'))->assertUnauthorized();
    }

    public function test_unauthenticated_without_accept_header_is_json_401(): void
    {
        $this->get($this->api('/me'))->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_wrong_password_rejected(): void
    {
        $this->login('wrong')->assertUnprocessable()->assertJsonValidationErrors('phone');
    }

    public function test_new_login_revokes_old_device(): void
    {
        $old = $this->login()->json('token');
        $this->login();

        $this->withToken($old)->getJson($this->api('/me'))->assertUnauthorized();
    }

    public function test_deactivation_revokes_token_and_blocks_login(): void
    {
        $token = $this->login()->json('token');
        Employee::first()->update(['is_active' => false]);

        $this->withToken($token)->getJson($this->api('/me'))->assertUnauthorized();
        $this->login()->assertUnprocessable();
    }

    public function test_login_normalizes_phone(): void
    {
        $this->postJson($this->api('/login'), [
            'phone' => '+91 90000-00001', 'password' => 'secret123', 'device_name' => 'test',
        ])->assertOk();

        $this->assertSame('9000000002', Employee::create(['name' => 'B', 'phone' => '+91 90000 00002', 'password' => 'x'])->phone);
    }

    public function test_login_phone_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login('wrong')->assertUnprocessable();
        }
        $this->login()->assertStatus(429);
    }

    public function test_login_ip_limit_across_phones(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson($this->api('/login'), ['phone' => '91000000'.sprintf('%02d', $i), 'password' => 'x', 'device_name' => 't']);
        }
        $this->postJson($this->api('/login'), ['phone' => '9200000000', 'password' => 'x', 'device_name' => 't'])->assertStatus(429);
    }

    public function test_old_app_version_gets_426(): void
    {
        config(['tracker.min_app_version' => 5, 'tracker.apk_url' => 'https://example.test/app.apk']);

        $this->getJson($this->api('/ping'), ['X-App-Version' => '4'])
            ->assertStatus(426)
            ->assertJson(['message' => 'Update required', 'min_version' => 5, 'apk_url' => 'https://example.test/app.apk']);
        $this->getJson($this->api('/ping'), ['X-App-Version' => '5'])->assertOk();
    }

    public function test_me_returns_versions_and_consent_is_stored(): void
    {
        $token = $this->login()->assertJsonPath('employee.consent_version', null)->json('token');

        $this->withToken($token)->postJson($this->api('/consent'), ['version' => 'old'])->assertUnprocessable();
        $this->withToken($token)->postJson($this->api('/consent'), ['version' => config('tracker.privacy_version')])->assertNoContent();

        $this->withToken($token)->getJson($this->api('/me'))
            ->assertJsonPath('employee.consent_version', config('tracker.privacy_version'))
            ->assertJsonPath('employee.privacy_version', config('tracker.privacy_version'))
            ->assertJsonStructure(['employee' => ['min_app_version', 'apk_url']]);
        $this->assertNotNull(Employee::first()->consented_at);
    }

    public function test_privacy_page(): void
    {
        $this->get('http://'.config('app.web_domain').'/privacy')->assertOk()->assertSee(config('tracker.privacy_version'));
    }

    public function test_api_routes_only_on_api_domain(): void
    {
        $this->postJson('http://'.config('app.web_domain').'/login')->assertNotFound();
    }
}
