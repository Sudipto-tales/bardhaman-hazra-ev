<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreReview extends Model
{
    public function visit() { return $this->belongsTo(Visit::class, 'review_token', 'review_token'); }
}
