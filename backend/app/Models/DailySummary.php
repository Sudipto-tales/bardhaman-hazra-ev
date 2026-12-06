<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailySummary extends Model
{
    /** `date` stays uncast (plain Y-m-d string) so updateOrCreate matches. */
    protected function casts(): array
    {
        return [
            'first_at' => 'datetime',
            'last_at' => 'datetime',
        ];
    }

    public function employee() { return $this->belongsTo(Employee::class); }
}
