<?php

namespace App\Tracking;

use App\Models\Alert;
use App\Models\User;
use App\Notifications\AlertNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Sends alerts to staff as database (bell) notifications, plus optional e-mail for critical ones.
 * Replaces the Filament notification used in the doc (Filament was removed in Step 18c): the bell in the
 * admin shell reads the staff member's unread `notifications` rows.
 */
final class AlertNotifier
{
    /** Alerts collected inside digest(); null = notify at once. */
    private static ?array $pending = null;

    /** Runs $fn; everything it raises goes out as ONE notification per staff member (alerts:check). */
    public static function digest(callable $fn): void
    {
        self::$pending = [];
        try {
            $fn();
        } finally {
            $alerts = self::$pending;
            self::$pending = null;
        }
        self::notify($alerts);
    }

    public static function send(Alert $alert): void
    {
        if ($alert->severity === 'info') {
            return; // Alerts page only
        }
        if (self::$pending !== null) {
            self::$pending[] = $alert;

            return;
        }
        self::notify([$alert]);
    }

    /** @param  list<Alert>  $alerts */
    private static function notify(array $alerts): void
    {
        if (! $alerts) {
            return;
        }

        $staff = User::where('is_active', true)->get()
            ->filter(fn (User $u) => $u->can('viewAny', Alert::class));

        if ($staff->isEmpty()) {
            return;
        }

        $tz = config('app.display_timezone');
        $line = fn (Alert $a) => $a->label().' · '.$a->employee->name;
        $time = fn (Alert $a) => $a->occurred_at->copy()->tz($tz)->format('H:i');
        $critical = collect($alerts)->contains('severity', 'critical');
        $one = count($alerts) === 1 ? $alerts[0] : null;
        $url = route('admin.alerts.index');

        Notification::send($staff, new AlertNotification([
            'title' => $one ? $line($one) : count($alerts).' new alerts',
            'body' => $one ? "{$one->message} · {$time($one)}"
                : collect($alerts)->take(5)->map($line)->join(' · ').(count($alerts) > 5 ? ' …' : ''),
            'icon' => $critical ? 'error' : 'warning',
            'color' => $critical ? 'alert' : 'warn',
            'url' => $url,
        ]));

        if (! config('alerts.email_critical')) {
            return;
        }
        $emails = config('alerts.email_to') ?: $staff->pluck('email')->filter()->values()->all();
        foreach (collect($alerts)->where('severity', 'critical') as $alert) {
            $body = "{$alert->message}\nEmployee: {$alert->employee->name} ({$alert->employee->phone})\nTime: {$time($alert)}\n\n".$url;
            $subject = "[Critical] {$line($alert)}";

            // After the response: the phone's API call never waits for SMTP
            dispatch(fn () => Mail::raw($body, fn ($m) => $m->to($emails)->subject($subject)))->afterResponse();
        }
    }
}
