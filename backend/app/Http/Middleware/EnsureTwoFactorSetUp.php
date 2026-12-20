<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Two-step sign-in is required for all staff: send them to set it up before they use the panel. */
class EnsureTwoFactorSetUp
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->hasTwoFactorSetUp()) {
            return redirect()->route('admin.two-factor.setup');
        }

        return $next($request);
    }
}
