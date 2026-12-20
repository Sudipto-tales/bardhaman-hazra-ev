<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Customer-facing reference made on create: "<prefix>-YYMMDD-XXXX" (IST date), e.g. TR-261220-K7Q2.
 * The model defines referencePrefix().
 */
trait HasReference
{
    abstract protected function referencePrefix(): string;

    protected static function bootHasReference(): void
    {
        static::creating(function (self $model) {
            if (blank($model->reference)) {
                $prefix = $model->referencePrefix().'-'.now(config('app.display_timezone'))->format('ymd').'-';
                do {
                    $ref = $prefix.Str::upper(Str::random(4));
                } while (static::where('reference', $ref)->exists());
                $model->reference = $ref;
            }
        });
    }
}
