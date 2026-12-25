<?php

namespace App\Providers;

use App\Models\Author;
use App\Models\Employee;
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

        // Swatches only for colours that carry a real hex (Storm today); [hex, name, image?].
        $sw = collect($p->colors ?? [])
            ->filter(fn ($c) => ! empty($c['hex']))
            ->map(fn ($c) => array_values(array_filter(
                [$c['hex'], $c['name'] ?? '', $url($c['image'] ?? null)],
                fn ($x) => $x !== null,
            )))->values()->all();

        return array_filter([
            'id' => $p->slug,
            'n' => $p->name,
            'c' => $sw[0][0] ?? '#f0532b',                 // card accent = first swatch, else flame
            'tag' => $p->is_featured ? 'Featured' : $p->category?->name,
            'f' => $p->is_featured ? true : null,          // hero turntable shows featured only (null → dropped)
            'cats' => array_values(array_filter([$p->category?->name])),
            'img' => $url(collect($p->images)->first()),
            'pos' => '50% 50%',
            'sw' => $sw ?: null,                           // null → script shows no swatches
            'v' => $v,
        ], fn ($x) => $x !== null);
    }
}
