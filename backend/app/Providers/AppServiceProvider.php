<?php

namespace App\Providers;

use App\Models\Employee;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
    }
}
