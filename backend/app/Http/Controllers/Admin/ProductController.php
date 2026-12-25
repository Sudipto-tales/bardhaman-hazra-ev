<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\DisplayTime;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * products.html / product-view.html / product-form.html (Step 18d — plan gap).
 * The product list the app uses in visit reports. Website fields (price, SEO, …) live under the form's
 * "Website" block (Step 16 owns the site). Categories share this page via the demo tabs.
 */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->with('category:id,name')->withCount('visitItems');
        ListQuery::search($query, $request->query('q'), ['name', 'sku']);
        $query->when($request->query('category'), fn ($q, $id) => $q->where('product_category_id', $id))
            ->when($request->query('status') !== null && $request->query('status') !== '', function ($q) use ($request) {
                $q->where('is_active', $request->query('status') === 'shown');
            });
        ListQuery::sort($query, $request, [
            'name' => 'name', 'sku' => 'sku', 'category' => 'product_category_id',
            'order' => 'sort_order', 'used' => 'visit_items_count',
        ], 'order');

        [$from, $to] = [DisplayTime::now()->startOfMonth()->utc(), DisplayTime::now()->endOfMonth()->utc()];
        $dealLines = DB::table('visit_items')
            ->join('visits', 'visits.id', '=', 'visit_items.visit_id')
            ->whereBetween('visits.submitted_at', [$from, $to])->count();

        return view('admin.products.index', [
            'products' => $query->paginate(ListQuery::perPage())->withQueryString(),
            'categories' => ProductCategory::withCount('products')->orderBy('sort_order')->orderBy('name')->get(),
            'stats' => [
                'total' => Product::count(),
                'categories' => ProductCategory::count(),
                'shown' => Product::where('is_active', true)->count(),
                'hidden' => Product::where('is_active', false)->count(),
                'incomplete' => Product::where(fn ($q) => $q->whereNull('images')->orWhere('images', '[]')
                    ->orWhereNull('specs')->orWhere('specs', '[]'))->count(),
                'deal_lines' => $dealLines,
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'sort_order' => 0]),
            'categories' => ProductCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);
        $product = new Product();
        $this->save($product, $request);

        return redirect()->route('admin.products.show', $product)->with('toast', __('Product created'));
    }

    public function show(Product $product): View
    {
        $this->authorize('view', $product);
        $product->load('category')->loadCount('visitItems');

        [$from, $to] = [DisplayTime::now()->startOfMonth()->utc(), DisplayTime::now()->endOfMonth()->utc()];

        return view('admin.products.show', [
            'product' => $product,
            'lines' => $product->visitItems()->with(['visit.employee', 'visit.customer'])
                ->join('visits', 'visits.id', '=', 'visit_items.visit_id')
                ->whereBetween('visits.submitted_at', [$from, $to])
                ->orderByDesc('visits.submitted_at')->select('visit_items.*')
                ->paginate(ListQuery::perPage())->withQueryString(),
            'month' => [
                'qty' => (float) $product->visitItems()->join('visits', 'visits.id', '=', 'visit_items.visit_id')
                    ->whereBetween('visits.submitted_at', [$from, $to])->sum('quantity'),
                'value' => (float) $product->visitItems()->join('visits', 'visits.id', '=', 'visit_items.visit_id')
                    ->whereBetween('visits.submitted_at', [$from, $to])->sum('deal_amount'),
            ],
        ]);
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => ProductCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);
        $this->save($product, $request);

        return redirect()->route('admin.products.show', $product)->with('toast', __('Saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        if ($product->visitItems()->exists()) {
            return back()->with('toast', __('Used in visit reports — hide it instead of deleting.'))->with('toast_icon', 'error');
        }

        foreach ((array) $product->images as $path) {
            Storage::disk('public')->delete($path);
        }
        if ($product->brochure_path) {
            Storage::disk('public')->delete($product->brochure_path);
        }
        $product->delete();

        return redirect()->route('admin.products.index')->with('toast', __('Product deleted'));
    }

    public function duplicate(Product $product): RedirectResponse
    {
        $this->authorize('create', Product::class);
        $copy = $product->replicate(['slug', 'sku']);
        $copy->name = $product->name.' (copy)';
        $copy->is_active = false;
        $copy->slug = null;
        $copy->sku = null;
        $copy->save();

        return redirect()->route('admin.products.edit', $copy)->with('toast', __('Duplicated — review and save'));
    }

    /** Bulk bar: show / hide / category / delete on selected ids. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['show', 'hide', 'category', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'category_id' => ['required_if:action,category', 'nullable', 'exists:product_categories,id'],
        ]);

        $this->authorize($data['action'] === 'delete' ? 'delete' : 'update', Product::class);
        $products = Product::whereIn('id', $data['ids']);

        $message = match ($data['action']) {
            'show' => tap(__('Shown in the app'), fn () => $products->update(['is_active' => true])),
            'hide' => tap(__('Hidden from the app'), fn () => $products->update(['is_active' => false])),
            'category' => tap(__('Category updated'), fn () => $products->update(['product_category_id' => $data['category_id']])),
            'delete' => $this->bulkDelete($products),
        };

        return back()->with('toast', $message);
    }

    private function bulkDelete($products): string
    {
        $all = $products->withCount('visitItems')->get();
        $deletable = $all->where('visit_items_count', 0);

        foreach ($deletable as $product) {
            foreach ((array) $product->images as $path) {
                Storage::disk('public')->delete($path);
            }
            if ($product->brochure_path) {
                Storage::disk('public')->delete($product->brochure_path);
            }
            $product->delete();
        }

        $kept = $all->count() - $deletable->count();

        return $kept
            ? __(':n deleted, :k kept (used in reports)', ['n' => $deletable->count(), 'k' => $kept])
            : __(':n deleted', ['n' => $deletable->count()]);
    }

    /** Validate + persist a product, including image/brochure uploads and the specs repeater. */
    private function save(Product $product, Request $request): void
    {
        $data = $request->validate([
            'product_category_id' => ['required', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($product)],
            'short_description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'specs' => ['nullable', 'array'],
            'specs.label' => ['nullable', 'array'],
            'specs.value' => ['nullable', 'array'],
            'images.*' => ['image', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string'],
            'brochure' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_brochure' => ['nullable', 'boolean'],
            'colors' => ['nullable', 'array'],
            'colors.*.name' => ['nullable', 'string', 'max:60'],
            'colors.*.hex' => ['nullable', 'string', 'max:7'],
            'colors.*.existing_image' => ['nullable', 'string'],
            'colors.*.photo' => ['nullable', 'image', 'max:5120'],
            // website block (Step 16)
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'show_price' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ]);

        $product->fill([
            'product_category_id' => $data['product_category_id'],
            'name' => $data['name'],
            'sku' => $data['sku'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            'specs' => $this->specsFromRequest($data['specs'] ?? []),
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? null,
            'show_price' => $request->boolean('show_price'),
            'is_featured' => $request->boolean('is_featured'),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        $images = (array) $product->images;
        foreach ($data['remove_images'] ?? [] as $path) {
            if (($i = array_search($path, $images, true)) !== false) {
                Storage::disk('public')->delete($path);
                unset($images[$i]);
            }
        }
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $images[] = $image->store('products', 'public');
            }
        }
        $product->images = array_values($images);

        $product->colors = $this->rebuildColors($product, $request) ?: null;

        if ($request->boolean('remove_brochure') && $product->brochure_path) {
            Storage::disk('public')->delete($product->brochure_path);
            $product->brochure_path = null;
        }
        if ($request->hasFile('brochure')) {
            $old = $product->brochure_path;
            $product->brochure_path = $request->file('brochure')->store('products/brochures', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $product->save();
    }

    /** specs[label][] + specs[value][] → ["Weight" => "2 kg", …], empty rows dropped. */
    private function specsFromRequest(array $specs): array
    {
        $labels = $specs['label'] ?? [];
        $values = $specs['value'] ?? [];
        $out = [];

        foreach ($labels as $i => $label) {
            $label = trim((string) $label);
            $value = trim((string) ($values[$i] ?? ''));
            if ($label !== '' && $value !== '') {
                $out[$label] = $value;
            }
        }

        return $out;
    }

    /**
     * Rebuild the per-colour variants from the indexed `colors[i][name|hex|existing_image|photo]` rows.
     * Stores new photos, preserves kept ones, and deletes colour photos no longer referenced.
     * Rows with a blank name are dropped. Returns [] when there are no colours.
     */
    private function rebuildColors(Product $product, Request $request): array
    {
        $rows = $request->input('colors', []);          // text fields, keyed by row index
        $files = $request->file('colors', []);          // photo files, same keys
        $oldPaths = collect($product->colors ?? [])->pluck('image')->filter()->all();

        $out = [];
        $kept = [];
        foreach ($rows as $i => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $image = ($row['existing_image'] ?? null) ?: null;
            $photo = $files[$i]['photo'] ?? null;
            if ($photo) {
                if ($image) {
                    Storage::disk('public')->delete($image);
                }
                $image = $photo->store('products/colors', 'public');
            }
            if ($image) {
                $kept[] = $image;
            }
            $out[] = ['name' => $name, 'hex' => $this->normalizeHex($row['hex'] ?? null), 'image' => $image];
        }

        foreach (array_diff($oldPaths, $kept) as $orphan) {
            Storage::disk('public')->delete($orphan);   // colour removed → drop its photo
        }

        return $out;
    }

    /** "#rrggbb" / "rrggbb" → "#RRGGBB"; anything else → null. */
    private function normalizeHex(?string $hex): ?string
    {
        $hex = ltrim(trim((string) $hex), '#');

        return preg_match('/^[0-9A-Fa-f]{6}$/', $hex) ? '#'.strtoupper($hex) : null;
    }
}
