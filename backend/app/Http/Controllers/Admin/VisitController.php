<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Visit;
use App\Support\DisplayTime;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** visits.html + visit-view.html (replaces Filament VisitResource). Read-only: reports come from the app. */
class VisitController extends Controller
{
    public const PERIODS = ['today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Visit::class);

        $query = self::filtered($request);
        $stats = (clone $query)->reorder()->toBase()->selectRaw(
            'COUNT(*) as visits, SUM(outcome = ?) as orders, COALESCE(SUM(total_amount), 0) as deal,
             COALESCE(SUM(paid_amount), 0) as paid, AVG(rating) as rating', ['order'])->first();
        $far = (int) config('visits.far_from_store_m');
        $stats->far = (clone $query)->reorder()
            ->whereRaw("distance_from_store_m > GREATEST($far, (SELECT radius_m FROM customers WHERE customers.id = visits.customer_id))")->count();

        $group = in_array($request->query('group'), ['emp', 'outcome']) ? $request->query('group') : null;
        if ($group === 'emp') {
            $query->orderBy(Employee::select('name')->whereColumn('employees.id', 'visits.employee_id'));
        } elseif ($group === 'outcome') {
            $query->orderBy('outcome');
        }
        ListQuery::sort($query, $request, [
            'id' => 'id', 'deal' => 'total_amount', 'paid' => 'paid_amount', 'rating' => 'rating', 'when' => 'submitted_at',
        ], '-when');

        return view('admin.visits.index', [
            'visits' => $query->with(['employee', 'customer'])->paginate(ListQuery::perPage())->withQueryString(),
            'stats' => $stats,
            'group' => $group,
            'employees' => Employee::whereHas('visits')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Visit $visit): View
    {
        $this->authorize('view', $visit);
        $visit->load(['employee', 'customer' => fn ($q) => $q->withCount('visits'), 'contact', 'items.product', 'photos', 'review']);

        return view('admin.visits.show', ['visit' => $visit]);
    }

    /** Search + filters from the query string (?q=&employee=&outcome=&period=&flag=1) */
    public static function filtered(Request $request): Builder
    {
        $query = Visit::query();

        if ($q = trim((string) $request->query('q'))) {
            $id = ltrim($q, '#');
            $query->where(fn (Builder $w) => $w
                ->when(ctype_digit($id), fn ($w) => $w->orWhere('visits.id', (int) $id))
                ->orWhereIn('customer_id', ListQuery::search(Customer::select('id'), $q, ['name', 'area']))
                ->orWhereIn('employee_id', ListQuery::search(Employee::select('id'), $q, ['name'])));
        }

        $query->when($request->query('employee'), fn ($q, $id) => $q->where('employee_id', $id))
            ->when($request->query('outcome'), fn ($q, $o) => $q->where('outcome', $o))
            ->when($request->query('flag') === '1', fn ($q) => $q->flagged());

        $today = DisplayTime::now()->startOfDay();
        [$from, $to] = match ($request->query('period')) {
            'today' => [$today, $today->copy()->endOfDay()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()->endOfDay()],
            '7d' => [$today->copy()->subDays(6), $today->copy()->endOfDay()],
            '30d' => [$today->copy()->subDays(29), $today->copy()->endOfDay()],
            default => [null, null],
        };
        if ($from) {
            $query->whereBetween('submitted_at', [$from->copy()->utc(), $to->copy()->utc()]);   // local days → UTC
        }

        return $query;
    }
}
