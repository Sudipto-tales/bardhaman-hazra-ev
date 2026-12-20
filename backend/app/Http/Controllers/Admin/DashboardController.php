<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Visit;
use App\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** index.html. Placeholder: only the cards with data today; live/attendance/report cards come in 14/15. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $today = DisplayTime::now()->startOfDay();
        $range = fn ($from, $to) => [$from->copy()->utc(), $to->copy()->utc()];

        $visits = null;
        if ($user->can('viewAny', Visit::class)) {
            $todayQ = Visit::whereBetween('submitted_at', $range($today, $today->copy()->endOfDay()));
            $count = (clone $todayQ)->count();
            $yesterday = Visit::whereBetween('submitted_at', $range($today->copy()->subDay(), $today->copy()->subDay()->endOfDay()))->count();
            $visits = [
                'today' => $count,
                'change' => $yesterday ? round(($count - $yesterday) / $yesterday * 100) : null,
                'value' => (float) (clone $todayQ)->sum('total_amount'),
                'pending' => (float) (clone $todayQ)->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as p')->value('p'),
                'week' => Visit::whereBetween('submitted_at', $range($today->copy()->startOfWeek(), $today->copy()->endOfDay()))->count(),
            ];
        }

        $employees = $user->can('viewAny', Employee::class)
            ? ['active' => Employee::where('is_active', true)->count()]
            : null;

        $hour = DisplayTime::now()->hour;

        return view('admin.dashboard', [
            'user' => $user,
            'visits' => $visits,
            'employees' => $employees,
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'),
        ]);
    }
}
