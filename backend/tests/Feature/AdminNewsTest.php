<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use Database\Seeders\NewsSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 19.4: newsroom admin CRUD (website_editor), with permission gates. */
class AdminNewsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(NewsSeeder::class);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'A fresh company update',
            'category' => 'Company announcements',
            'author' => 'Hazra Newsroom',
            'excerpt' => 'Short summary.',
            'body' => '<p>Body.</p>',
            'image_pos' => '50% 50%',
            'status' => 'published',
            'published_at' => '2026-12-01',
        ];
    }

    public function test_website_editor_sees_the_news_list(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->get($this->adminUrl('news'))->assertOk()
            ->assertSee("India's electric scooter market heads towards a record year");
    }

    public function test_create_generates_a_slug_and_redirects_to_edit(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('news'), $this->payload())
            ->assertRedirect()->assertSessionHas('toast', 'Story created');

        $article = NewsArticle::where('title', 'A fresh company update')->firstOrFail();
        $this->assertSame('a-fresh-company-update', $article->slug);
        $this->assertSame('published', $article->status);
        $this->assertTrue($article->isLive());
    }

    public function test_slugs_are_unique(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('news'), $this->payload());
        $this->post($this->adminUrl('news'), $this->payload());

        $this->assertSame(['a-fresh-company-update', 'a-fresh-company-update-2'],
            NewsArticle::where('title', 'A fresh company update')->orderBy('id')->pluck('slug')->all());
    }

    public function test_update_changes_fields(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $article = NewsArticle::where('slug', 'west-bengal-ev-charging-network')->firstOrFail();

        $this->put($this->adminUrl('news/'.$article->id), $this->payload([
            'title' => 'West Bengal adds more public chargers',
            'slug' => 'west-bengal-ev-charging-network',
            'status' => 'draft',
        ]))->assertRedirect();

        $article->refresh();
        $this->assertSame('West Bengal adds more public chargers', $article->title);
        $this->assertSame('draft', $article->status);
    }

    public function test_delete_removes_the_article_and_its_uploaded_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('news'), $this->payload([
            'image' => UploadedFile::fake()->image('cover.jpg'),
        ]))->assertRedirect();

        $article = NewsArticle::where('title', 'A fresh company update')->firstOrFail();
        Storage::disk('public')->assertExists($article->image);

        $this->delete($this->adminUrl('news/'.$article->id))->assertRedirect(route('admin.news.index'));

        $this->assertModelMissing($article);
        Storage::disk('public')->assertMissing($article->image);
    }

    public function test_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('news'), $this->payload(['category' => 'Not A Category']))
            ->assertSessionHasErrors('category');
        $this->assertSame(10, NewsArticle::count());   // only the seeded stories
    }

    public function test_roles_without_news_permission_are_blocked(): void
    {
        $this->actingAs($this->staff('hr'));

        $this->get($this->adminUrl('news'))->assertForbidden();
        $this->post($this->adminUrl('news'), $this->payload())->assertForbidden();
        $this->get($this->adminUrl('/'))->assertDontSee('href="'.route('admin.news.index').'"', false);
    }
}
