<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        // DB stores UTC; admin shows/enters times in local time
        FilamentTimezone::set(config('app.display_timezone'));

        // Super Admin passes every check (was Shield's gate intercept; Shield goes in Step 18c)
        Gate::before(fn ($user) => $user instanceof User && $user->hasRole('super_admin') ? true : null);

        // Shield's Role policy sits outside policy discovery (vendor model)
        Gate::policy(Role::class, RolePolicy::class);

        // Staff "last login" column on the Staff page
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }
}
