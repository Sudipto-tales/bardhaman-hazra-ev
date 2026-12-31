<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Post;
use Database\Seeders\BlogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Step 19.3: the public /blog + /blog-single pages read posts from the DB (injected #listing-data). */
class WebsiteBlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BlogSeeder::class);
    }

    private function listingData(string $uri): array
    {
        $html = $this->get('http://'.config('app.web_domain').'/'.$uri)->assertOk()->getContent();
        preg_match('~<script id="listing-data"[^>]*>(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_blog_lists_published_posts_with_categories_and_authors(): void
    {
        $data = $this->listingData('blog');

        $this->assertCount(Post::published()->count(), $data['items']);
        $this->assertSame(8, count($data['cats']));                       // HZ.POST_CATS
        $this->assertArrayHasKey('editorial', $data['authors']);
        $this->assertSame('Hazra Editorial', $data['authors']['editorial']['name']);

        $first = collect($data['items'])->firstWhere('slug', 'battery-last-five-years');
        $this->assertSame('Battery & Charging', $first['category']);
        $this->assertTrue($first['featured']);
        $this->assertSame('editorial', $first['author']);
        $this->assertStringContainsString('Charge in the middle', $first['body']);
    }

    public function test_drafts_and_future_dated_posts_are_hidden(): void
    {
        Post::create([
            'slug' => 'secret-draft', 'title' => 'Draft', 'category' => 'Design',
            'status' => 'draft', 'published_at' => now()->subDay(),
        ]);
        Post::create([
            'slug' => 'scheduled', 'title' => 'Scheduled', 'category' => 'Design',
            'status' => 'published', 'published_at' => Carbon::now()->addWeek(),
        ]);

        $slugs = collect($this->listingData('blog')['items'])->pluck('slug');

        $this->assertNotContains('secret-draft', $slugs);
        $this->assertNotContains('scheduled', $slugs);
    }

    public function test_single_page_injects_the_post_for_its_slug(): void
    {
        // article.js finds the post client-side; the server injects every published post
        $slugs = collect($this->listingData('blog-single')['items'])->pluck('slug');

        $this->assertContains('graphene-vs-lithium', $slugs);
    }

    public function test_images_resolve_assets_paths_and_uploads(): void
    {
        Post::create([
            'slug' => 'uploaded', 'title' => 'Uploaded cover', 'category' => 'Design', 'author_id' => Author::first()->id,
            'image' => 'posts/cover.webp', 'status' => 'published', 'published_at' => now()->subHour(),
        ]);

        $items = collect($this->listingData('blog')['items']);
        $this->assertSame('assets/dynamo-hero-night.webp', $items->firstWhere('slug', 'battery-last-five-years')['img']);
        $this->assertStringContainsString('/storage/posts/cover.webp', $items->firstWhere('slug', 'uploaded')['img']);
    }
}
