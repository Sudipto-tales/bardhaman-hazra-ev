<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
            'clock_suspect' => 'boolean',
            'start_location_at' => 'datetime',
            'location_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /** Labels shown on the admin Visits page (8.7). Keep in sync with scopeFlagged(). */
    public const FLAGS = [
        'mock' => 'Fake GPS',
        'far' => 'Far from store',
        'old_fix' => 'GPS fix > 10 min old',
        'clock' => 'Clock changed',
        'late' => 'Uploaded late',
    ];

    /** @return list<string> keys of FLAGS that apply */
    public function flags(): array
    {
        $farLimit = max($this->customer?->radius_m ?? 0, config('visits.far_from_store_m'));

        return array_keys(array_filter([
            'mock' => $this->is_mock,
            'far' => $this->distance_from_store_m !== null && $this->distance_from_store_m > $farLimit,
            'old_fix' => $this->location_at && $this->location_at->lt($this->submitted_at->copy()->subMinutes(10)),
            'clock' => $this->clock_suspect,
            'late' => $this->created_at && $this->created_at->gt($this->submitted_at->copy()->addHour()),
        ]));
    }

    /** Same rules as flags(), in SQL (MariaDB/MySQL). */
    public function scopeFlagged(Builder $query): void
    {
        $far = (int) config('visits.far_from_store_m');

        $query->where(fn (Builder $q) => $q
            ->where('is_mock', true)
            ->orWhere('clock_suspect', true)
            ->orWhereRaw("distance_from_store_m > GREATEST($far, (SELECT radius_m FROM customers WHERE customers.id = visits.customer_id))")
            ->orWhereRaw('location_at < submitted_at - INTERVAL 10 MINUTE')
            ->orWhereRaw('created_at > submitted_at + INTERVAL 1 HOUR'));
    }

    public function pendingAmount(): float
    {
        return (float) $this->total_amount - (float) $this->paid_amount;
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function contact()
    {
        return $this->belongsTo(CustomerContact::class);
    }

    public function enquiry()
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function items()
    {
        return $this->hasMany(VisitItem::class);
    }

    public function photos()
    {
        return $this->hasMany(VisitPhoto::class);
    }

    public function review()
    {
        return $this->hasOne(StoreReview::class, 'review_token', 'review_token');
    }
}
