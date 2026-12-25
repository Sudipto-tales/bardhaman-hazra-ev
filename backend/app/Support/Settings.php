<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\SettingChange;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Step 18e: admin-editable settings. Each key IS a config path (tracker.*, attendance.*, alerts.*, …):
 * saved values override config() at boot (AppServiceProvider), so every feature keeps reading config()
 * unchanged. No row = the config file / .env value (the "default").
 */
class Settings
{
    private const CACHE_KEY = 'settings.overrides';

    /**
     * section => key => [label, hint, type, unit]. Types: int (unit shown), bool (switch), lock (fixed, shown only),
     * string, email, emails (comma list), office (lat/lng/radius array or null).
     */
    public const FIELDS = [
        'general' => [
            'company.name' => ['Company name', '', 'string', null],
            'company.support_phone' => ['Support phone (shown in the app)', '', 'string', null],
        ],
        'website' => [
            'company.phone' => ['Website phone', 'Footer & contact page — also the call and WhatsApp links', 'string', null],
            'company.email' => ['Website email', 'Footer & contact page', 'email', null],
            'company.social.instagram' => ['Instagram URL', 'Public footer; blank keeps a placeholder link', 'string', null],
            'company.social.youtube' => ['YouTube URL', 'Public footer; blank keeps a placeholder link', 'string', null],
            'company.social.facebook' => ['Facebook URL', 'Public footer; blank keeps a placeholder link', 'string', null],
        ],
        'tracking' => [
            'tracker.interval_moving_sec' => ['Record every (moving)', 'While the phone is moving', 'int', 'sec'],
            'tracker.interval_still_sec' => ['Record every (still)', 'Standing still: fewer points, saves battery', 'int', 'sec'],
            'tracker.min_distance_m' => ['Minimum distance', 'Skip a point if it moved less than this', 'int', 'm'],
            'tracker.max_accuracy_m' => ['Drop points worse than', 'GPS accuracy filter', 'int', 'm'],
            'tracker.max_heartbeat_accuracy_m' => ['Still-point accuracy', 'Wi-Fi / cell fixes that keep the map alive', 'int', 'm'],
            'tracker.max_speed_kmh' => ['Drop jumps faster than', 'Filters GPS glitches', 'int', 'km/h'],
            'tracker.upload_every_min' => ['Send to server every', 'Phones queue points offline and send in batches', 'int', 'min'],
            'tracker.max_backlog_days' => ['Accept offline points up to', 'Raise to 30 for remote areas', 'int', 'days'],
            'tracker.stop_radius_m' => ['Stop radius', 'Within this distance = same stop', 'int', 'm'],
            'tracker.stop_min_minutes' => ['Stop counts after', 'Shorter halts are ignored', 'int', 'min'],
        ],
        'attendance' => [
            'attendance.office' => ['Office', '', 'office', null],
            'attendance.office_required' => ['Block check-in outside the radius', 'Off: check-in allowed anywhere, distance is shown', 'bool', null],
            'attendance.checkin_reminder_min' => ['"Not checked in" reminder', 'Minutes after duty start', 'int', 'min'],
            'attendance.break_reminder_min' => ['"Still on break?" reminder', 'Repeats every N minutes', 'int', 'min'],
            'attendance.late_grace_min' => ['Late after', 'Minutes after duty start (Daily page)', 'int', 'min'],
            'attendance.early_checkout_grace_min' => ['Early check-out after', 'Minutes before duty end', 'int', 'min'],
            'attendance.half_day_min' => ['Half day if worked less than', '240 min = 4 h', 'int', 'min'],
        ],
        'alerts' => [
            'alerts.offline_after_min' => ['Offline after', 'No data from the phone', 'int', 'min'],
            'alerts.no_location_after_min' => ['No location after', 'Phone online but no GPS points', 'int', 'min'],
            'alerts.long_stop_min' => ['Long stop', 'Same place during duty', 'int', 'min'],
            'alerts.long_break_min' => ['Long break', '', 'int', 'min'],
            'alerts.not_checked_in_after_min' => ['Not checked in after', 'Minutes after duty start', 'int', 'min'],
            'alerts.low_battery_pct' => ['Low battery below', '', 'int', '%'],
            'alerts.email_critical' => ['Email critical alerts', '', 'bool', null],
            'alerts.email_to' => ['Email critical alerts to', 'Empty = every staff member who can see Alerts. Critical = GPS off, fake GPS, location permission off, tracking stopped.', 'emails', null],
        ],
        'retention' => [
            'tracker.retention_days' => ['Raw GPS points', 'Map routes older than this are gone; daily km stays', 'int', 'days'],
            'alerts.retention_days' => ['Resolved alerts', '', 'int', 'days'],
            'tracker.purge_after_months' => ["Remove deactivated employees' personal data after", 'Name and phone are anonymised, totals stay', 'int', 'months'],
        ],
        'email' => [
            'mail.from.name' => ['From name', '', 'string', null],
            'mail.from.address' => ['From address', '', 'email', null],
        ],
        'security' => [
            'security.two_factor' => ['Two-step sign-in for all staff', 'Required by the plan (Step 7)', 'lock', null],
            'security.temp_pw' => ['Temporary passwords must be changed', 'At first sign-in, staff and employees', 'lock', null],
            'session.lifetime' => ['Sign out staff after inactivity', '', 'int', 'min'],
            'admin.login_limit' => ['Wrong passwords before a 1-minute wait', '', 'int', 'tries'],
        ],
    ];

    /** Lock rows that aren't config keys: always on. */
    private const LOCKED_ON = ['security.two_factor', 'security.temp_pw'];

    /** Numeric limits: key => [min, max]. */
    private const RANGES = [
        'tracker.interval_moving_sec' => [5, 300], 'tracker.interval_still_sec' => [10, 900],
        'tracker.min_distance_m' => [0, 500], 'tracker.max_accuracy_m' => [5, 500],
        'tracker.max_heartbeat_accuracy_m' => [10, 2000], 'tracker.max_speed_kmh' => [30, 400],
        'tracker.upload_every_min' => [1, 60], 'tracker.max_backlog_days' => [1, 30],
        'tracker.stop_radius_m' => [20, 500], 'tracker.stop_min_minutes' => [1, 120],
        'attendance.checkin_reminder_min' => [0, 240], 'attendance.break_reminder_min' => [5, 240],
        'attendance.late_grace_min' => [0, 240], 'attendance.early_checkout_grace_min' => [0, 240],
        'attendance.half_day_min' => [30, 720],
        'alerts.offline_after_min' => [5, 1440], 'alerts.no_location_after_min' => [5, 1440],
        'alerts.long_stop_min' => [10, 1440], 'alerts.long_break_min' => [10, 1440],
        'alerts.not_checked_in_after_min' => [5, 600], 'alerts.low_battery_pct' => [5, 50],
        'tracker.retention_days' => [30, 730],
        'alerts.retention_days' => [30, 1095], 'tracker.purge_after_months' => [1, 60],
        'session.lifetime' => [15, 1440], 'admin.login_limit' => [3, 20],
    ];

    /** Config values before overrides (= the Defaults button and "delete row" target). */
    private static array $defaults = [];

    /** Boot: put saved values into config(). Silent before migrations exist. */
    public static function apply(): void
    {
        self::$defaults = [];   // per app boot (tests boot many apps in one process)
        try {
            $overrides = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        } catch (Throwable) {
            return;
        }
        foreach ($overrides as $key => $value) {
            if (self::field($key) === null) {
                continue;   // a key removed from FIELDS: ignore the stale row
            }
            self::rememberDefault($key);
            config([$key => $value]);
        }
    }

    private static function rememberDefault(string $key): void
    {
        if (! array_key_exists($key, self::$defaults)) {
            self::$defaults[$key] = config($key);
        }
    }

    public static function field(string $key): ?array
    {
        foreach (self::FIELDS as $section => $fields) {
            if (isset($fields[$key])) {
                return $fields[$key] + [4 => $section];
            }
        }

        return null;
    }

    /** @return array<string, array> key => field, editable ones only */
    public static function editable(): array
    {
        return collect(self::FIELDS)->flatMap(fn ($f) => $f)->reject(fn ($f) => $f[2] === 'lock')->all();
    }

    public static function value(string $key): mixed
    {
        return in_array($key, self::LOCKED_ON, true) ? true : config($key);
    }

    public static function default(string $key): mixed
    {
        return array_key_exists($key, self::$defaults) ? self::$defaults[$key] : config($key);
    }

    public static function range(string $key): ?array
    {
        return self::RANGES[$key] ?? null;
    }

    public static function rules(): array
    {
        $rules = [];
        foreach (self::editable() as $key => [, , $type]) {
            $rules[$key] = match ($type) {
                'int' => ['required', 'integer', 'between:'.implode(',', self::RANGES[$key])],
                'bool' => ['required', 'boolean'],
                'string' => ['nullable', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:150'],
                'emails' => ['nullable', 'string', 'max:1000', function ($attr, $value, $fail) {
                    foreach (self::splitEmails($value) as $email) {
                        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $fail("“{$email}” is not an email address.");
                        }
                    }
                }],
                'office' => ['array'],
            };
            if ($type === 'office') {
                $rules[$key.'.lat'] = ['nullable', 'required_with:'.$key.'.lng', 'numeric', 'between:-90,90'];
                $rules[$key.'.lng'] = ['nullable', 'required_with:'.$key.'.lat', 'numeric', 'between:-180,180'];
                $rules[$key.'.radius_m'] = ['required', 'integer', 'between:50,1000'];
            }
        }

        return $rules;
    }

    /** Validated input (config-path keys) → saved overrides + history. Returns the keys that changed. */
    public static function save(array $input, ?User $by): array
    {
        $changed = [];
        DB::transaction(function () use ($input, $by, &$changed) {
            foreach (self::editable() as $key => [, , $type]) {
                if (! Arr::has($input, $key)) {
                    continue;
                }
                $new = self::cast($type, Arr::get($input, $key));
                $old = self::value($key);
                if ($new === $old) {
                    continue;
                }
                self::put($key, $new, $old, $by);
                $changed[] = $key;
            }
        });

        return $changed;
    }

    /** One key, already cast (privacy version bump). */
    public static function set(string $key, mixed $new, ?User $by): void
    {
        $old = self::value($key);
        if ($new !== $old) {
            self::put($key, $new, $old, $by);
        }
    }

    private static function put(string $key, mixed $new, mixed $old, ?User $by): void
    {
        self::rememberDefault($key);
        $new === self::$defaults[$key]
            ? Setting::whereKey($key)->delete()
            : Setting::updateOrCreate(['key' => $key], ['value' => $new]);
        SettingChange::create(['user_id' => $by?->id, 'key' => $key, 'old_value' => $old, 'new_value' => $new]);
        config([$key => $new]);
        Cache::forget(self::CACHE_KEY);
    }

    private static function cast(string $type, mixed $value): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => (bool) $value,
            'string' => filled($value) ? trim((string) $value) : null,
            'email' => trim((string) $value),
            'emails' => self::splitEmails($value),
            'office' => filled($value['lat'] ?? null) && filled($value['lng'] ?? null)
                ? ['lat' => (float) $value['lat'], 'lng' => (float) $value['lng'], 'radius_m' => (int) $value['radius_m']]
                : null,
        };
    }

    public static function splitEmails(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $value))));
    }

    /** "Alerts · Low battery below: 20 → 15 %" for the history drawer. */
    public static function describe(SettingChange $change): string
    {
        $field = self::field($change->key) ?? ['Privacy notice version', '', 'string', null, 'privacy'];
        [$label, , $type, $unit, $section] = $field;
        $fmt = function ($v) use ($type) {
            return match (true) {
                $v === null || $v === [] => '—',
                $type === 'bool' => $v ? 'On' : 'Off',
                $type === 'office' => is_array($v) ? "{$v['lat']}, {$v['lng']} · {$v['radius_m']} m" : '—',
                is_array($v) => implode(', ', $v),
                default => (string) $v,
            };
        };

        return ucfirst($section).' · '.$label.': '.$fmt($change->old_value).' → '.$fmt($change->new_value).($unit ? " {$unit}" : '');
    }
}
