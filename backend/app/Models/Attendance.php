<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected function casts(): array
    {
        return ['at' => 'datetime'];
    }

    public function employee() { return $this->belongsTo(Employee::class); }
}
