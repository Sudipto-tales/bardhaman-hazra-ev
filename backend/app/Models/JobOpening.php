<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JobOpening extends Model
{
    /** Departments, in display order — the keys of career.js's DC colour map. */
    public const DEPARTMENTS = ['Sales', 'Service', 'Engineering', 'Manufacturing', 'Marketing', 'Support'];

    protected $fillable = [
        'slug', 'title', 'department', 'location', 'type', 'experience',
        'summary', 'body', 'responsibilities', 'requirements', 'is_open', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'responsibilities' => 'array',
            'requirements' => 'array',
            'is_open' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Live on the public career page. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('is_open', true);
    }
}
