<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class CustomerContact extends Model
{
    /** Contact change bumps the store's updated_at → offline sync picks it up. */
    protected $touches = ['customer'];

    protected function phone(): Attribute
    {
        return Attribute::set(fn ($v) => Employee::normalizePhone($v));
    }

    public function customer() { return $this->belongsTo(Customer::class); }
}
