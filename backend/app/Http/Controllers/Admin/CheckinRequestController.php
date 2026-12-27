<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckinRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Approve / reject a "check in again" request (2026-12-27), from the employee page popup or banner. */
class CheckinRequestController extends Controller
{
    public function decide(Request $request, CheckinRequest $checkinRequest): RedirectResponse
    {
        abort_unless($request->user()->can('Update:Attendance'), 403);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($checkinRequest->state() !== 'pending') {
            return back()->with('toast', 'This request was already '.$checkinRequest->state());
        }

        $checkinRequest->update([
            'status' => $data['decision'],
            'note' => $data['note'] ?? null,
            'decided_by_user_id' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return redirect()->route('admin.employees.show', $checkinRequest->employee_id)
            ->with('toast', $data['decision'] === 'approved' ? 'Approved · they can check in again today' : 'Rejected · no more check-in today');
    }
}
