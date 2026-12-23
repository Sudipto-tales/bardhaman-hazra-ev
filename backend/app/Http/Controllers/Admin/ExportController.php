<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailySummary;
use App\Models\Visit;
use App\Reports\AttendanceSheet;
use App\Reports\Export;
use App\Support\DisplayTime;
use Illuminate\Http\Request;

/**
 * Step 15.4: every Excel download, one place. Each report reuses its page's own filtered query with the same
 * query string, so the file always matches what the page shows (search and filters; fixed sort).
 * Who can export = who can view the page.
 */
class ExportController extends Controller
{
    public function __invoke(Request $request, string $report)
    {
        $user = $request->user();
        abort_unless(match ($report) {
            'distance' => $user->can('ViewAny:DistanceReport'),
            'attendance' => $user->can('viewAny', Attendance::class),
            'products' => $user->can('ViewAny:SalesReport'),
            'visits' => $user->can('viewAny', Visit::class),
            default => abort(404),
        }, 403);

        $tz = config('app.display_timezone');
        $stamp = DisplayTime::now()->format('Y-m-d');

        return match ($report) {
            'distance' => $this->distance($request, $tz, $stamp),
            'attendance' => AttendanceSheet::xlsx((string) $request->query('month', DisplayTime::now()->format('Y-m'))),
            'products' => Export::xlsx("product-sales-$stamp.xlsx",
                ['Product', 'SKU', 'Category', 'Visits', 'Quantity', 'Deal (₹)', 'Paid (₹)', 'Pending (₹)'],
                ProductSalesController::query($request)->orderByDesc('deal')->get()
                    ->map(fn ($i) => [$i->product_name, $i->sku, $i->category, (int) $i->visit_count, (float) $i->qty,
                        (float) $i->deal, (float) $i->paid, round($i->deal - $i->paid, 2)])),
            'visits' => $this->visits($request, $tz, $stamp),
        };
    }

    private function distance(Request $request, string $tz, string $stamp)
    {
        [$from, $to] = DistanceReportController::range($request);

        return Export::xlsx("distance-{$from->toDateString()}-to-{$to->toDateString()}.xlsx",
            ['Date', 'Employee', 'Distance (km)', 'Moving (h)', 'Stopped (h)', 'Stops', 'Longest stop (min)',
                'Top speed (km/h)', 'First', 'Last', 'Fake GPS points'],
            DistanceReportController::query($request, $from, $to)->with('employee:id,name')
                ->orderByDesc('date')->orderBy('id')->lazy()          // id: stable pages for lazy()
                ->map(fn (DailySummary $s) => [
                    $s->date, $s->employee->name,
                    round($s->distance_m / 1000, 2), round($s->moving_sec / 3600, 2), round($s->stopped_sec / 3600, 2),
                    $s->stop_count, intdiv($s->longest_stop_sec, 60), round($s->max_speed * 3.6),
                    $s->first_at?->tz($tz)->format('H:i'), $s->last_at?->tz($tz)->format('H:i'), $s->mock_points,
                ]));
    }

    /** Sales by employee (15.7): the Visits page's filters; group in Excel with a pivot or sort. */
    private function visits(Request $request, string $tz, string $stamp)
    {
        $outcomes = config('visits.outcomes');

        return Export::xlsx("visits-$stamp.xlsx",
            ['Date', 'Time', 'Employee', 'Store', 'Store phone', 'City', 'Outcome', 'Products', 'Deal (₹)', 'Paid (₹)',
                'Pending (₹)', 'Payment', 'Follow-up on', 'Employee rating', 'Store review', 'Flags'],
            VisitController::filtered($request)->with(['employee:id,name', 'customer:id,name,phone,city,radius_m', 'items', 'review'])
                ->orderByDesc('submitted_at')->orderBy('id')->lazy()
                ->map(function (Visit $v) use ($tz, $outcomes) {
                    $at = $v->submitted_at->copy()->tz($tz);

                    return [
                        $at->format('Y-m-d'), $at->format('H:i'), $v->employee?->name,
                        $v->customer?->name, $v->customer?->phone, $v->customer?->city,
                        $outcomes[$v->outcome] ?? $v->outcome,
                        $v->items->map(fn ($i) => $i->product_name.($i->quantity ? ' × '.(float) $i->quantity : ''))->join(', '),
                        (float) $v->total_amount, (float) $v->paid_amount, (float) ($v->total_amount - $v->paid_amount),
                        $v->payment_mode, $v->follow_up_on?->format('Y-m-d'), $v->rating, $v->review?->rating,
                        collect($v->flags())->map(fn ($f) => Visit::FLAGS[$f])->join(', '),
                    ];
                }));
    }
}
