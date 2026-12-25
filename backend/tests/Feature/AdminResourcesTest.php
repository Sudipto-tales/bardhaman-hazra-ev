<?php

namespace Tests\Feature;

use App\Models\Brochure;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use App\Models\SiteImage;
use App\Support\SiteImages;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** 18h §4: Resources › Media (library + site image slots + picker) and Brochures, with the website side. */
class AdminResourcesTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        SiteImages::flush();
        $this->seed(RoleSeeder::class);
    }

    private function web(string $path): string
    {
        return 'http://'.config('app.web_domain').'/'.ltrim($path, '/');
    }

    private function upload(int $n = 1): void
    {
        $files = array_map(fn ($i) => UploadedFile::fake()->image("photo-$i.jpg", 800, 600), range(1, $n));
        $this->post($this->adminUrl('media'), ['files' => $files, 'folder' => 'Website'])->assertRedirect();
    }

    // ---------- Media library ----------

    public function test_website_editor_uploads_images_and_sees_them_in_the_grid(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->upload(2);

        $this->assertSame(2, Media::count());
        $m = Media::first();
        $this->assertSame([800, 600, 'Website'], [$m->width, $m->height, $m->folder]);
        Storage::disk('public')->assertExists($m->path);

        $this->get($this->adminUrl('media'))->assertOk()
            ->assertSee('class="card-grid"', false)->assertSee('photo-1.jpg')->assertSee('data-media="'.$m->id.'"', false);
    }

    public function test_picker_returns_json_and_upload_via_fetch_returns_items(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->postJson($this->adminUrl('media'), ['files' => [UploadedFile::fake()->image('hero.png', 1200, 600)]])
            ->assertCreated()->assertJsonPath('items.0.name', 'hero.png')->assertJsonPath('items.0.w', 1200);

        $this->getJson($this->adminUrl('media/picker?q=hero'))->assertOk()
            ->assertJsonCount(1, 'items')->assertJsonPath('more', false);
        $this->getJson($this->adminUrl('media/picker?q=nothing'))->assertJsonCount(0, 'items');
    }

    public function test_non_images_are_rejected(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->post($this->adminUrl('media'), ['files' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('files.0');
        $this->assertSame(0, Media::count());
    }

    public function test_alt_and_folder_can_be_edited(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->upload();
        $m = Media::first();
        $this->put($this->adminUrl("media/{$m->id}"), ['alt' => 'Storm in red', 'folder' => 'Blog'])->assertRedirect();
        $this->assertSame(['Storm in red', 'Blog'], [$m->fresh()->alt, $m->fresh()->folder]);
    }

    public function test_image_in_use_cannot_be_deleted_unused_one_can(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->upload(2);
        [$used, $free] = Media::orderBy('id')->get()->all();
        SiteImage::create(['key' => 'about.png', 'media_id' => $used->id]);
        Post::create(['slug' => 'x', 'title' => 'Post with image', 'category' => 'News', 'status' => 'draft',
            'body' => '<p><img src="'.$free->url().'"></p>']);

        $this->delete($this->adminUrl("media/{$used->id}"))->assertSessionHas('toast_icon', 'error');
        $this->delete($this->adminUrl("media/{$free->id}"))->assertSessionHas('toast_icon', 'error');   // in a blog body
        $this->assertSame(2, Media::count());

        Post::query()->delete();
        $this->delete($this->adminUrl("media/{$free->id}"))->assertSessionHas('toast', 'Image deleted.');
        Storage::disk('public')->assertMissing($free->path);
    }

    public function test_roles_without_media_access_are_blocked(): void
    {
        $this->actingAs($this->staff('sales_coordinator'));
        $this->get($this->adminUrl('media'))->assertForbidden();
        $this->getJson($this->adminUrl('media/picker'))->assertForbidden();
        $this->get($this->adminUrl('brochures'))->assertForbidden();
        $this->get($this->adminUrl('customers'))->assertOk()->assertDontSee('name="media-picker"', false);
    }

    // ---------- Site image slots ----------

    public function test_replacing_a_site_image_changes_the_public_page_and_reset_restores_it(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->get($this->web('/'))->assertOk()->assertSee(asset('assets/dynamo-hero.webp'), false);

        $this->put($this->adminUrl('media/site/dynamo-hero.webp'), ['file' => UploadedFile::fake()->image('new-hero.jpg', 2400, 1350)])
            ->assertRedirect($this->adminUrl('media?tab=site'));
        $url = Media::first()->url();
        SiteImages::flush();
        $html = $this->get($this->web('/'))->getContent();
        $this->assertStringContainsString($url, $html);
        $this->assertStringNotContainsString(asset('assets/dynamo-hero.webp'), $html);

        $this->get($this->adminUrl('media?tab=site'))->assertOk()->assertSee('Hero (day)')->assertSee('Replaced');

        $this->delete($this->adminUrl('media/site/dynamo-hero.webp'))->assertRedirect();
        SiteImages::flush();
        $this->get($this->web('/'))->assertSee(asset('assets/dynamo-hero.webp'), false);
        $this->assertSame(1, Media::count());   // library image kept
    }

    public function test_slot_with_a_folder_path_accepts_a_library_image(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->upload();
        $m = Media::first();
        $this->put($this->adminUrl('media/site/showroom/area-01.webp'), ['media_id' => $m->id])->assertRedirect();
        $this->assertSame($m->id, SiteImage::find('showroom/area-01.webp')->media_id);
        $this->put($this->adminUrl('media/site/not-a-slot.webp'), ['media_id' => $m->id])->assertNotFound();
    }

    // ---------- Brochures ----------

    private function pdf(string $name = 'spec.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 120, 'application/pdf');
    }

    public function test_several_brochures_per_scooter_and_a_general_catalogue(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $storm = Product::factory()->create(['name' => 'Storm']);

        $this->post($this->adminUrl('brochures'), ['title' => 'Storm spec sheet', 'product_id' => $storm->id, 'file' => $this->pdf(), 'is_published' => 1])->assertRedirect();
        $this->post($this->adminUrl('brochures'), ['title' => 'Storm offer', 'product_id' => $storm->id, 'file' => $this->pdf(), 'is_published' => 0, 'sort_order' => 2])->assertRedirect();
        $this->post($this->adminUrl('brochures'), ['title' => 'Full catalogue', 'file' => $this->pdf(), 'is_published' => 1])->assertRedirect();

        $this->assertSame(2, $storm->brochures()->count());
        $this->assertNull(Brochure::where('title', 'Full catalogue')->first()->product_id);
        $this->assertGreaterThan(0, Brochure::first()->size);

        $this->get($this->adminUrl('brochures'))->assertOk()->assertSee('Storm spec sheet')->assertSee('General catalogue');
        $this->get($this->adminUrl('brochures?product=general'))->assertSee('Full catalogue')->assertDontSee('Storm offer');
    }

    public function test_brochure_needs_a_pdf_and_reopens_the_form_on_error(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->from($this->adminUrl('brochures'))
            ->post($this->adminUrl('brochures'), ['_brochure' => 'new', 'title' => 'Bad', 'file' => UploadedFile::fake()->image('x.jpg')])
            ->assertSessionHasErrorsIn('brochure', 'file');
        $this->assertSame(0, Brochure::count());
    }

    public function test_replacing_the_file_deletes_the_old_one_and_delete_removes_it(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $this->post($this->adminUrl('brochures'), ['title' => 'Catalogue', 'file' => $this->pdf(), 'is_published' => 1]);
        $b = Brochure::first();
        $old = $b->path;

        $this->put($this->adminUrl("brochures/{$b->id}"), ['title' => 'Catalogue 2027', 'file' => $this->pdf('new.pdf'), 'is_published' => 1])->assertRedirect();
        Storage::disk('public')->assertMissing($old);
        $this->assertSame('Catalogue 2027', $b->fresh()->title);

        $this->delete($this->adminUrl("brochures/{$b->id}"))->assertRedirect();
        Storage::disk('public')->assertMissing($b->fresh()?->path ?? $b->path);
        $this->assertSame(0, Brochure::count());
    }

    public function test_public_download_counts_and_hides_unpublished(): void
    {
        $storm = Product::factory()->create(['name' => 'Storm', 'is_active' => true]);
        Storage::disk('public')->put('brochures/a.pdf', '%PDF-1.4 test');
        $pub = Brochure::create(['product_id' => $storm->id, 'title' => 'Storm spec sheet', 'path' => 'brochures/a.pdf', 'size' => 13, 'is_published' => true]);
        $hid = Brochure::create(['product_id' => $storm->id, 'title' => 'Draft', 'path' => 'brochures/a.pdf', 'size' => 13, 'is_published' => false]);

        $this->get($this->web("brochures/{$pub->id}"))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(1, $pub->fresh()->downloads);
        $this->get($this->web("brochures/{$hid->id}"))->assertNotFound();

        // scooter page data carries only the published one
        $html = $this->get($this->web('ev-details?model='.$storm->slug))->assertOk()->getContent();
        $this->assertStringContainsString('Storm spec sheet', $html);
        $this->assertStringNotContainsString('"Draft"', $html);
    }

    public function test_app_api_shares_the_first_published_brochure(): void
    {
        $storm = Product::factory()->create(['name' => 'Storm', 'is_active' => true]);
        Brochure::create(['product_id' => $storm->id, 'title' => 'Hidden', 'path' => 'brochures/h.pdf', 'size' => 1, 'is_published' => false, 'sort_order' => 0]);
        Brochure::create(['product_id' => $storm->id, 'title' => 'Spec', 'path' => 'brochures/s.pdf', 'size' => 1, 'is_published' => true, 'sort_order' => 1]);

        \Laravel\Sanctum\Sanctum::actingAs(\App\Models\Employee::create(['name' => 'Priya', 'phone' => '9000000001', 'password' => 'x']));
        $this->getJson('http://'.config('app.api_domain').'/products', ['X-App-Version' => '9999'])->assertOk()
            ->assertJsonPath('products.0.brochure_url', Storage::disk('public')->url('brochures/s.pdf'));
    }

    public function test_product_form_lists_its_brochures(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $storm = Product::factory()->create(['name' => 'Storm']);
        Brochure::create(['product_id' => $storm->id, 'title' => 'Storm spec sheet', 'path' => 'brochures/s.pdf', 'size' => 2048, 'is_published' => true]);

        $this->get($this->adminUrl("products/{$storm->id}/edit"))->assertOk()
            ->assertSee('Storm spec sheet')->assertSee('brochures?product='.$storm->id.'&amp;new=1', false);
    }
}
