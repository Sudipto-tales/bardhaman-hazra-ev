<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use MassPrunable;

    /** raiseAlert(dedupeMinutes: Alert::PER_DAY) → at most once per calendar day in IST */
    public const PER_DAY = -1;

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'occurred_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function label(): string
    {
        return config("alerts.types.{$this->type}.0", $this->type);
    }

    public function isState(): bool
    {
        return (bool) config("alerts.types.{$this->type}.2", false);
    }

    public function prunable()
    {
        return static::where('occurred_at', '<', now()->subDays(config('alerts.retention_days')));
    }
}
