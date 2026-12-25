<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Visit;
use App\Models\VisitItem;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Dynamo scooter catalogue seed: 17 models, Storm colour picker, truthful colours, Storm preserved. */
class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public'); // seeder copies real source images onto this fake disk
    }

    public function test_seeds_full_catalogue(): void
    {
        $this->seed(ProductSeeder::class);

        $this->assertSame(17, Product::count());
        $this->assertSame(13, ProductCategory::count());
        $this->assertDatabaseMissing('products', ['name' => 'Sample Product']);

        $this->assertEqualsCanonicalizing(
            ['Storm', 'Lima', 'Neon'],
            Product::where('is_featured', true)->pluck('name')->all(),
        );

        // No official prices, no SKUs (MD disclaimer).
        $this->assertSame(0, Product::whereNotNull('price')->count());
        $this->assertSame(0, Product::where('show_price', true)->count());
        $this->assertSame(0, Product::whereNotNull('sku')->count());
        $this->assertSame(17, Product::where('is_active', true)->count());
    }

    public function test_storm_has_colour_variants_with_images(): void
    {
        $this->seed(ProductSeeder::class);

        $storm = Product::where('slug', 'storm')->firstOrFail();
        $this->assertCount(5, $storm->colors);
        foreach ($storm->colors as $c) {
            $this->assertNotEmpty($c['name']);
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $c['hex']);
            $this->assertNotEmpty($c['image']);
            Storage::disk('public')->assertExists($c['image']);
        }
        $this->assertNotEmpty($storm->images);
    }

    public function test_other_models_have_no_picker_but_list_colours_as_text(): void
    {
        $this->seed(ProductSeeder::class);

        $thunder = Product::where('slug', 'thunder')->firstOrFail();
        $this->assertNull($thunder->colors);                                // no misleading swatches
        $this->assertSame('Grey, Sage Green, White Green, Beige, Silver', $thunder->specs['Available colours']);
        $this->assertNotEmpty($thunder->images);
    }

    public function test_preserves_an_existing_storm(): void
    {
        $cat = ProductCategory::create(['name' => 'Old Cat', 'slug' => 'old-cat']);
        $existing = Product::create([
            'slug' => 'storm', 'product_category_id' => $cat->id, 'name' => 'My Custom Storm',
            'specs' => ['Note' => 'hand edited'], 'images' => ['products/storm/mine.webp'],
        ]);

        $this->seed(ProductSeeder::class);

        $storm = Product::where('slug', 'storm')->firstOrFail();
        $this->assertSame($existing->id, $storm->id);
        $this->assertSame('My Custom Storm', $storm->name);
        $this->assertSame(['products/storm/mine.webp'], $storm->images);
        $this->assertSame(17, Product::count());
    }

    public function test_is_idempotent(): void
    {
        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->assertSame(17, Product::count());
        $this->assertSame(13, ProductCategory::count());
    }

    public function test_deactivates_leftover_product_used_in_a_visit(): void
    {
        $cat = ProductCategory::create(['name' => 'Legacy', 'slug' => 'legacy']);
        $old = Product::create(['slug' => 'legacy-widget', 'product_category_id' => $cat->id, 'name' => 'Legacy Widget']);

        $employee = Employee::create(['name' => 'Ravi', 'phone' => '9000011111', 'password' => 'x']);
        $store = Customer::create(['name' => 'Sharma Traders', 'phone' => '9811111111']);
        $visit = Visit::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(), 'employee_id' => $employee->id, 'customer_id' => $store->id,
            'outcome' => 'order', 'started_at' => now(), 'submitted_at' => now(), 'lat' => 22.5, 'lng' => 88.3,
        ]);
        VisitItem::create([
            'visit_id' => $visit->id, 'product_id' => $old->id,
            'product_name' => 'Legacy Widget', 'quantity' => 1,
        ]);

        $this->seed(ProductSeeder::class);

        $old->refresh();
        $this->assertFalse($old->is_active);             // kept (FK) but hidden
        $this->assertDatabaseHas('products', ['id' => $old->id]);
    }
}
