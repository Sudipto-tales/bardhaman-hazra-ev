<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'follow_up_on' => 'date',
            'is_mock' => 'boolean',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function employee() { return $this->belongsTo(Employee::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function contact() { return $this->belongsTo(CustomerContact::class); }
    public function items() { return $this->hasMany(VisitItem::class); }
    public function photos() { return $this->hasMany(VisitPhoto::class); }
    public function review() { return $this->hasOne(StoreReview::class, 'review_token', 'review_token'); }
}
