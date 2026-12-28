<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * App bell (2026-12-27): a list built from what the server already knows, newest first. No table and no push
 * (shared hosting): the phone polls on open and keeps read state itself. "Needs fix" is added on the phone.
 *
 * kinds: follow_up (due today/tomorrow or overdue ≤ 7 days, no later visit to that store) · long_break (the
 * manager's Long break alert, last 2 days) · request (check-in-again request answered, last 2 days) ·
 * update (a newer APK than the phone's X-App-Version).
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user();
        $tz = config('app.display_timezone');
        $today = now($tz)->startOfDay();
        $ms = fn (Carbon $t) => $t->getTimestampMs();
        $items = [];

        // Follow-ups due: the latest visit to each store is a follow-up dated up to tomorrow
        $latest = $employee->visits()->where('started_at', '>=', $today->copy()->subDays(60)->utc())
            ->with('customer:id,name')->orderByDesc('started_at')->get(['id', 'customer_id', 'outcome', 'follow_up_on', 'started_at'])
            ->unique('customer_id');
        foreach ($latest as $v) {
            /** @var Visit $v */
            if ($v->outcome !== 'follow_up' || ! $v->follow_up_on) {
                continue;
            }
            $due = Carbon::parse($v->follow_up_on->toDateString(), $tz);
            if ($due->gt($today->copy()->addDay()) || $due->lt($today->copy()->subDays(7))) {
                continue;
            }
            $when = match (true) {
                $due->isSameDay($today) => 'today',
                $due->gt($today) => 'tomorrow',
                default => 'overdue since '.$due->format('j M'),
            };
            $items[] = ['id' => "follow_up-{$v->id}", 'kind' => 'follow_up', 'at' => $ms($due->copy()->setTime(9, 0)->utc()),
                'title' => 'Follow up: '.($v->customer->name ?? 'store'), 'text' => "Due $when."];
        }

        foreach ($employee->alerts()->where('type', 'long_break')->where('occurred_at', '>=', $today->copy()->subDay()->utc())->get() as $a) {
            $items[] = ['id' => "alert-{$a->id}", 'kind' => 'long_break', 'at' => $ms($a->occurred_at),
                'title' => 'Long break', 'text' => $a->message.' Your manager can see this.'];
        }

        foreach ($employee->checkinRequests()->whereIn('status', ['approved', 'rejected'])->whereNotNull('decided_at')
            ->where('decided_at', '>=', $today->copy()->subDay()->utc())->get() as $r) {
            $ok = $r->status === 'approved';
            $items[] = ['id' => "request-{$r->id}", 'kind' => 'request', 'at' => $ms($r->decided_at),
                'title' => $ok ? 'Check in again: approved' : 'Check in again: rejected',
                'text' => trim(($ok ? 'You can start a new session today.' : 'No more check-in today.').($r->note ? " “{$r->note}”" : ''))];
        }

        $latestVersion = (int) config('tracker.latest_app_version');
        if ($latestVersion > (int) $request->header('X-App-Version') && config('tracker.apk_url')) {
            $items[] = ['id' => "update-$latestVersion", 'kind' => 'update', 'at' => $ms($today->copy()->utc()),
                'title' => 'Update available', 'text' => 'A new version of the app is ready. It can wait.'];
        }

        usort($items, fn ($a, $b) => $b['at'] <=> $a['at']);

        return ['items' => $items];
    }
}
