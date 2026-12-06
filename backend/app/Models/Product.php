<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'images' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function category() { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }
}
