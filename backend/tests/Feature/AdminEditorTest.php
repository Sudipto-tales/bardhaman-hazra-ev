<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\JobOpening;
use App\Models\Media;
use App\Models\NewsArticle;
use App\Models\Post;
use Database\Seeders\BlogSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** 18h §5: Blog / News / Careers bodies come from the rich editor, are cleaned on save and render on the site. */
class AdminEditorTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private const RICH = '<h2>Why</h2><p onclick="x()">Ride <strong>more</strong>.</p><script>alert(1)</script><h2>How</h2><h2>When</h2>'
        .'<figure><img src="/storage/media/a.jpg" alt="A"><figcaption>A</figcaption></figure>';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->seed(BlogSeeder::class);
        $this->actingAs($this->staff('website_editor'));
    }

    private function pageData(string $uri, string $id): array
    {
        $html = $this->get('http://'.config('app.web_domain').'/'.$uri)->assertOk()->getContent();
        preg_match('~<script id="'.$id.'"[^>]*>(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_forms_render_the_editor_with_site_css_for_preview(): void
    {
        foreach (['posts/create', 'news/create', 'jobs/create'] as $page) {
            $this->get($this->adminUrl($page))->assertOk()
                ->assertSee('data-editor', false)
                ->assertSee('data-preview-css="'.asset('styles/site.css'), false);
        }
        $this->get($this->adminUrl('posts/create'))->assertSee('data-pick-media', false);
    }

    public function test_blog_body_is_cleaned_and_shown_on_the_article_page(): void
    {
        $this->post($this->adminUrl('posts'), [
            'title' => 'Rich post', 'category' => 'Ownership', 'author_id' => Author::where('slug', 'editorial')->value('id'),
            'excerpt' => 'x', 'body' => self::RICH, 'image_pos' => '50% 50%', 'status' => 'published', 'published_at' => '2026-12-01',
        ])->assertRedirect();

        $body = Post::where('title', 'Rich post')->value('body');
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringContainsString('<h2 id="why">Why</h2>', $body);

        $item = collect($this->pageData('blog-single', 'listing-data')['items'])->firstWhere('slug', 'rich-post');
        $this->assertSame($body, $item['body']);
        $this->assertSame(3, substr_count($item['body'], '<h2 id='));   // 3+ → "On this page" menu
    }

    public function test_news_body_is_cleaned_and_cover_can_come_from_media(): void
    {
        $m = Media::fromUpload(UploadedFile::fake()->image('cover.jpg', 1600, 900), 'News');
        $this->post($this->adminUrl('news'), [
            'title' => 'Rich story', 'category' => NewsArticle::CATEGORIES[0], 'author' => 'Newsroom', 'excerpt' => 'x',
            'body' => self::RICH, 'image_pos' => '50% 50%', 'status' => 'published', 'published_at' => '2026-12-01',
            'image_media_id' => $m->id,
        ])->assertRedirect();

        $a = NewsArticle::where('title', 'Rich story')->firstOrFail();
        $this->assertSame($m->path, $a->image);
        $this->assertStringNotContainsString('script', $a->body);

        // deleting the story must not delete the library file
        $this->delete($this->adminUrl("news/{$a->id}"))->assertRedirect();
        Storage::disk('public')->assertExists($m->path);
    }

    public function test_career_description_is_cleaned_and_sent_to_the_page(): void
    {
        $this->post($this->adminUrl('jobs'), [
            'title' => 'Service Lead', 'department' => 'Service', 'location' => 'Patna', 'type' => 'Full-time',
            'experience' => '5 yrs', 'summary' => 'Lead.', 'body' => self::RICH,
            'responsibilities' => "Run workshops", 'requirements' => "EV experience", 'is_open' => '1', 'sort_order' => '1',
        ])->assertRedirect();

        $job = JobOpening::where('title', 'Service Lead')->firstOrFail();
        $this->assertStringNotContainsString('script', $job->body);
        $row = collect($this->pageData('career', 'career-data')['jobs'])->firstWhere('t', 'Service Lead');
        $this->assertSame($job->body, $row['html']);
    }
}
