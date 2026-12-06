<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Blocks app builds older than tracker.min_app_version (sideloaded APK, no Play Store auto-update). */
class EnsureAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $min = (int) config('tracker.min_app_version');

        if ((int) $request->header('X-App-Version', 0) < $min) {
            return response()->json([
                'message' => 'Update required',
                'min_version' => $min,
                'apk_url' => config('tracker.apk_url'),
            ], 426);
        }

        return $next($request);
    }
}
