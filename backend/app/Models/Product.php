<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        // slug from name when not given (unique: -2, -3 …)
        static::creating(function (Product $product) {
            if (blank($product->slug)) {
                $base = Str::slug($product->name) ?: 'product';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                    $slug = "$base-$i";
                }
                $product->slug = $slug;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'images' => 'array',
            'colors' => 'array',
            'is_active' => 'boolean',
            'price' => 'decimal:2',
            'show_price' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function enquiries() { return $this->hasMany(Enquiry::class); }

    public function category() { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }

    public function visitItems() { return $this->hasMany(VisitItem::class); }

    /** PDFs for this scooter (18h); the app shares the first published one. */
    public function brochures() { return $this->hasMany(Brochure::class)->orderBy('sort_order')->orderBy('id'); }
}
