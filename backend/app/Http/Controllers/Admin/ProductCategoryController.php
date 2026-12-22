<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Categories tab of products.html. Modal form; no page of its own. */
class ProductCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ProductCategory::class);
        $category = new ProductCategory();
        $this->save($category, $request);

        return redirect()->route('admin.products.index', ['tab' => 'c'])->with('toast', __('Category created'));
    }

    public function update(Request $request, ProductCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $this->save($category, $request);

        return redirect()->route('admin.products.index', ['tab' => 'c'])->with('toast', __('Saved'));
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->products()->exists()) {
            return back()->with('toast', __('Move its products to another category first.'))->with('toast_icon', 'error');
        }

        $category->delete();

        return redirect()->route('admin.products.index', ['tab' => 'c'])->with('toast', __('Category deleted'));
    }

    private function save(ProductCategory $category, Request $request): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('product_categories', 'slug')->ignore($category)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->fill([
            'name' => $data['name'],
            'slug' => ($data['slug'] ?? null) ?: $this->uniqueSlug($data['name'], $category),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ])->save();
    }

    private function uniqueSlug(string $name, ProductCategory $category): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        for ($i = 2; ProductCategory::where('slug', $slug)->whereKeyNot($category->getKey())->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
