<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brochure;
use App\Models\Product;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Resources › Brochures (18h §4). PDFs, several per scooter (spec sheet, catalogue…) or general (no product).
 * Published ones show on the scooter's website page (/brochures/{id} counts downloads); the app shares the
 * product's first published brochure. Create/edit happen in a drawer on the list page.
 */
class BrochureController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Brochure::class);

        $query = Brochure::query()->with('product:id,name,images');
        ListQuery::search($query, $request->query('q'), ['title']);
        $product = $request->query('product');
        $query->when($product === 'general', fn ($q) => $q->whereNull('product_id'))
            ->when(ctype_digit((string) $product), fn ($q) => $q->where('product_id', (int) $product))
            ->when(in_array($request->query('status'), ['published', 'hidden'], true),
                fn ($q) => $q->where('is_published', $request->query('status') === 'published'));
        ListQuery::sort($query, $request, [
            'title' => 'title', 'downloads' => 'downloads', 'order' => 'sort_order', 'date' => 'created_at',
        ], 'order');

        return view('admin.brochures.index', [
            'brochures' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'products' => Product::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'stats' => [
                'total' => Brochure::count(),
                'published' => Brochure::published()->count(),
                'downloads' => (int) Brochure::sum('downloads'),
                'products' => Brochure::whereNotNull('product_id')->distinct()->count('product_id'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Brochure::class);
        $brochure = new Brochure();
        $this->save($brochure, $request, fileRequired: true);

        return back()->with('toast', 'Brochure added.');
    }

    public function update(Request $request, Brochure $brochure): RedirectResponse
    {
        $this->authorize('update', $brochure);
        $this->save($brochure, $request, fileRequired: false);

        return back()->with('toast', 'Brochure saved.');
    }

    public function destroy(Brochure $brochure): RedirectResponse
    {
        $this->authorize('delete', $brochure);
        Storage::disk('public')->delete($brochure->path);
        $brochure->delete();

        return back()->with('toast', 'Brochure deleted.')->with('toast_icon', 'delete');
    }

    private function save(Brochure $brochure, Request $request, bool $fileRequired): void
    {
        $data = $request->validateWithBag('brochure', [
            'title' => ['required', 'string', 'max:160'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:20480'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $brochure->fill([
            'title' => $data['title'],
            'product_id' => $data['product_id'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        if ($request->hasFile('file')) {
            $old = $brochure->path;
            $brochure->path = $request->file('file')->store('brochures', 'public');
            $brochure->size = $request->file('file')->getSize();
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }
        $brochure->save();
    }
}
