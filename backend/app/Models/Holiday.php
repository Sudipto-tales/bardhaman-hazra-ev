<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public const TYPES = ['weekly' => 'Weekly off', 'annual' => 'Every year', 'once' => 'One time'];

    protected function casts(): array
    {
        return ['date' => 'date', 'valid_from' => 'date', 'weeks' => 'array', 'day_of_week' => 'integer', 'employee_id' => 'integer'];
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /** A weekly rule already in force: changing it would rewrite past attendance. */
    public function isLocked(): bool
    {
        return $this->type === 'weekly' && $this->valid_from->lte(now(config('app.display_timezone'))->startOfDay());
    }

    /** "Every Sunday" · "2nd, 4th Saturday" · "26 Jan, every year" · "8 Nov 2026" */
    public function describe(): string
    {
        return match ($this->type) {
            'weekly' => $this->weeks
                ? collect($this->weeks)->sort()->map(fn ($n) => [1 => '1st', '2nd', '3rd', '4th', '5th'][$n])->join(', ')
                    .' '.self::DAYS[$this->day_of_week]
                : 'Every '.self::DAYS[$this->day_of_week],
            'annual' => $this->date->format('j M').', every year',
            default => $this->date->format('j M Y').($this->employee_id ? ' · leave' : ''),
        }.($this->type === 'weekly' ? ' · from '.$this->valid_from->format('j M Y') : '');
    }
}
