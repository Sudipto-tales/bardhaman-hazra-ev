<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens;

    protected $hidden = ['password', 'fcm_token'];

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

    protected function phone(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::set(fn ($v) => self::normalizePhone($v));
    }

    public function locations() { return $this->hasMany(Location::class); }
    public function stops() { return $this->hasMany(Stop::class); }
    public function dailySummaries() { return $this->hasMany(DailySummary::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }
    public function visits() { return $this->hasMany(Visit::class); }
    public function alerts() { return $this->hasMany(Alert::class); }
}
