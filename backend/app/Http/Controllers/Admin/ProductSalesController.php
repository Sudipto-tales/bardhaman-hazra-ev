<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\VisitItem;
use App\Support\DisplayTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * reports-products.html (Step 15.8, Blade instead of the doc's Filament ProductSales page). Per product name:
 * visits, quantity, deal, paid, pending. Default Outcome = Order ("sold"). Access: ViewAny:SalesReport.
 */
class ProductSalesController extends Controller
{
    public const PERIODS = ['this_month' => 'This month', 'last_month' => 'Last month', 'this_week' => 'This week',
        '30d' => 'Last 30 days', 'all' => 'All time'];

    private const SORTS = ['product' => 'visit_items.product_name', 'visits' => 'visit_count', 'qty' => 'qty',
        'deal' => 'deal', 'paid' => 'paid', 'pending' => 'pending'];

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('ViewAny:SalesReport'), 403);

        $base = self::query($request);
        $sort = (string) $request->query('sort', '-deal');
        $col = self::SORTS[ltrim($sort, '-')] ?? 'deal';
        $rows = (clone $base)->selectRaw('COALESCE(SUM(visit_items.deal_amount), 0) - COALESCE(SUM(visit_items.paid_amount), 0) AS pending')
            ->orderBy($col, str_starts_with($sort, '-') ? 'desc' : 'asc')->orderBy('visit_items.product_name')
            ->paginate(50)->withQueryString();

        $all = (clone $base)->get();   // one row per product: small
        $byDeal = $all->sortByDesc('deal')->take(10);

        return view('admin.reports.products', [
            'rows' => $rows,
            'totals' => (object) ['visits' => $all->sum('visit_count'), 'qty' => $all->sum('qty'), 'deal' => $all->sum('deal'), 'paid' => $all->sum('paid')],
            'bars' => $byDeal->map(fn ($p) => ['l' => $p->sku ?: mb_strimwidth($p->product_name, 0, 8, '…'), 'v' => round($p->deal / 100000, 2)])->values(),
            'top' => $all->sortByDesc('qty')->filter(fn ($p) => $p->qty > 0)->take(4)->values(),
            'periodLabel' => self::PERIODS[self::period($request)],
            'employees' => Employee::whereHas('visits')->orderBy('name')->pluck('name', 'id'),
            'categories' => ProductCategory::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public static function period(Request $request): string
    {
        return array_key_exists($p = (string) $request->query('period'), self::PERIODS) ? $p : 'this_month';
    }

    /** Filtered per-product rows (page + Excel). ?period= &employee= &outcome= (default order, "any" = all) &category= &q= */
    public static function query(Request $request): Builder
    {
        $today = DisplayTime::now()->startOfDay();
        [$from, $to] = match (self::period($request)) {
            'this_month' => [$today->copy()->startOfMonth(), $today->copy()->addDay()],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->startOfMonth()],
            'this_week' => [$today->copy()->startOfWeek(), $today->copy()->addDay()],
            '30d' => [$today->copy()->subDays(29), $today->copy()->addDay()],
            'all' => [null, null],
        };
        $outcome = (string) $request->query('outcome', 'order');

        return VisitItem::productSales()
            ->when($from, fn ($q) => $q->where('visits.started_at', '>=', $from->copy()->utc())->where('visits.started_at', '<', $to->copy()->utc()))
            ->when($request->query('employee'), fn ($q, $id) => $q->where('visits.employee_id', $id))
            ->when($outcome !== 'any' && $outcome !== '', fn ($q) => $q->where('visits.outcome', $outcome))
            ->when($request->query('category'), fn ($q, $id) => $q->where('products.product_category_id', $id))
            ->when(trim((string) $request->query('q')), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('visit_items.product_name', 'like', "%$s%")->orWhere('products.sku', 'like', "%$s%")));
    }
}
