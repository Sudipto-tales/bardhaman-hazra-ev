<?php

namespace Tests\Feature;

use App\Models\JobOpening;
use Database\Seeders\JobOpeningSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 19.5: career-openings admin CRUD (website_editor), with permission gates. */
class AdminJobOpeningsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(JobOpeningSeeder::class);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Regional Service Lead',
            'department' => 'Service',
            'location' => 'Patna',
            'type' => 'Full-time',
            'experience' => '5–8 yrs',
            'summary' => 'Lead the service network in Bihar.',
            'responsibilities' => "Run the regional workshops\nMentor technicians",
            'requirements' => "EV service experience\nTeam leadership",
            'is_open' => '1',
            'sort_order' => '10',
        ];
    }

    public function test_website_editor_sees_the_openings_list(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->get($this->adminUrl('jobs'))->assertOk()
            ->assertSee('EV Service Technician');
    }

    public function test_create_generates_a_slug_and_stores_bullet_lists(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('jobs'), $this->payload())
            ->assertRedirect()->assertSessionHas('toast', 'Opening created');

        $opening = JobOpening::where('title', 'Regional Service Lead')->firstOrFail();
        $this->assertSame('regional-service-lead', $opening->slug);
        $this->assertTrue($opening->is_open);
        $this->assertSame(['Run the regional workshops', 'Mentor technicians'], $opening->responsibilities);
        $this->assertSame(['EV service experience', 'Team leadership'], $opening->requirements);
    }

    public function test_slugs_are_unique(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('jobs'), $this->payload());
        $this->post($this->adminUrl('jobs'), $this->payload());

        $this->assertSame(['regional-service-lead', 'regional-service-lead-2'],
            JobOpening::where('title', 'Regional Service Lead')->orderBy('id')->pluck('slug')->all());
    }

    public function test_update_can_close_an_opening(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $opening = JobOpening::where('slug', 'sales-exec')->firstOrFail();

        $this->put($this->adminUrl('jobs/'.$opening->id), $this->payload([
            'title' => 'Showroom Sales Executive',
            'slug' => 'sales-exec',
            'department' => 'Sales',
            'is_open' => '0',
        ]))->assertRedirect();

        $opening->refresh();
        $this->assertFalse($opening->is_open);
        $this->assertSame('Showroom Sales Executive', $opening->title);
    }

    public function test_delete_removes_the_opening(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $opening = JobOpening::where('slug', 'grad-trainee')->firstOrFail();

        $this->delete($this->adminUrl('jobs/'.$opening->id))
            ->assertRedirect(route('admin.jobs.index'));

        $this->assertModelMissing($opening);
    }

    public function test_unknown_department_is_rejected(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('jobs'), $this->payload(['department' => 'Legal']))
            ->assertSessionHasErrors('department');
        $this->assertSame(8, JobOpening::count());   // only the seeded openings
    }

    public function test_roles_without_careers_permission_are_blocked(): void
    {
        $this->actingAs($this->staff('hr'));

        $this->get($this->adminUrl('jobs'))->assertForbidden();
        $this->post($this->adminUrl('jobs'), $this->payload())->assertForbidden();
        $this->get($this->adminUrl('/'))->assertDontSee('href="'.route('admin.jobs.index').'"', false);
    }
}
