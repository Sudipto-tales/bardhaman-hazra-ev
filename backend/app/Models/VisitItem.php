<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'deal_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function visit() { return $this->belongsTo(Visit::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
