<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitPhoto extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['taken_at' => 'datetime'];
    }

    public function visit() { return $this->belongsTo(Visit::class); }
}
