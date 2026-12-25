<?php

namespace Tests\Feature;

use App\Models\JobOpening;
use Database\Seeders\JobOpeningSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Step 19.5: the public /career page reads openings from the DB (injected #career-data). */
class WebsiteCareersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JobOpeningSeeder::class);
    }

    private function careerData(): array
    {
        $html = $this->get('http://'.config('app.web_domain').'/career')->assertOk()->getContent();
        preg_match('~<script id="career-data"[^>]*>(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_career_lists_open_roles_in_the_careerjs_shape(): void
    {
        $jobs = $this->careerData()['jobs'];

        $this->assertCount(JobOpening::open()->count(), $jobs);

        $tech = collect($jobs)->firstWhere('id', 'ev-technician');
        $this->assertSame('EV Service Technician', $tech['t']);
        $this->assertSame('Service', $tech['d']);
        $this->assertSame('Bardhaman', $tech['loc']);
        $this->assertIsArray($tech['do']);
        $this->assertContains('Diagnose electrical faults with standard tools', $tech['do']);
        $this->assertIsArray($tech['need']);
    }

    public function test_closed_roles_are_hidden(): void
    {
        JobOpening::where('slug', 'support')->update(['is_open' => false]);

        $ids = collect($this->careerData()['jobs'])->pluck('id');

        $this->assertNotContains('support', $ids);
        $this->assertContains('sales-exec', $ids);
    }

    public function test_openings_follow_sort_order(): void
    {
        JobOpening::query()->update(['is_open' => true]);
        JobOpening::where('slug', 'support')->update(['sort_order' => -1]);

        $ids = collect($this->careerData()['jobs'])->pluck('id');

        $this->assertSame('support', $ids->first());
    }
}
