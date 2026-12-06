<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens;

    protected $hidden = ['password', 'fcm_token'];

    protected static function booted(): void
    {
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
        ];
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

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
