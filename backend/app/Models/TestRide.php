<?php

namespace App\Models;

use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;

/** Website test-ride booking (Step 16c). The showroom confirms it; status starts "requested". */
class TestRide extends Model
{
    use HasReference;

    protected function referencePrefix(): string
    {
        return 'TR';
    }

    protected function casts(): array
    {
        return [
            'ride_date' => 'date:Y-m-d',
        ];
    }

    public function showroom()
    {
        return $this->belongsTo(Showroom::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
