<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $url = fn (?string $path) => $path ? Storage::disk('public')->url($path) : null;

        return ['products' => Product::where('is_active', true)
            ->with(['category:id,name', 'brochures' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [   // price intentionally NOT included
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'category' => $p->category?->name,
                'short_description' => $p->short_description,
                'specs' => $p->specs,
                'images' => collect($p->images)->map($url)->values(),
                'colors' => collect($p->colors)->map(fn (array $c) => [
                    'name' => $c['name'] ?? null,
                    'hex' => $c['hex'] ?? null,
                    'image' => $url($c['image'] ?? null),
                ])->values(),
                'brochure_url' => $p->brochures->first()?->fileUrl(),      // first published brochure (18h)
            ])];
    }
}
