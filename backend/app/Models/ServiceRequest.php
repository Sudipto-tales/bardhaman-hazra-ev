<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Website service request or callback request (Step 16b). */
class ServiceRequest extends Model
{
    protected static function booted(): void
    {
        // reference shown to the customer: SR-261220-K7Q2 (service) / CB-… (callback)
        static::creating(function (ServiceRequest $request) {
            if (blank($request->reference)) {
                $prefix = ($request->type === 'callback' ? 'CB' : 'SR').'-'.now(config('app.display_timezone'))->format('ymd').'-';
                do {
                    $ref = $prefix.Str::upper(Str::random(4));
                } while (static::where('reference', $ref)->exists());
                $request->reference = $ref;
            }
        });
    }
}
