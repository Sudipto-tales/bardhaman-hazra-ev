<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainRoutingTest extends TestCase
{
    use RefreshDatabase;

    private function url(string $key, string $path = '/'): string
    {
        return 'http://'.config("app.{$key}").$path;
    }

    public function test_ping_works_on_api_domain(): void
    {
        $this->getJson($this->url('api_domain', '/ping'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['ok', 'time']);
    }

    public function test_ping_is_404_on_other_domains(): void
    {
        $this->get($this->url('web_domain', '/ping'))->assertNotFound();
        $this->get($this->url('admin_domain', '/ping'))->assertNotFound();
    }

    public function test_welcome_page_only_on_web_domain(): void
    {
        $this->get($this->url('web_domain'))->assertOk();
        $this->get($this->url('api_domain'))->assertNotFound();
    }

    public function test_admin_redirects_guests_to_login(): void
    {
        $this->get($this->url('admin_domain'))
            ->assertRedirect($this->url('admin_domain', '/login'));
        $this->get($this->url('admin_domain', '/login'))->assertOk();
    }

    public function test_app_timezone_is_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
    }
}
