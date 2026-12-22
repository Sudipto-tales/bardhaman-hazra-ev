<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Employee;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * alerts.html (replaces the Filament AlertResource). Read-only: the server raises and resolves alerts
 * (heartbeat, uploads, alerts:check). "What needs attention" = the Active filter; "what's new" = the bell.
 */
class AlertController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Alert::class);

        // Opening the page clears the bell: database notifications are the only read state (12.2).
        $request->user()->unreadNotifications->markAsRead();

        $stateTypes = collect(config('alerts.types'))->filter(fn ($t) => $t[2])->keys();

        $query = $this->filtered($request, $stateTypes);
        $counts = (clone $query)->toBase()->selectRaw(
            "SUM(severity = 'critical') as critical, SUM(severity = 'warning') as warning, SUM(severity = 'info') as info"
        )->first();
        $counts->active = (clone $query)->whereNull('resolved_at')->whereIn('type', $stateTypes)->count();

        ListQuery::sort($query, $request, ['when' => 'occurred_at'], '-when');

        return view('admin.alerts.index', [
            'alerts' => $query->with('employee')->paginate(ListQuery::perPage())->withQueryString(),
            'counts' => $counts,
            'employees' => Employee::whereHas('alerts')->orderBy('name')->pluck('name', 'id'),
            'types' => collect(config('alerts.types'))->map(fn ($t) => $t[0])->all(),
        ]);
    }

    /** Filters from the query string (?severity=&type=&employee=&active=1). */
    private function filtered(Request $request, $stateTypes): Builder
    {
        return Alert::query()
            ->when($request->query('severity'), fn ($q, $s) => $q->where('severity', $s))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('employee'), fn ($q, $id) => $q->where('employee_id', $id))
            ->when($request->query('active') === '1',
                fn ($q) => $q->whereNull('resolved_at')->whereIn('type', $stateTypes));
    }
}
