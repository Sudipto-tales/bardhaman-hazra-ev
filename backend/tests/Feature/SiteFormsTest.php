<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\ContestEntry;
use App\Models\DealerEnquiry;
use App\Models\Enquiry;
use App\Models\JobApplication;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Step 16b: website forms → /api/* on the web domain (contract: html/website/API-INTEGRATION.md). */
class SiteFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('site-forms');
    }

    private function send(string $path, array $data)
    {
        return $this->post('http://'.config('app.web_domain')."/api/$path", $data, ['Accept' => 'application/json']);
    }

    /**
     * Tests skip CSRF checks, so assert the exclusion itself. Laravel 13's web group runs PreventRequestForgery;
     * excluding the old ValidateCsrfToken name has no effect (every form got 419 live).
     */
    public function test_website_api_posts_skip_csrf(): void
    {
        $posts = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/') && $r->getDomain() === config('app.web_domain') && in_array('POST', $r->methods()));
        $this->assertGreaterThanOrEqual(10, $posts->count());
        foreach ($posts as $route) {
            $this->assertContains(PreventRequestForgery::class, $route->excludedMiddleware(), $route->uri());
        }
    }

    public function test_enquiry_validates_and_stores_with_product_match(): void
    {
        $this->send('enquiries', [])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'mobile', 'city', 'consent']);
        $this->send('enquiries', ['name' => 'R1', 'mobile' => '5123456789', 'city' => 'X', 'pin' => '012345', 'variant' => 'zz', 'interest' => 'nope', 'consent' => 'on'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'mobile', 'pin', 'variant', 'interest']);

        $product = Product::create(['product_category_id' => ProductCategory::create(['name' => 'Scooters', 'slug' => 'scooters'])->id, 'name' => 'Matic S1']);
        $this->assertSame('matic-s1', $product->slug);

        $this->send('enquiries', [
            'model_id' => 'matic-s1', 'variant' => 'li', 'name' => 'Rahul Das', 'mobile' => '+91 98290-16542',
            'city' => 'Bardhaman', 'pin' => '713101', 'interest' => 'finance', 'consent' => 'on', 'page' => 'ev-details',
        ])->assertOk()->assertExactJson([]);

        $e = Enquiry::sole();
        $this->assertSame(['9829016542', 'matic-s1', $product->id, 'li', 'finance', 'website', 'new', 'ev-details'],
            [$e->phone, $e->model, $e->product_id, $e->variant, $e->interest, $e->source, $e->status, $e->page]);
        $this->assertNotNull($e->ip);

        // unknown website model: kept as text, no product
        $this->send('enquiries', ['model_id' => 'storm', 'name' => 'A B', 'mobile' => '9000000001', 'city' => 'X', 'consent' => '1'])->assertOk();
        $this->assertNull(Enquiry::latest('id')->first()->product_id);
    }

    public function test_lead_popup_stores_enquiry_with_popup_source(): void
    {
        $this->send('leads', ['name' => 'Asha', 'mobile' => '9000000001', 'city' => 'B4', 'interest' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors(['city', 'interest', 'consent']);

        $this->send('leads', ['name' => 'Asha', 'mobile' => '9000000001', 'city' => 'Asansol', 'interest' => 'test_ride', 'consent' => 'on', 'source' => 'popup', 'page' => 'models'])
            ->assertOk();
        $this->assertDatabaseHas('enquiries', ['phone' => '9000000001', 'source' => 'popup', 'interest' => 'test_ride', 'city' => 'Asansol', 'page' => 'models']);
    }

    public function test_contact_validates_and_stores(): void
    {
        $this->send('contact', ['email' => 'bad', 'department' => 'hr', 'subject' => 'Hi', 'message' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'mobile', 'department', 'subject', 'message', 'consent']);

        $this->send('contact', ['name' => 'Asha Roy', 'email' => 'asha@example.com', 'mobile' => '9000000001', 'department' => 'service',
            'subject' => 'Brake noise', 'message' => 'Rear brake squeaks after rain.', 'consent' => 'on'])->assertOk();
        $this->assertDatabaseHas('contact_messages', ['phone' => '9000000001', 'department' => 'service', 'subject' => 'Brake noise', 'status' => 'new']);
    }

    public function test_dealer_enquiry_validates_and_stores(): void
    {
        $this->send('dealer-enquiries', ['format' => 'x', 'investment' => '1cr', 'area' => 50])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'mobile', 'email', 'state', 'city', 'pin', 'property', 'format', 'business', 'investment', 'area', 'consent']);

        $this->send('dealer-enquiries', ['name' => 'Bimal Sen', 'mobile' => '9000000002', 'email' => 'b@example.com', 'state' => 'West Bengal',
            'city' => 'Durgapur', 'pin' => '713201', 'property' => 'rented', 'format' => 'showroom', 'business' => 'auto_dealer',
            'area' => '1200', 'experience' => '', 'investment' => '10-25', 'message' => '', 'consent' => 'on'])->assertOk();

        $d = DealerEnquiry::sole();
        $this->assertSame(['9000000002', 1200, null, '10-25', null], [$d->phone, $d->area, $d->experience, $d->investment, $d->message]);
    }

    public function test_service_request_stores_attachment_and_returns_reference(): void
    {
        Storage::fake('local');
        $base = ['name' => 'Kiran Pal', 'mobile' => '9000000003', 'model' => 'matic-s1', 'category' => 'battery', 'centre' => 'bardhaman', 'issue' => 'Range dropped.', 'consent' => 'on'];

        $this->send('service-requests', [...$base, 'vin' => 'IOQ123', 'attachment' => UploadedFile::fake()->create('a.exe', 10)])
            ->assertStatus(422)->assertJsonValidationErrors(['vin', 'attachment']);
        $this->send('service-requests', [...$base, 'vin' => 'abc123', 'attachment' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors(['attachment']);

        $ref = $this->send('service-requests', [...$base, 'vin' => 'abc123', 'attachment' => UploadedFile::fake()->image('photo.jpg')])
            ->assertOk()->json('reference');

        $s = ServiceRequest::sole();
        $this->assertMatchesRegularExpression('/^SR-\d{6}-[A-Z0-9]{4}$/', $ref);
        $this->assertSame([$ref, 'service', 'ABC123'], [$s->reference, $s->type, $s->vin]);
        Storage::disk('local')->assertExists($s->attachment_path);
    }

    public function test_callback_validates_and_stores(): void
    {
        $this->send('callbacks', ['name' => 'Kiran Pal', 'mobile' => '9000000003', 'topic' => 'x', 'when' => 'Night', 'consent' => 'on'])
            ->assertStatus(422)->assertJsonValidationErrors(['topic', 'when']);

        $this->send('callbacks', ['name' => 'Kiran Pal', 'mobile' => '9000000003', 'topic' => 'warranty', 'when' => 'Evening', 'consent' => 'on'])
            ->assertOk()->assertExactJson([]);
        $s = ServiceRequest::sole();
        $this->assertSame(['callback', 'warranty', 'Evening'], [$s->type, $s->topic, $s->preferred_time]);
        $this->assertStringStartsWith('CB-', $s->reference);
    }

    public function test_newsletter_json_is_stored_once(): void
    {
        $this->postJson('http://'.config('app.web_domain').'/api/newsletter', ['email' => 'nope'])->assertStatus(422);

        foreach (['Rider@Example.com', 'rider@example.com'] as $email) {
            $this->postJson('http://'.config('app.web_domain').'/api/newsletter', ['email' => $email, 'source' => 'blog'])->assertOk();
        }
        $this->assertSame(['rider@example.com', 'blog'], [NewsletterSubscriber::sole()->email, NewsletterSubscriber::sole()->source]);
    }

    public function test_forms_are_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->send('newsletter', ['email' => "a$i@example.com"])->assertOk();
        }
        $this->send('contact', [])->assertStatus(429)->assertJsonStructure(['message']);
    }

    public function test_form_endpoints_only_on_web_domain(): void
    {
        $this->post('http://'.config('app.admin_domain').'/api/contact', [], ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_job_application_validates_and_stores_resume(): void
    {
        Storage::fake('local');
        $this->send('applications', [])->assertStatus(422)->assertJsonValidationErrors(
            ['position', 'name', 'mobile', 'email', 'city', 'experience', 'notice', 'resume', 'consent']);
        $this->send('applications', ['experience' => '2', 'notice' => '45', 'profile_url' => 'ftp://x.in/me',
            'resume' => UploadedFile::fake()->create('cv.exe', 10), 'consent' => 'on'])
            ->assertStatus(422)->assertJsonValidationErrors(['experience', 'notice', 'profile_url', 'resume']);
        $this->send('applications', ['resume' => UploadedFile::fake()->create('cv.pdf', 3000, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors('resume');

        $this->send('applications', [
            'position' => 'sales-exec-bwn', 'name' => 'Priya Sen', 'mobile' => '9830012345', 'email' => 'Priya@Mail.com', 'city' => 'Bardhaman',
            'experience' => '1-2', 'notice' => '30', 'profile_url' => 'https://linkedin.com/in/priya', 'note' => 'Hi',
            'resume' => UploadedFile::fake()->create('cv.pdf', 800, 'application/pdf'), 'consent' => 'on', 'page' => 'career',
        ])->assertOk()->assertExactJson([]);

        $a = JobApplication::sole();
        $this->assertSame(['sales-exec-bwn', '9830012345', 'priya@mail.com', '1-2', '30', 'new', 'career'],
            [$a->position, $a->phone, $a->email, $a->experience, $a->notice, $a->status, $a->page]);
        Storage::disk('local')->assertExists($a->resume_path);
    }

    public function test_contest_entry_validates_and_blocks_same_post_twice(): void
    {
        $this->send('contest-entries', [])->assertStatus(422)->assertJsonValidationErrors(
            ['contest', 'name', 'mobile', 'email', 'city', 'post_url', 'handle', 'terms']);
        $this->send('contest-entries', ['post_url' => 'instagram.com/reel/1', 'handle' => '@a b', 'owner' => 'maybe', 'terms' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['post_url', 'handle', 'owner']);

        $entry = ['contest' => 'monsoon-ride', 'name' => 'Amit Roy', 'mobile' => '9830012345', 'email' => 'amit@mail.com', 'city' => 'Durgapur',
            'post_url' => 'https://www.instagram.com/reel/abc/', 'handle' => 'hazra.rider', 'owner' => 'yes', 'story' => 'Rain ride', 'terms' => '1', 'page' => 'contest'];
        $this->send('contest-entries', $entry)->assertOk()->assertExactJson([]);
        $e = ContestEntry::sole();
        $this->assertSame(['monsoon-ride', '@hazra.rider', '9830012345', 'yes', 'new'], [$e->contest, $e->handle, $e->phone, $e->owner, $e->status]);

        // same post, same contest → refused; another contest is fine
        $this->send('contest-entries', $entry)->assertStatus(422)->assertJsonValidationErrors('post_url');
        $this->send('contest-entries', [...$entry, 'contest' => 'diwali-lights'])->assertOk();
    }
}
