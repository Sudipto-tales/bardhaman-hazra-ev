<?php

namespace App\Providers;

use App\Models\Employee;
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

        // Scooters page: live "Featured" strip from the catalogue (Storm/Neon/Lima by default)
        View::composer('site.models', function ($view) {
            $view->with('featured', Product::where('is_featured', true)->where('is_active', true)
                ->with('category:id,name')->orderBy('sort_order')->orderBy('name')->get());
        });

        // Staff "last login" column on the Staff page
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }
}
