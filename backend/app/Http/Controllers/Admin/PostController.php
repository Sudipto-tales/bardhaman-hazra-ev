<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Media;
use App\Support\ListQuery;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Blog admin (Step 19.3). Posts that the public /blog + /blog-single pages render (via the
 * site.blog composer). Categories and authors are seeded; the form picks from them.
 */
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Post::class);

        $query = Post::query()->with('author:id,name');
        ListQuery::search($query, $request->query('q'), ['title', 'excerpt']);
        $query->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when(in_array($request->query('status'), ['draft', 'published'], true),
                fn ($q) => $q->where('status', $request->query('status')));
        ListQuery::sort($query, $request, [
            'title' => 'title', 'category' => 'category', 'status' => 'status', 'date' => 'published_at',
        ], '-date');

        return view('admin.posts.index', [
            'posts' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'categories' => PostCategory::orderBy('sort_order')->orderBy('name')->get(),
            'stats' => [
                'total' => Post::count(),
                'published' => Post::published()->count(),
                'drafts' => Post::where('status', 'draft')->count(),
                'featured' => Post::where('is_featured', true)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Post::class);

        return $this->form(new Post(['status' => 'draft', 'image_pos' => '50% 50%']));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Post::class);
        $post = new Post();
        $this->save($post, $request);

        return redirect()->route('admin.posts.edit', $post)->with('toast', __('Post created'));
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        return $this->form($post);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $this->authorize('update', $post);
        $this->save($post, $request);

        return redirect()->route('admin.posts.edit', $post)->with('toast', __('Saved'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        if ($post->image && ! str_starts_with($post->image, 'assets/') && ! str_starts_with($post->image, 'media/')) {
            Storage::disk('public')->delete($post->image);
        }
        $post->delete();

        return redirect()->route('admin.posts.index')->with('toast', __('Post deleted'));
    }

    private function form(Post $post): View
    {
        return view('admin.posts.form', [
            'post' => $post,
            'categories' => PostCategory::orderBy('sort_order')->orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
        ]);
    }

    private function save(Post $post, Request $request): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('posts', 'slug')->ignore($post)],
            'category' => ['required', 'string', Rule::exists('post_categories', 'name')],
            'author_id' => ['nullable', 'exists:authors,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'link' => ['nullable', 'string', 'max:255'],
            'pending' => ['nullable', 'string', 'max:255'],
            'read_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],      // picked from Resources › Media (18h)
            'image_pos' => ['nullable', 'string', 'max:20'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);

        $post->fill([
            'title' => $data['title'],
            'category' => $data['category'],
            'author_id' => $data['author_id'] ?? null,
            'excerpt' => $data['excerpt'] ?? null,
            'body' => RichText::clean($data['body'] ?? null),      // editor output, allow-listed (18h)
            'link' => $data['link'] ?? null,
            'pending' => $data['pending'] ?? null,
            'read_minutes' => $data['read_minutes'] ?? null,
            'image_pos' => $data['image_pos'] ?: '50% 50%',
            'is_featured' => $request->boolean('is_featured'),
            'status' => $data['status'],
            // publishing with no date set defaults to now; a draft keeps whatever was entered
            'published_at' => $data['published_at'] ?? ($data['status'] === 'published' ? now() : $post->published_at),
        ]);

        $post->slug = $this->uniqueSlug(($data['slug'] ?? '') ?: $data['title'], $post);

        if ($request->boolean('remove_image') && $post->image && ! str_starts_with($post->image, 'assets/') && ! str_starts_with($post->image, 'media/')) {
            Storage::disk('public')->delete($post->image);
            $post->image = null;
        }
        if (! $request->hasFile('image') && ! empty($data['image_media_id'])) {
            $old = $post->image;
            $post->image = Media::find($data['image_media_id'])->path;
            if ($old && $old !== $post->image && ! str_starts_with($old, 'assets/') && ! str_starts_with($old, 'media/')) {
                Storage::disk('public')->delete($old);
            }
        }
        if ($request->hasFile('image')) {
            $old = $post->image;
            $post->image = $request->file('image')->store('posts', 'public');
            if ($old && ! str_starts_with($old, 'assets/') && ! str_starts_with($old, 'media/')) {
                Storage::disk('public')->delete($old);
            }
        }

        $post->save();
    }

    /** Slugify and de-duplicate (append -2, -3, …), ignoring the post itself. */
    private function uniqueSlug(string $source, Post $post): string
    {
        $base = Str::slug($source) ?: 'post';
        $slug = $base;
        $n = 2;
        while (Post::where('slug', $slug)->whereKeyNot($post->getKey())->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
