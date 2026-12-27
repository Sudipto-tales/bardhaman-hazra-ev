<?php

namespace App\Models;

use App\Support\DisplayTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** "Check in again" after a check-out: approved/rejected by an admin, for that local day only. */
class CheckinRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'decided_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }

    /** Waiting for an admin, today (yesterday's pending ones have expired). */
    public function scopePendingToday(Builder $q): Builder
    {
        return $q->where('status', 'pending')->whereDate('date', DisplayTime::now()->toDateString());
    }

    /** pending / approved / rejected / used / expired, as the phone and the admin see it now. */
    public function state(): string
    {
        return match (true) {
            $this->status === 'rejected' => 'rejected',
            $this->used_by_attendance_id !== null => 'used',
            $this->date->toDateString() < DisplayTime::now()->toDateString() => 'expired',
            default => $this->status,
        };
    }
}
