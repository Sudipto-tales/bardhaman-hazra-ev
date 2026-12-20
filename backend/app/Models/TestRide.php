<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Website test-ride booking (Step 16c). The showroom confirms it; status starts "requested". */
class TestRide extends Model
{
    protected static function booted(): void
    {
        // reference shown to the customer: TR-261220-K7Q2
        static::creating(function (TestRide $ride) {
            if (blank($ride->reference)) {
                $prefix = 'TR-'.now(config('app.display_timezone'))->format('ymd').'-';
                do {
                    $ref = $prefix.Str::upper(Str::random(4));
                } while (static::where('reference', $ref)->exists());
                $ride->reference = $ref;
            }
        });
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
