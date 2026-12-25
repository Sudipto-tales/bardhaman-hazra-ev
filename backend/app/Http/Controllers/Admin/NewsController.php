<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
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
 * Newsroom admin (Step 19.4). Articles that the public /news + /news-single pages render (via the
 * site.news composer). Categories are a fixed set (NewsArticle::CATEGORIES); the author is a byline.
 */
class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', NewsArticle::class);

        $query = NewsArticle::query();
        ListQuery::search($query, $request->query('q'), ['title', 'excerpt']);
        $query->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when(in_array($request->query('status'), ['draft', 'published'], true),
                fn ($q) => $q->where('status', $request->query('status')));
        ListQuery::sort($query, $request, [
            'title' => 'title', 'category' => 'category', 'status' => 'status', 'date' => 'published_at',
        ], '-date');

        return view('admin.news.index', [
            'articles' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'categories' => NewsArticle::CATEGORIES,
            'stats' => [
                'total' => NewsArticle::count(),
                'published' => NewsArticle::published()->count(),
                'drafts' => NewsArticle::where('status', 'draft')->count(),
                'featured' => NewsArticle::where('is_featured', true)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', NewsArticle::class);

        return $this->form(new NewsArticle([
            'status' => 'draft', 'image_pos' => '50% 50%', 'author' => 'Hazra Newsroom',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', NewsArticle::class);
        $article = new NewsArticle();
        $this->save($article, $request);

        return redirect()->route('admin.news.edit', $article)->with('toast', __('Story created'));
    }

    public function edit(NewsArticle $news): View
    {
        $this->authorize('update', $news);

        return $this->form($news);
    }

    public function update(Request $request, NewsArticle $news): RedirectResponse
    {
        $this->authorize('update', $news);
        $this->save($news, $request);

        return redirect()->route('admin.news.edit', $news)->with('toast', __('Saved'));
    }

    public function destroy(NewsArticle $news): RedirectResponse
    {
        $this->authorize('delete', $news);

        if ($news->image && ! str_starts_with($news->image, 'assets/') && ! str_starts_with($news->image, 'media/')) {
            Storage::disk('public')->delete($news->image);
        }
        $news->delete();

        return redirect()->route('admin.news.index')->with('toast', __('Story deleted'));
    }

    private function form(NewsArticle $news): View
    {
        return view('admin.news.form', [
            'article' => $news,
            'categories' => NewsArticle::CATEGORIES,
        ]);
    }

    private function save(NewsArticle $article, Request $request): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('news_articles', 'slug')->ignore($article)],
            'category' => ['required', 'string', Rule::in(NewsArticle::CATEGORIES)],
            'author' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'link' => ['nullable', 'string', 'max:255'],
            'pending' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],      // picked from Resources › Media (18h)
            'image_pos' => ['nullable', 'string', 'max:20'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);

        $article->fill([
            'title' => $data['title'],
            'category' => $data['category'],
            'author' => $data['author'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => RichText::clean($data['body'] ?? null),      // editor output, allow-listed (18h)
            'link' => $data['link'] ?? null,
            'pending' => $data['pending'] ?? null,
            'image_pos' => $data['image_pos'] ?: '50% 50%',
            'is_featured' => $request->boolean('is_featured'),
            'status' => $data['status'],
            // publishing with no date set defaults to now; a draft keeps whatever was entered
            'published_at' => $data['published_at'] ?? ($data['status'] === 'published' ? now() : $article->published_at),
        ]);

        $article->slug = $this->uniqueSlug(($data['slug'] ?? '') ?: $data['title'], $article);

        if ($request->boolean('remove_image') && $article->image && ! str_starts_with($article->image, 'assets/') && ! str_starts_with($article->image, 'media/')) {
            Storage::disk('public')->delete($article->image);
            $article->image = null;
        }
        if (! $request->hasFile('image') && ! empty($data['image_media_id'])) {
            $old = $article->image;
            $article->image = Media::find($data['image_media_id'])->path;
            if ($old && $old !== $article->image && ! str_starts_with($old, 'assets/') && ! str_starts_with($old, 'media/')) {
                Storage::disk('public')->delete($old);
            }
        }
        if ($request->hasFile('image')) {
            $old = $article->image;
            $article->image = $request->file('image')->store('news', 'public');
            if ($old && ! str_starts_with($old, 'assets/') && ! str_starts_with($old, 'media/')) {
                Storage::disk('public')->delete($old);
            }
        }

        $article->save();
    }

    /** Slugify and de-duplicate (append -2, -3, …), ignoring the article itself. */
    private function uniqueSlug(string $source, NewsArticle $article): string
    {
        $base = Str::slug($source) ?: 'story';
        $slug = $base;
        $n = 2;
        while (NewsArticle::where('slug', $slug)->whereKeyNot($article->getKey())->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
