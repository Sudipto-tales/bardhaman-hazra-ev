<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use Database\Seeders\NewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Step 19.4: the public /news + /news-single pages read articles from the DB (injected #listing-data). */
class WebsiteNewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsSeeder::class);
    }

    private function listingData(string $uri): array
    {
        $html = $this->get('http://'.config('app.web_domain').'/'.$uri)->assertOk()->getContent();
        preg_match('~<script id="listing-data"[^>]*>(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_news_lists_published_articles_with_the_fixed_categories(): void
    {
        $data = $this->listingData('news');

        $this->assertCount(NewsArticle::published()->count(), $data['items']);
        $this->assertSame(NewsArticle::CATEGORIES, $data['cats']);

        $first = collect($data['items'])->firstWhere('slug', 'e-scooter-market-record-year');
        $this->assertSame('Industry news', $first['category']);
        $this->assertTrue($first['featured']);
        $this->assertSame('Hazra Newsroom', $first['author']);
        $this->assertStringContainsString('13,99,727 units', $first['body']);
    }

    public function test_drafts_and_future_dated_articles_are_hidden(): void
    {
        NewsArticle::create([
            'slug' => 'secret-draft', 'title' => 'Draft', 'category' => 'Industry news',
            'status' => 'draft', 'published_at' => now()->subDay(),
        ]);
        NewsArticle::create([
            'slug' => 'scheduled', 'title' => 'Scheduled', 'category' => 'Industry news',
            'status' => 'published', 'published_at' => Carbon::now()->addWeek(),
        ]);

        $slugs = collect($this->listingData('news')['items'])->pluck('slug');

        $this->assertNotContains('secret-draft', $slugs);
        $this->assertNotContains('scheduled', $slugs);
    }

    public function test_single_page_injects_the_article_for_its_slug(): void
    {
        // article.js finds the story client-side; the server injects every published article
        $slugs = collect($this->listingData('news-single')['items'])->pluck('slug');

        $this->assertContains('bardhaman-ev-charging-guide', $slugs);
    }

    public function test_images_resolve_assets_paths_and_uploads(): void
    {
        NewsArticle::create([
            'slug' => 'uploaded', 'title' => 'Uploaded cover', 'category' => 'Industry news',
            'image' => 'news/cover.webp', 'status' => 'published', 'published_at' => now()->subHour(),
        ]);

        $items = collect($this->listingData('news')['items']);
        $this->assertSame('assets/news/market.webp', $items->firstWhere('slug', 'e-scooter-market-record-year')['img']);
        $this->assertStringContainsString('/storage/news/cover.webp', $items->firstWhere('slug', 'uploaded')['img']);
    }

    public function test_homepage_newsroom_shows_the_latest_four_articles(): void
    {
        $html = $this->get(route('site.index'))->getContent();
        preg_match('~<script id="home-data"[^>]*>(.*?)</script>~s', $html, $m);
        $news = json_decode($m[1], true)['news'];

        $this->assertCount(4, $news);
        $this->assertSame("Bardhaman's EV charging infrastructure: what riders should know", $news[0]['t']);
        $this->assertStringEndsWith('/assets/news/bardhaman-charging.webp', $news[0]['src']);
        $this->assertStringContainsString('news-single?slug=bardhaman-ev-charging-guide', $news[0]['href']);
    }
}
