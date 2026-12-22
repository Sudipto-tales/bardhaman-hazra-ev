<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;

class TouchLastContact
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $employee = $request->user();
        if ($employee instanceof Employee && (! $employee->last_contact_at || $employee->last_contact_at->lt(now()->subMinute()))) {
            $employee->forceFill(['last_contact_at' => now()])->saveQuietly(); // max one write a minute
        }

        return $response;
    }
}
