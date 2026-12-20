<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sales enquiry: website model page, lead popup (later also WhatsApp / phone / manual). Step 16. */
class Enquiry extends Model
{
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }
}
