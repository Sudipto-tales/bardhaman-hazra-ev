<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens;

    protected $hidden = ['password', 'fcm_token'];

    /** Same as the DB default, so a freshly created model has it without refresh(). */
    protected $attributes = ['must_change_password' => false];

    /** Identity colours (design/02-foundations §4.2). */
    public const COLORS = ['#2563EB', '#DB2777', '#0E7490', '#4338CA', '#A21CAF', '#78350F'];

    protected static function booted(): void
    {
        static::saving(function (Employee $employee) {
            if ($employee->isDirty('is_active')) {
                $employee->deactivated_at = $employee->is_active ? null : now();
            }
        });

        // Password changed or account disabled by admin → phone is logged out on next request.
        static::updated(function (Employee $employee) {
            if ($employee->wasChanged('password')
                || ($employee->wasChanged('is_active') && ! $employee->is_active)) {
                $employee->tokens()->delete();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
            'consented_at' => 'datetime',
            'must_change_password' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    /** Admin avatar (same partial as staff): initials on the identity colour */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?';
    }

    public function avatarColor(): string
    {
        return $this->color ?: self::COLORS[0];
    }

    /** Next identity colour in turn (new employees without a chosen colour) */
    public static function nextColor(): string
    {
        return self::COLORS[self::count() % count(self::COLORS)];
    }

    /** Phone normalizer: digits only, last 10 ("+91 98300-12345" → "9830012345"). Same mutator on Customer and CustomerContact; login normalizes input with it too (Step 4). */
    public static function normalizePhone(?string $phone): ?string
    {
        return $phone === null ? null : substr(preg_replace('/\D/', '', $phone), -10);
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn ($v) => self::normalizePhone($v));
    }

    /** Once per type per hour of event time; with $key (e.g. "visit:123") once ever per key. Push to admin: Step 12. */
    public function raiseAlert(string $type, string $message, array $data = [], ?\DateTimeInterface $at = null, ?string $key = null): void
    {
        $at = Carbon::instance($at ?? now()); // event time (a backlog upload must not stamp "now")

        $recent = $this->alerts()
            ->where('type', $type)
            ->when($key,
                fn ($q) => $q->where('data->key', $key),
                fn ($q) => $q->whereBetween('occurred_at', [$at->copy()->subHour(), $at->copy()->addHour()]))
            ->exists();

        if (! $recent) {
            $this->alerts()->create([
                'type' => $type,
                'message' => $message,
                'data' => ($key ? ['key' => $key] : []) + $data ?: null,
                'occurred_at' => $at,
            ]);
        }
    }

    public function locations()
    {
        return $this->hasMany(Location::class);
    }

    public function stops()
    {
        return $this->hasMany(Stop::class);
    }

    public function dailySummaries()
    {
        return $this->hasMany(DailySummary::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function enquiries()
    {
        return $this->hasMany(Enquiry::class, 'assigned_employee_id');
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
