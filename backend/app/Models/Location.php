<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use MassPrunable;

    public $timestamps = false;
    protected $primaryKey = null;   // composite PK (employee_id, recorded_at): insert/query only, never ->save() a loaded row
    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'received_at' => 'datetime',
            'is_mock' => 'boolean',
        ];
    }

    public function prunable()
    {
        // received_at has its own index; recorded_at alone doesn't (PK starts with employee_id).
        // Close enough: uploads arrive within max_backlog_days of recording.
        return static::where('received_at', '<', now()->subDays(config('tracker.retention_days', 90))); // config/tracker.php arrives in Step 4
    }

    public function employee() { return $this->belongsTo(Employee::class); }
}
