<?php

namespace App\Models;

use App\Models\Concerns\HasReference;
use Illuminate\Database\Eloquent\Model;

/** Website service request or callback request (Step 16b). */
class ServiceRequest extends Model
{
    use HasReference;

    protected function referencePrefix(): string
    {
        return $this->type === 'callback' ? 'CB' : 'SR';
    }
}
