<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/** Staff with a temporary password must change it (profile page) before using the panel. */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        // MFA setup routes must pass too: required 2FA sends a first-time user to setup first,
        // then this middleware sends them to the profile page (no redirect loop).
        $user = $request->user();

        // Filament's "2FA required" middleware runs after this one (route level): let it send the
        // user to 2FA setup first, otherwise the profile redirect wins and setup is skipped.
        if ($user && Filament::getCurrentPanel()?->isMultiFactorAuthenticationRequired()
            && ! MultiFactorChallenge::make()->hasEnabledProviders($user)) {
            return $next($request);
        }

        if ($user?->must_change_password
            && ! $request->routeIs('filament.admin.auth.profile', 'filament.admin.auth.logout',
                'filament.admin.auth.multi-factor-authentication.*', 'livewire.*')) {
            return redirect()->route('filament.admin.auth.profile');
        }

        return $next($request);
    }
}
