<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected function casts(): array
    {
        return [
            'at' => 'datetime',
            'location_at' => 'datetime',
            'is_mock' => 'boolean',
            'clock_suspect' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /**
     * Newest first. Same-second ties (check-out during a break writes break_end + out together, or an
     * admin adds a record) follow AttendanceDay::ORDER, so out is always the last action, whatever the id.
     */
    public function scopeNewestFirst($query)
    {
        return $query->orderByDesc('at')
            ->orderByRaw("CASE type WHEN 'out' THEN 3 WHEN 'break_start' THEN 2 WHEN 'break_end' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('id');
    }

    /** Oldest first, same tie order (the last element is the current state). */
    public function scopeOldestFirst($query)
    {
        return $query->orderBy('at')
            ->orderByRaw("CASE type WHEN 'out' THEN 3 WHEN 'break_start' THEN 2 WHEN 'break_end' THEN 1 ELSE 0 END")
            ->orderBy('id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
