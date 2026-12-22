<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * products-import.html — bulk upload (Step 18d). Scope deviation (18d §18d.6): CSV only, no photos.zip,
 * run synchronously (demo shows .xlsx + zip + a background queue). Match on SKU.
 * Flow: form → preview (parse + classify, no writes) → commit (apply in a transaction).
 */
class ProductImportController extends Controller
{
    /** Fixed template columns; spec columns are any extra header beginning "spec:". */
    private const COLUMNS = ['sku', 'name', 'category', 'short_description', 'sort_order', 'show_in_app'];

    public function form(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.import', ['step' => 1]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('create', Product::class);
        $header = [...self::COLUMNS, 'spec:Performance: Top speed', 'spec:Battery: Voltage'];
        $sample = ['SC-X1', 'Volt X1', 'Scooters', 'High-speed electric scooter', '1', 'yes', '85 km/h', '60 V'];

        return response()->streamDownload(function () use ($header, $sample) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);
            fputcsv($out, $sample);
            fclose($out);
        }, 'products-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request): View
    {
        $this->authorize('create', Product::class);
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'mode' => ['required', Rule::in(['both', 'new', 'upd'])],
            'new_hidden' => ['nullable', 'boolean'],
        ]);

        // Keep the upload so commit re-reads it instead of trusting posted rows.
        $token = Str::uuid()->toString();
        $data['file']->storeAs('imports', "$token.csv", 'local');

        return view('admin.products.import', [
            'step' => 3,
            'token' => $token,
            'mode' => $data['mode'],
            'newHidden' => $request->boolean('new_hidden'),
            'rows' => $this->classify("imports/$token.csv", $data['mode']),
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'mode' => ['required', Rule::in(['both', 'new', 'upd'])],
            'new_hidden' => ['nullable', 'boolean'],
            'make_categories' => ['nullable', 'boolean'],
        ]);

        $path = 'imports/'.basename($data['token']).'.csv';
        abort_unless(Storage::disk('local')->exists($path), 404);

        $rows = $this->classify($path, $data['mode'], $request->boolean('make_categories'));
        $counts = ['new' => 0, 'upd' => 0, 'err' => 0];

        DB::transaction(function () use ($rows, $data, $request, &$counts) {
            foreach ($rows as $row) {
                if ($row['result'] === 'error' || $row['result'] === 'skip') {
                    $counts['err'] += $row['result'] === 'error' ? 1 : 0;

                    continue;
                }

                $category = ProductCategory::firstOrCreate(
                    ['slug' => Str::slug($row['category'])],
                    ['name' => $row['category']],
                );

                if ($row['result'] === 'new') {
                    Product::create([
                        'product_category_id' => $category->id,
                        'sku' => $row['sku'],
                        'name' => $row['name'],
                        'short_description' => $row['short_description'] ?: null,
                        'sort_order' => (int) $row['sort_order'],
                        'specs' => $row['specs'],
                        'is_active' => ! $request->boolean('new_hidden'),
                    ]);
                    $counts['new']++;
                } else { // update
                    $product = Product::where('sku', $row['sku'])->first();
                    $product->update([
                        'product_category_id' => $category->id,
                        'name' => $row['name'],
                        'short_description' => $row['short_description'] ?: $product->short_description,
                        'sort_order' => $row['sort_order'] !== '' ? (int) $row['sort_order'] : $product->sort_order,
                        'specs' => array_merge((array) $product->specs, $row['specs']),
                    ]);
                    $counts['upd']++;
                }
            }
        });

        Storage::disk('local')->delete($path);

        return redirect()->route('admin.products.index')->with('toast',
            __(':new added, :upd updated, :err skipped', $counts));
    }

    /**
     * Read the CSV and tag every row new / update / same / error / skip.
     * @return array<int, array<string, mixed>>
     */
    private function classify(string $path, string $mode, bool $makeCategories = false): array
    {
        $full = Storage::disk('local')->path($path);
        $handle = fopen($full, 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), (array) fgetcsv($handle) ?: []);
        $existingSku = Product::whereNotNull('sku')->pluck('sku')->map(fn ($s) => strtolower($s))->flip();
        $categories = ProductCategory::pluck('name')->map(fn ($n) => strtolower($n))->flip();

        $rows = [];
        $seen = [];
        $line = 1;

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue; // blank line
            }

            $values = [];
            $specs = [];
            foreach ($header as $i => $name) {
                $cell = trim((string) ($cells[$i] ?? ''));
                if (str_starts_with($name, 'spec:')) {
                    $label = trim(substr($name, 5));
                    if ($label !== '' && $cell !== '') {
                        $specs[Str::title($label)] = $cell;
                    }
                } else {
                    $values[$name] = $cell;
                }
            }

            $sku = $values['sku'] ?? '';
            $errors = [];
            if ($sku === '') {
                $errors[] = 'SKU is required';
            }
            if (($values['name'] ?? '') === '') {
                $errors[] = 'Name is required';
            }
            if (($values['category'] ?? '') === '') {
                $errors[] = 'Category is required';
            } elseif (! $categories->has(strtolower($values['category'])) && ! $makeCategories) {
                $errors[] = 'Unknown category "'.$values['category'].'"';
            }
            if ($sku !== '' && isset($seen[strtolower($sku)])) {
                $errors[] = 'SKU repeated in file';
            }
            $seen[strtolower($sku)] = true;

            $isExisting = $sku !== '' && $existingSku->has(strtolower($sku));
            $result = match (true) {
                (bool) $errors => 'error',
                $isExisting && $mode === 'new' => 'skip',
                ! $isExisting && $mode === 'upd' => 'skip',
                $isExisting => 'update',
                default => 'new',
            };

            $rows[] = [
                'line' => $line,
                'result' => $result,
                'errors' => $errors,
                'sku' => $sku,
                'name' => $values['name'] ?? '',
                'category' => $values['category'] ?? '',
                'short_description' => $values['short_description'] ?? '',
                'sort_order' => $values['sort_order'] ?? '',
                'specs' => $specs,
            ];
        }

        fclose($handle);

        return $rows;
    }
}
