<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Post;
use Database\Seeders\BlogSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 19.3: blog admin CRUD (website_editor), with permission gates. */
class AdminPostsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(BlogSeeder::class);   // categories + authors
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'A new ownership guide',
            'category' => 'Ownership',
            'author_id' => Author::where('slug', 'editorial')->value('id'),
            'excerpt' => 'Short summary.',
            'body' => '<p>Body.</p>',
            'image_pos' => '50% 50%',
            'status' => 'published',
            'published_at' => '2026-12-01',
        ];
    }

    public function test_website_editor_sees_the_blog_list(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->get($this->adminUrl('posts'))->assertOk()
            ->assertSee('How to make your EV battery last five years or more');
    }

    public function test_create_generates_a_slug_and_redirects_to_edit(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('posts'), $this->payload())
            ->assertRedirect()->assertSessionHas('toast', 'Post created');

        $post = Post::where('title', 'A new ownership guide')->firstOrFail();
        $this->assertSame('a-new-ownership-guide', $post->slug);
        $this->assertSame('published', $post->status);
        $this->assertTrue($post->isLive());
    }

    public function test_slugs_are_unique(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('posts'), $this->payload());
        $this->post($this->adminUrl('posts'), $this->payload());

        $this->assertSame(['a-new-ownership-guide', 'a-new-ownership-guide-2'],
            Post::where('title', 'A new ownership guide')->orderBy('id')->pluck('slug')->all());
    }

    public function test_update_changes_fields(): void
    {
        $this->actingAs($this->staff('website_editor'));
        $post = Post::where('slug', 'graphene-vs-lithium')->firstOrFail();

        $this->put($this->adminUrl('posts/'.$post->id), $this->payload([
            'title' => 'Graphene vs lithium (updated)',
            'slug' => 'graphene-vs-lithium',
            'status' => 'draft',
        ]))->assertRedirect();

        $post->refresh();
        $this->assertSame('Graphene vs lithium (updated)', $post->title);
        $this->assertSame('draft', $post->status);
    }

    public function test_delete_removes_the_post_and_its_uploaded_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('posts'), $this->payload([
            'image' => UploadedFile::fake()->image('cover.jpg'),
        ]))->assertRedirect();

        $post = Post::where('title', 'A new ownership guide')->firstOrFail();
        Storage::disk('public')->assertExists($post->image);

        $this->delete($this->adminUrl('posts/'.$post->id))->assertRedirect(route('admin.posts.index'));

        $this->assertModelMissing($post);
        Storage::disk('public')->assertMissing($post->image);
    }

    public function test_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('posts'), $this->payload(['category' => 'Not A Category']))
            ->assertSessionHasErrors('category');
        $this->assertSame(8, Post::count());   // only the seeded posts
    }

    public function test_roles_without_blog_permission_are_blocked(): void
    {
        $this->actingAs($this->staff('hr'));

        $this->get($this->adminUrl('posts'))->assertForbidden();
        $this->post($this->adminUrl('posts'), $this->payload())->assertForbidden();
        $this->get($this->adminUrl('/'))->assertDontSee('href="'.route('admin.posts.index').'"', false);
    }
}
