<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn ($v) => Employee::normalizePhone($v));
    }

    public function contacts()
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function stops()
    {
        return $this->hasMany(Stop::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }
}
