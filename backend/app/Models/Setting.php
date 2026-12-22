<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Step 18e: one admin override of a config value. Read/write through App\Support\Settings, not directly. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
