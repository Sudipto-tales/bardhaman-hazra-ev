<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VisitItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'deal_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Step 15.8: one row per product name (the snapshot on each deal line, so renamed / deleted products still
     * report under the name they were sold as): visits, quantity, deal, paid. Filters go on `visits.*` columns.
     */
    public static function productSales(): Builder
    {
        return static::query()
            ->join('visits', 'visits.id', '=', 'visit_items.visit_id')
            ->leftJoin('products', 'products.id', '=', 'visit_items.product_id')
            ->leftJoin('product_categories', 'product_categories.id', '=', 'products.product_category_id')
            ->selectRaw('MIN(visit_items.id) AS id, visit_items.product_name, MAX(products.sku) AS sku, MAX(product_categories.name) AS category,
                COUNT(DISTINCT visit_items.visit_id) AS visit_count, COALESCE(SUM(visit_items.quantity), 0) AS qty,
                COALESCE(SUM(visit_items.deal_amount), 0) AS deal, COALESCE(SUM(visit_items.paid_amount), 0) AS paid')
            ->groupBy('visit_items.product_name');
    }
}
