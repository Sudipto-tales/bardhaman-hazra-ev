<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Holiday;
use App\Support\DisplayTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * holidays.html (replaces the Filament HolidayResource, 11.6). Three kinds of off-day rule plus
 * per-employee leave. Weekly rules already in force can't be edited or deleted (would rewrite the past).
 */
class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Holiday::class);

        $query = Holiday::with(['employee', 'createdBy']);
        if ($type = $request->query('type')) {
            $type === 'leave'
                ? $query->whereNotNull('employee_id')
                : $query->where('type', $type)->whereNull('employee_id');
        }

        return view('admin.holidays.index', [
            'holidays' => $query->orderByRaw("FIELD(type, 'weekly', 'annual', 'once')")
                ->orderBy('valid_from')->orderBy('date')->paginate(50)->withQueryString(),
            'employees' => Employee::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'tomorrow' => DisplayTime::now()->addDay()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Holiday::class);

        $data = $this->validated($request);
        $data['created_by_user_id'] = auth()->id();
        Holiday::create($data);

        return back()->with('toast', 'Saved');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $this->authorize('update', $holiday);
        abort_if($holiday->isLocked(), 403);   // weekly rule in force: add a new pattern instead

        $holiday->update($this->validated($request, $holiday));

        return back()->with('toast', 'Saved');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $this->authorize('delete', $holiday);
        abort_if($holiday->isLocked(), 403);

        $holiday->delete();

        return back()->with('toast', 'Deleted')->with('toast_icon', 'delete');
    }

    private function validated(Request $request, ?Holiday $holiday = null): array
    {
        $tomorrow = DisplayTime::now()->addDay()->toDateString();   // weekly patterns never start in the past

        $data = $request->validate([
            'type' => ['required', Rule::in(['weekly', 'annual', 'once'])],
            'day_of_week' => ['required_if:type,weekly', 'nullable', 'integer', 'between:0,6'],
            'weeks' => ['nullable', 'array'],
            'weeks.*' => ['integer', 'between:1,5'],
            'valid_from' => ['required_if:type,weekly', 'nullable', 'date', "after_or_equal:$tomorrow"],
            'date' => ['required_unless:type,weekly', 'nullable', 'date'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        // Keep only the fields the chosen kind uses (the rest stay null)
        return [
            'type' => $data['type'],
            'reason' => $data['reason'],
            'day_of_week' => $data['type'] === 'weekly' ? $data['day_of_week'] : null,
            'weeks' => $data['type'] === 'weekly' ? array_values($data['weeks'] ?? []) : null,
            'valid_from' => $data['type'] === 'weekly' ? $data['valid_from'] : null,
            'date' => $data['type'] === 'weekly' ? null : $data['date'],
            'employee_id' => $data['type'] === 'once' ? ($data['employee_id'] ?? null) : null,
        ];
    }
}
