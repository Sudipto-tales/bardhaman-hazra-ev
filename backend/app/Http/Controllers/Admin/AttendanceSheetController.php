<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Reports\AttendanceSheet;
use App\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** attendance-sheet.html (Step 15.6): month grid from AttendanceSheet::build(), same day logic as the Daily page. */
class AttendanceSheetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $current = DisplayTime::now()->format('Y-m');
        $month = (string) $request->query('month', $current);
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 && $month <= $current, 404);

        // Month picker: last 12 months
        $months = collect(range(0, 11))->mapWithKeys(function (int $i) {
            $m = DisplayTime::now()->startOfMonth()->subMonthsNoOverflow($i);

            return [$m->format('Y-m') => $m->format('F Y')];
        });
        if (! $months->has($month)) {
            $months->put($month, Carbon::parse("$month-01")->format('F Y'));
        }

        return view('admin.attendance.sheet', ['sheet' => AttendanceSheet::build($month), 'month' => $month, 'months' => $months]);
    }
}
