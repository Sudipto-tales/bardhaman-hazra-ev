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

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
