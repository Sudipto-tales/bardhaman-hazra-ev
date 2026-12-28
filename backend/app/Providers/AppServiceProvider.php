<?php

namespace App\Providers;

use App\Models\Author;
use App\Models\Employee;
use App\Models\JobOpening;
use App\Models\NewsArticle;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Support\Settings;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // website OTP SMS (Step 16c): add a provider class here when one is chosen
        $this->app->bind(SmsSender::class, fn () => match (config('services.sms.driver')) {
            'log' => new LogSmsSender,
            default => throw new InvalidArgumentException('Unknown SMS driver: '.config('services.sms.driver')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // All input goes through validated requests. Never pass $request->all() to create/update/fill.
        Model::unguard();

        // Step 18e: admin-edited settings override config() before anything reads it
        Settings::apply();

        // App login: 5/min per phone+IP, 20/min per IP (stops phone-number spraying).
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Employee::normalizePhone((string) $request->input('phone')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);

        // Website forms (Step 16b): 5/min and 30/day per IP across all forms
        RateLimiter::for('site-forms', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perDay(30)->by($request->ip()),
        ]);
        RateLimiter::for('site-otp', fn (Request $request) => [  // per-mobile limits live in App\Services\Otp
            Limit::perMinute(10)->by($request->ip()),
            Limit::perDay(50)->by($request->ip()),
        ]);
        RateLimiter::for('site-lookups', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Super Admin passes every check (was Shield's gate intercept)
        Gate::before(fn ($user) => $user instanceof User && $user->hasRole('super_admin') ? true : null);

        // Role policy: spatie's Role model sits outside policy discovery (vendor model)
        Gate::policy(Role::class, RolePolicy::class);

        // Scooters page: live data from the catalogue — the "Featured" strip and the
        // full lineup grid/hero (public/scripts/models.js reads $models; see mapToLineup()).
        View::composer('site.models', function ($view) {
            $products = Product::where('is_active', true)->with('category:id,name')
                ->orderBy('sort_order')->orderBy('name')->get();
            $view->with([
                'featured' => $products->where('is_featured', true)->values(),
                'models' => $products->map(fn (Product $p) => $this->mapToLineup($p))->values(),
            ]);
        });

        // Homepage: the "electric family" strip (#collection, top 6 by tier) + the "one sheet"
        // lineup (#lrows, all models) read #home-data; the inline script falls back to its own
        // prototype array when the script is absent (keeps html/website/ standalone + parity). (Step 19.2)
        View::composer('site.index', function ($view) {
            // Lower rank = shown first. Picks Storm, Lima, Thunder, Neon, Xplore 2.0, X1 as the family.
            $tier = [
                'Flagship' => 1, 'Ultra Premium' => 2, 'Exclusive' => 3,
                'Premium' => 4, 'High-speed' => 5, 'Premium Entry' => 6,
            ];
            $products = Product::where('is_active', true)->with('category:id,name')
                ->orderBy('sort_order')->get();
            $ranked = $products
                ->sortBy(fn (Product $p) => ($tier[$p->category?->name] ?? 9) * 1000 + $p->sort_order)
                ->values();
            $view->with('homeData', [
                'family' => $ranked->take(6)->map(fn (Product $p) => $this->mapToHome($p))->values(),
                'models' => $products->map(fn (Product $p) => $this->mapToHome($p))->values(),
                // Newsroom bento (#bento): latest 4 published articles, in the inline news[] shape.
                'news' => $this->homeNews(),
            ]);
        });

        // Every other page: the live catalogue as #catalog-data (rendered by partials/api). public/scripts/data.js
        // swaps its prototype HZ.MODELS for it, so model pickers, the scooter detail page (ev-details.js), the
        // dealer count and the story facts all use the real products. Home + Scooters inject their own data.
        View::composer('site.partials.api', function ($view) {
            if (in_array($view->getData()['page'] ?? null, ['index', 'models'], true)) {
                return;
            }
            $view->with('catalog', Product::where('is_active', true)
                ->with(['category:id,name', 'brochures' => fn ($q) => $q->published()])
                ->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (Product $p) => $this->mapToCatalog($p))->values());
        });

        // Blog pages: live posts/categories/authors from the DB (public/scripts/pages/{listing,article}.js
        // read #listing-data), replacing the hardcoded window.HZ.POSTS/POST_CATS/AUTHORS in data.js.
        View::composer(['site.blog', 'site.blog-single'], function ($view) {
            $view->with('listing', $this->blogListing());
        });

        // News pages: live newsroom articles from the DB (public/scripts/pages/{listing,article}.js
        // read #listing-data), replacing the hardcoded window.HZ.NEWS in data.js. (Step 19.4)
        View::composer(['site.news', 'site.news-single'], function ($view) {
            $view->with('listing', $this->newsListing());
        });

        // Career page: live openings from the DB (public/scripts/pages/career.js reads #career-data),
        // replacing the hardcoded JOBS array in that script. (Step 19.5)
        View::composer('site.career', function ($view) {
            $view->with('openings', $this->careerListing());
        });

        // Staff "last login" column on the Staff page
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }

    /**
     * Blog data for the public /blog + /blog-single pages, in the exact shape
     * public/scripts/pages/{listing,article}.js read (the old window.HZ.POSTS/POST_CATS/AUTHORS).
     * Only published posts are exposed. Design images keep their assets/* path; uploads resolve to /storage.
     *
     * @return array{items: \Illuminate\Support\Collection, cats: \Illuminate\Support\Collection, authors: \Illuminate\Support\Collection}
     */
    private function blogListing(): array
    {
        $url = fn (?string $p) => $p && ! str_contains($p, '://') && ! str_starts_with($p, 'assets/')
            ? Storage::disk('public')->url($p) : $p;

        return [
            'items' => Post::published()->with('author')->orderByDesc('published_at')->get()
                ->map(fn (Post $p) => array_filter([
                    'slug' => $p->slug,
                    'title' => $p->title,
                    'category' => $p->category,
                    'date' => $p->published_at?->format('Y-m-d'),
                    'read' => $p->read_minutes,
                    'author' => $p->author?->slug,
                    'img' => $url($p->image),
                    'pos' => $p->image_pos,
                    'featured' => $p->is_featured ?: null,
                    'excerpt' => $p->excerpt,
                    'body' => (string) $p->body,  // always a string so article.js's x.body.match() is safe
                    'pending' => $p->pending,
                    'link' => $p->link,
                ], fn ($v) => $v !== null))->values(),
            'cats' => PostCategory::orderBy('sort_order')->orderBy('name')->pluck('name')->values(),
            'authors' => Author::orderBy('slug')->get()->keyBy('slug')->map(fn (Author $a) => array_filter([
                'name' => $a->name,
                'role' => $a->role,
                'c' => $a->color,
            ], fn ($v) => $v !== null)),
        ];
    }

    /** Latest 4 live news articles for the homepage bento: {d,k,t,p,src,pos,tint,href}. */
    private function homeNews(): array
    {
        $tint = ['Industry news' => '#7b2ff7', 'West Bengal' => '#f0532b', 'Government & policy' => '#12a5e0', 'Guides' => '#a41fbf'];

        return NewsArticle::published()->orderByDesc('published_at')->limit(4)->get()
            ->map(fn (NewsArticle $a) => [
                'd' => $a->published_at->timezone(config('app.display_timezone', 'Asia/Kolkata'))->format('M Y'),
                'k' => $a->category,
                't' => $a->title,
                'p' => (string) $a->excerpt,
                'src' => $a->image ? (str_contains($a->image, '://') ? $a->image
                    : (str_starts_with($a->image, 'assets/') ? asset($a->image) : Storage::disk('public')->url($a->image))) : asset('assets/storm.webp'),
                'pos' => $a->image_pos ?: '50% 50%',
                'tint' => $tint[$a->category] ?? '#f0532b',
                'href' => route('site.news-single').'?slug='.$a->slug,
            ])->values()->all();
    }

    /**
     * Newsroom data for the public /news + /news-single pages, in the exact shape
     * public/scripts/pages/{listing,article}.js read (the old window.HZ.NEWS). Only published
     * articles are exposed. The category list is fixed (NewsArticle::CATEGORIES); the byline is a
     * plain author string, so no authors map is emitted. Design images keep their assets/* path;
     * uploads resolve to /storage.
     *
     * @return array{items: \Illuminate\Support\Collection, cats: array<int, string>}
     */
    private function newsListing(): array
    {
        $url = fn (?string $p) => $p && ! str_contains($p, '://') && ! str_starts_with($p, 'assets/')
            ? Storage::disk('public')->url($p) : $p;

        return [
            'items' => NewsArticle::published()->orderByDesc('published_at')->get()
                ->map(fn (NewsArticle $a) => array_filter([
                    'slug' => $a->slug,
                    'title' => $a->title,
                    'category' => $a->category,
                    'date' => $a->published_at?->format('Y-m-d'),
                    'author' => $a->author,
                    'img' => $url($a->image),
                    'pos' => $a->image_pos,
                    'featured' => $a->is_featured ?: null,
                    'excerpt' => $a->excerpt,
                    'body' => (string) $a->body,  // always a string so article.js's x.body.match() is safe
                    'pending' => $a->pending,
                    'link' => $a->link,
                ], fn ($v) => $v !== null))->values(),
            'cats' => NewsArticle::CATEGORIES,
        ];
    }

    /**
     * Career openings for the public /career page, in the exact shape public/scripts/pages/career.js
     * reads (the old JOBS array). Only open roles are exposed; the department→colour map (DC) stays
     * in the script. Ordered by sort_order then title.
     *
     * @return array{jobs: \Illuminate\Support\Collection}
     */
    private function careerListing(): array
    {
        return [
            'jobs' => JobOpening::open()->orderBy('sort_order')->orderBy('title')->get()
                ->map(fn (JobOpening $o) => [
                    'id' => $o->slug,
                    't' => $o->title,
                    'd' => $o->department,
                    'loc' => $o->location,
                    'type' => $o->type,
                    'exp' => $o->experience ?? '',
                    'sum' => $o->summary ?? '',
                    'do' => array_values($o->responsibilities ?? []),
                    'need' => array_values($o->requirements ?? []),
                    'html' => $o->body,      // editor description, cleaned on save (RichText, 18h) → below the lists
                ])->values(),
        ];
    }

    /**
     * Shape a product for the scooters-page lineup (public/scripts/models.js).
     * Only real data is emitted; fields we don't have (price when hidden, top speed,
     * rating, kWh, hover video) are omitted so the script hides them per product.
     */
    private function mapToLineup(Product $p): array
    {
        $url = fn (?string $path) => $path ? Storage::disk('public')->url($path) : null;
        $specs = (array) $p->specs;

        preg_match('/(\d{2,3})/', (string) ($specs['Range'] ?? ''), $m);
        $km = isset($m[1]) ? (int) $m[1] : 0;

        $price = ($p->show_price && $p->price !== null) ? (float) $p->price : null;
        $pack = $specs['Battery'] ?? '';
        $batt = strtolower($pack);
        $variant = ['p' => $price, 'km' => $km, 'kwh' => null, 'pack' => $pack];
        $v = [];
        if (str_contains($batt, 'graphene')) {
            $v['gr'] = $variant;
        }
        if (str_contains($batt, 'lith') || ! $v) {   // default to lithium-ion when battery text is unclear
            $v['li'] = $variant;
        }

        // Swatches only for colours with a real hex AND their own photo (no colour we can't picture):
        // [hex, name, image]. This page prefers the background-free cut-out (colors[].cut / products.cutout)
        // over the original photo; every other page keeps the originals.
        $sw = collect($p->colors ?? [])
            ->filter(fn ($c) => ! empty($c['hex']) && (! empty($c['cut']) || ! empty($c['image'])))
            ->map(fn ($c) => [$c['hex'], $c['name'] ?? '', $url(($c['cut'] ?? null) ?: $c['image'])])
            ->values()->all();

        return array_filter([
            'id' => $p->slug,
            'n' => $p->name,
            'c' => $sw[0][0] ?? '#f0532b',                 // card accent = first swatch, else flame
            'tag' => $p->is_featured ? 'Featured' : $p->category?->name,
            'f' => $p->is_featured ? true : null,          // hero turntable shows featured only (null → dropped)
            'cats' => array_values(array_filter([$p->category?->name])),
            'img' => $url($p->cutout ?: collect($p->images)->first()),
            'pos' => '50% 50%',
            'sw' => $sw ?: null,                           // null → script shows no swatches
            'v' => $v,
        ], fn ($x) => $x !== null);
    }

    /**
     * Shape a product for HZ.MODELS (data.js) on the pages that read it: pickers use id/name, the detail
     * page (ev-details.js) uses the rest. Only catalogue facts — no price/top speed/rating (none exist).
     * packs: battery options parsed from specs['Battery'] (gr = lead-graphene, li = lithium-ion).
     * sw: [hex, name, image] for colours that have their own photo (Storm today); other models list their
     * colours only as text in specs['Available colours'].
     */
    private function mapToCatalog(Product $p): array
    {
        $url = fn (?string $path) => $path ? Storage::disk('public')->url($path) : null;
        $specs = array_filter((array) $p->specs, fn ($v) => filled($v));
        $batt = strtolower((string) ($specs['Battery'] ?? ''));

        preg_match('/(\d{2,3})\s*km/i', (string) ($specs['Range'] ?? ''), $km);
        preg_match('/(\d+)\s*year/i', (string) ($specs['Vehicle Warranty'] ?? ''), $wy);
        preg_match('/\(([^)]*\d+V[^)]*)\)/', (string) ($specs['Battery'] ?? ''), $volt);

        $sw = collect($p->colors ?? [])
            ->filter(fn ($c) => ! empty($c['hex']) && ! empty($c['image']))
            ->map(fn ($c) => [$c['hex'], $c['name'] ?? '', $url($c['image'])])
            ->values()->all();

        return array_filter([
            'id' => $p->slug,
            'name' => $p->name,
            'tag' => $p->is_featured ? 'Featured' : $p->category?->name,
            'cat' => $p->category?->name,
            'desc' => $p->description,
            'img' => $url(collect($p->images)->first()),
            'imgs' => collect($p->images)->map($url)->filter()->values()->all(),
            'pos' => '50% 50%',
            'color' => $sw[0][0] ?? '#f0532b',
            'range' => isset($km[1]) ? (int) $km[1] : null,
            'chg' => $specs['Charging'] ?? null,
            'warr' => isset($wy[1]) ? (int) $wy[1] : null,          // vehicle warranty, years
            'load' => $specs['Max Load'] ?? null,
            'volt' => isset($volt[1]) ? trim($volt[1]) : null,
            'price' => ($p->show_price && $p->price !== null) ? (int) $p->price : null,   // one ex-showroom "from" price per model
            'packs' => array_values(array_filter([
                str_contains($batt, 'lith') ? 'li' : null,
                str_contains($batt, 'graphene') ? 'gr' : null,
            ])),
            'sw' => $sw ?: null,
            // which of this page's photos are transparent cut-outs (shown whole, never on a crop/box)
            'cuts' => collect($p->images)->merge(collect($p->colors ?? [])->pluck('image'))
                ->filter(fn ($path) => $path && $this->isTransparent($path))
                ->unique()->map($url)->values()->all() ?: null,
            'specs' => $specs,
            // published brochures [title, download url] → "Download brochure" on the scooter page (18h)
            'bro' => $p->relationLoaded('brochures') && $p->brochures->isNotEmpty()
                ? $p->brochures->map(fn ($b) => [$b->title, $b->downloadUrl()])->values()->all() : null,
        ], fn ($x) => $x !== null);
    }

    /**
     * True when a stored PNG/WebP has a transparent corner (i.e. a background-free cut-out).
     * Decoding is slow on big photos, so the answer is cached per file version (path + mtime).
     */
    private function isTransparent(string $path): bool
    {
        $disk = Storage::disk('public');
        if (! preg_match('/\.(png|webp)$/i', $path) || ! $disk->exists($path)) {
            return false;
        }

        return Cache::rememberForever('img-alpha:'.md5($path.'|'.$disk->lastModified($path)), function () use ($disk, $path) {
            $img = @imagecreatefromstring((string) $disk->get($path));
            if (! $img) {
                return false;
            }
            $w = imagesx($img) - 1;
            $h = imagesy($img) - 1;
            foreach ([[0, 0], [$w, 0], [0, $h], [$w, $h]] as [$x, $y]) {
                if ((imagecolorat($img, $x, $y) >> 24 & 0x7F) > 100) {   // GD alpha: 0 opaque … 127 clear
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Shape a product for the homepage family strip + lineup table (inline script in site.index).
     * No prices/top-speed/ratings exist in the catalogue, so cards show Range · Charge · Warranty
     * and "Price on request" instead. Swatches carry raw hex (only colours with a real hex).
     */
    private function mapToHome(Product $p): array
    {
        $specs = (array) $p->specs;

        preg_match('/(\d{2,3})/', (string) ($specs['Range'] ?? ''), $m);
        $km = isset($m[1]) ? (int) $m[1] : null;

        $warr = (string) ($specs['Vehicle Warranty'] ?? '');
        if (preg_match('/(\d+)\s*year/i', $warr, $w)) {
            $warr = $w[1].' yr';
        }

        // [hex, name, photo URL] — the family card swaps to the colour's own photo (original, not the cut-out)
        $sw = collect($p->colors ?? [])
            ->filter(fn ($c) => ! empty($c['hex']))
            ->map(fn ($c) => array_values(array_filter(
                [$c['hex'], $c['name'] ?? '', empty($c['image']) ? null : Storage::disk('public')->url($c['image'])],
                fn ($x) => $x !== null,
            )))->values()->all();

        return array_filter([
            'id' => $p->slug,
            'n' => $p->name,
            'c' => $sw[0][0] ?? '#f0532b',                     // card accent = first swatch, else flame
            'tag' => $p->is_featured ? 'Featured' : $p->category?->name,
            'cat' => $p->category?->name,                   // "Built for" + lineup filter
            'img' => collect($p->images)->first()
                ? Storage::disk('public')->url(collect($p->images)->first())
                : null,
            'pos' => '50% 50%',
            'km' => $km,
            'chg' => $specs['Charging'] ?? null,
            'warr' => $warr ?: null,
            'load' => $specs['Max Load'] ?? null,            // lineup "Max load" column
            'p' => ($p->show_price && $p->price !== null) ? (int) $p->price : null,   // null → "Price on request"
            'sw' => $sw ?: null,
        ], fn ($x) => $x !== null);
    }
}
