<?php

namespace App\Models;

use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;

/**
 * Paid extended-warranty request from the website (Step 16c-2). No payment gateway: staff verify the vehicle,
 * send a payment link by hand, then mark it active (admin: Step 18).
 */
class ExtendedWarranty extends Model
{
    use HasReference;

    protected function referencePrefix(): string
    {
        return 'EW';
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'paid_at' => 'datetime',
            'ends_on' => 'date',
        ];
    }

    public function registration()
    {
        return $this->belongsTo(WarrantyRegistration::class, 'warranty_registration_id');
    }
}
