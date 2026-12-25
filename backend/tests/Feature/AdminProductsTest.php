<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Visit;
use App\Models\VisitItem;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStaff;
use Tests\TestCase;

/** Step 18d: Products, categories, bulk actions, CSV import (Blade). */
class AdminProductsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /** A visit_item linking the product, so "used in reports" / deal-line stats have data. */
    private function usedInVisit(Product $product, float $deal = 1000): VisitItem
    {
        $employee = Employee::create(['name' => 'Ravi', 'phone' => '90000'.random_int(10000, 99999), 'password' => 'x']);
        $store = Customer::create(['name' => 'Sharma Traders', 'phone' => '98'.random_int(100000000, 999999999)]);
        $visit = Visit::create([
            'uuid' => (string) Str::uuid(), 'employee_id' => $employee->id, 'customer_id' => $store->id,
            'outcome' => 'order', 'total_amount' => $deal, 'paid_amount' => 0,
            'started_at' => now(), 'submitted_at' => now(), 'lat' => 22.5, 'lng' => 88.3,
        ]);

        return VisitItem::create([
            'visit_id' => $visit->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => 1, 'deal_amount' => $deal, 'paid_amount' => 0,
        ]);
    }

    // ---------- List ----------

    public function test_list_search_and_filter_for_a_permitted_role(): void
    {
        $cat = ProductCategory::factory()->create(['name' => 'Scooters']);
        Product::factory()->create(['name' => 'Volt X1', 'sku' => 'SC-X1', 'product_category_id' => $cat->id]);
        Product::factory()->create(['name' => 'Bolt Pro', 'sku' => 'SC-BP', 'is_active' => false]);

        $this->actingAs($this->staff('website_editor'));

        $this->get($this->adminUrl('products'))->assertOk()->assertSee('Volt X1')->assertSee('Bolt Pro');
        $this->get($this->adminUrl('products?q=volt'))->assertSee('Volt X1')->assertDontSee('Bolt Pro');
        $this->get($this->adminUrl('products?q=SC-BP'))->assertSee('Bolt Pro')->assertDontSee('Volt X1');
        $this->get($this->adminUrl("products?category={$cat->id}"))->assertSee('Volt X1')->assertDontSee('Bolt Pro');
        $this->get($this->adminUrl('products?status=hidden'))->assertSee('Bolt Pro')->assertDontSee('Volt X1');
    }

    public function test_sales_coordinator_sees_products_read_only(): void
    {
        Product::factory()->create(['name' => 'Volt X1']);
        $this->actingAs($this->staff('sales_coordinator'));

        $this->get($this->adminUrl('products'))->assertOk()->assertSee('Volt X1')->assertDontSee('New product');
        $this->get($this->adminUrl('products/create'))->assertForbidden();
    }

    public function test_role_without_product_permission_is_forbidden(): void
    {
        $this->actingAs($this->staff('hr'));
        $this->get($this->adminUrl('products'))->assertForbidden();
    }

    public function test_products_page_uses_published_admin_assets(): void
    {
        $this->assertFileExists(public_path('admin-assets/admin.css'));
        $this->assertFileExists(public_path('admin-assets/admin.js'));
    }

    // ---------- Create / update ----------

    public function test_create_validates_then_saves_with_slug_and_specs(): void
    {
        $cat = ProductCategory::factory()->create();
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('products'), ['name' => '', 'product_category_id' => 999])
            ->assertSessionHasErrors(['name', 'product_category_id']);

        $this->post($this->adminUrl('products'), [
            'name' => 'Volt X1', 'sku' => 'SC-X1', 'product_category_id' => $cat->id,
            'short_description' => 'Fast scooter', 'sort_order' => 3, 'is_active' => '1',
            'specs' => ['label' => ['Voltage', ''], 'value' => ['60 V', '']],
        ])->assertRedirect();

        $product = Product::where('sku', 'SC-X1')->sole();
        $this->assertSame('volt-x1', $product->slug);
        $this->assertSame(['Voltage' => '60 V'], $product->specs);
        $this->assertTrue($product->is_active);
    }

    public function test_form_pages_render_with_the_colour_editor(): void
    {
        $product = Product::factory()->create(['colors' => [['name' => 'Orange', 'hex' => '#F97316', 'image' => 'products/colors/o.webp']]]);
        $this->actingAs($this->staff('website_editor'));

        $this->get($this->adminUrl('products/create'))->assertOk()->assertSee('Colours');
        $this->get($this->adminUrl("products/{$product->id}/edit"))->assertOk()->assertSee('Orange');
    }

    public function test_create_saves_colours_with_photos_and_drops_blank_rows(): void
    {
        Storage::fake('public');
        $cat = ProductCategory::factory()->create();
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('products'), [
            'name' => 'Storm', 'product_category_id' => $cat->id, 'is_active' => '1',
            'colors' => [
                '0' => ['name' => 'Orange', 'hex' => '#f97316', 'photo' => UploadedFile::fake()->image('orange.jpg')],
                '1' => ['name' => '', 'hex' => '#000000'], // blank name → dropped
            ],
        ])->assertRedirect();

        $product = Product::where('name', 'Storm')->sole();
        $this->assertCount(1, $product->colors);
        $this->assertSame('Orange', $product->colors[0]['name']);
        $this->assertSame('#F97316', $product->colors[0]['hex']);   // normalised
        Storage::disk('public')->assertExists($product->colors[0]['image']);
    }

    public function test_update_keeps_existing_colour_photo_and_deletes_a_removed_one(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/colors/keep.webp', 'a');
        Storage::disk('public')->put('products/colors/gone.webp', 'b');

        $product = Product::factory()->create(['colors' => [
            ['name' => 'Orange', 'hex' => '#F97316', 'image' => 'products/colors/keep.webp'],
            ['name' => 'Blue', 'hex' => '#2563EB', 'image' => 'products/colors/gone.webp'],
        ]]);
        $this->actingAs($this->staff('website_editor'));

        // Repost only the Orange row (keeping its existing photo); Blue is omitted → removed.
        $this->put($this->adminUrl("products/{$product->id}"), [
            'name' => $product->name, 'product_category_id' => $product->product_category_id, 'is_active' => '1',
            'colors' => ['0' => ['name' => 'Orange', 'hex' => '#F97316', 'existing_image' => 'products/colors/keep.webp']],
        ])->assertRedirect();

        $product->refresh();
        $this->assertCount(1, $product->colors);
        $this->assertSame('products/colors/keep.webp', $product->colors[0]['image']);
        Storage::disk('public')->assertExists('products/colors/keep.webp');
        Storage::disk('public')->assertMissing('products/colors/gone.webp'); // orphan cleaned up
    }

    public function test_cutouts_upload_replace_and_remove_without_touching_originals(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/lima/main.jpg', 'a');
        $product = Product::factory()->create([
            'images' => ['products/lima/main.jpg'],
            'colors' => [['name' => 'Cream', 'hex' => '#DDC7AE', 'image' => 'products/lima/main.jpg']],
        ]);
        $this->actingAs($this->staff('website_editor'));
        $url = $this->adminUrl("products/{$product->id}");
        $base = ['name' => $product->name, 'product_category_id' => $product->product_category_id, 'is_active' => '1'];

        // upload a product cut-out + a colour cut-out
        $this->put($url, $base + [
            'cutout' => UploadedFile::fake()->image('cut.png'),
            'colors' => ['0' => ['name' => 'Cream', 'hex' => '#DDC7AE', 'existing_image' => 'products/lima/main.jpg',
                'cut_photo' => UploadedFile::fake()->image('cream-cut.png')]],
        ])->assertRedirect();
        $product->refresh();
        Storage::disk('public')->assertExists($product->cutout);
        $cut = $product->colors[0]['cut'];
        Storage::disk('public')->assertExists($cut);
        $this->assertSame(['products/lima/main.jpg'], $product->images);          // originals untouched

        // remove both cut-outs; replacing the colour photo must not delete the shared gallery photo
        $this->put($url, $base + [
            'remove_cutout' => '1',
            'colors' => ['0' => ['name' => 'Cream', 'hex' => '#DDC7AE', 'existing_image' => 'products/lima/main.jpg',
                'existing_cut' => $cut, 'remove_cut' => '1', 'photo' => UploadedFile::fake()->image('cream.jpg')]],
        ])->assertRedirect();
        $product->refresh();
        $this->assertNull($product->cutout);
        $this->assertArrayNotHasKey('cut', $product->colors[0]);
        Storage::disk('public')->assertMissing($cut);
        Storage::disk('public')->assertExists('products/lima/main.jpg');            // still the cover
        $this->assertNotSame('products/lima/main.jpg', $product->colors[0]['image']);
    }

    public function test_clearing_all_colours_sets_null(): void
    {
        $product = Product::factory()->create(['colors' => [['name' => 'Orange', 'hex' => '#F97316', 'image' => null]]]);
        $this->actingAs($this->staff('website_editor'));

        $this->put($this->adminUrl("products/{$product->id}"), [
            'name' => $product->name, 'product_category_id' => $product->product_category_id, 'is_active' => '1',
        ])->assertRedirect();

        $this->assertNull($product->refresh()->colors);
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        $cat = ProductCategory::factory()->create();
        Product::factory()->create(['sku' => 'SC-X1']);
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('products'), ['name' => 'Dup', 'sku' => 'SC-X1', 'product_category_id' => $cat->id])
            ->assertSessionHasErrors('sku');
    }

    public function test_update_changes_fields(): void
    {
        $product = Product::factory()->create(['name' => 'Old', 'sort_order' => 1]);
        $this->actingAs($this->staff('website_editor'));

        $this->put($this->adminUrl("products/{$product->id}"), [
            'name' => 'New name', 'product_category_id' => $product->product_category_id, 'sort_order' => 5, 'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'New name', 'sort_order' => 5]);
    }

    // ---------- Delete ----------

    public function test_delete_is_blocked_when_used_in_a_report(): void
    {
        $product = Product::factory()->create();
        $this->usedInVisit($product);
        $this->actingAs($this->staff('website_editor'));

        $this->delete($this->adminUrl("products/{$product->id}"))->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_delete_removes_an_unused_product(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->staff('website_editor'));

        $this->delete($this->adminUrl("products/{$product->id}"))->assertRedirect($this->adminUrl('products'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    // ---------- Bulk ----------

    public function test_bulk_hide_show_and_move_category(): void
    {
        $a = Product::factory()->create(['is_active' => true]);
        $b = Product::factory()->create(['is_active' => true]);
        $target = ProductCategory::factory()->create();
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('products/bulk'), ['action' => 'hide', 'ids' => [$a->id, $b->id]])->assertRedirect();
        $this->assertSame(0, Product::where('is_active', true)->count());

        $this->post($this->adminUrl('products/bulk'), ['action' => 'category', 'ids' => [$a->id], 'category_id' => $target->id])->assertRedirect();
        $this->assertSame($target->id, $a->fresh()->product_category_id);
    }

    public function test_bulk_delete_keeps_products_used_in_reports(): void
    {
        $free = Product::factory()->create();
        $used = Product::factory()->create();
        $this->usedInVisit($used);
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('products/bulk'), ['action' => 'delete', 'ids' => [$free->id, $used->id]])->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $free->id]);
        $this->assertDatabaseHas('products', ['id' => $used->id]);
    }

    public function test_read_only_role_cannot_bulk_delete(): void
    {
        Role::findByName('sales_coordinator', 'web'); // has only View:Product
        $product = Product::factory()->create();
        $this->actingAs($this->staff('sales_coordinator'));

        $this->post($this->adminUrl('products/bulk'), ['action' => 'delete', 'ids' => [$product->id]])->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    // ---------- Categories ----------

    public function test_category_create_rename_and_delete(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $this->post($this->adminUrl('categories'), ['name' => 'Scooters', 'sort_order' => 1, 'is_active' => '1'])->assertRedirect();
        $cat = ProductCategory::where('name', 'Scooters')->sole();
        $this->assertSame('scooters', $cat->slug);

        $this->put($this->adminUrl("categories/{$cat->id}"), ['name' => 'E-Scooters', 'is_active' => '1'])->assertRedirect();
        $this->assertDatabaseHas('product_categories', ['id' => $cat->id, 'name' => 'E-Scooters']);

        $this->delete($this->adminUrl("categories/{$cat->id}"))->assertRedirect();
        $this->assertDatabaseMissing('product_categories', ['id' => $cat->id]);
    }

    public function test_category_delete_blocked_while_it_has_products(): void
    {
        $cat = ProductCategory::factory()->create();
        Product::factory()->create(['product_category_id' => $cat->id]);
        $this->actingAs($this->staff('website_editor'));

        $this->delete($this->adminUrl("categories/{$cat->id}"))->assertRedirect();
        $this->assertDatabaseHas('product_categories', ['id' => $cat->id]);
    }

    // ---------- CSV import ----------

    private function csv(array $lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('products.csv', implode("\n", $lines));
    }

    public function test_import_preview_classifies_without_writing(): void
    {
        $cat = ProductCategory::factory()->create(['name' => 'Scooters']);
        Product::factory()->create(['sku' => 'SC-X1', 'product_category_id' => $cat->id]);
        $this->actingAs($this->staff('website_editor'));

        $file = $this->csv([
            'sku,name,category,spec:Voltage',
            'SC-X1,Volt X1 updated,Scooters,60 V',   // update (existing sku)
            'SC-NEW,Bolt,Scooters,48 V',             // new
            'SC-BAD,,Scooters,',                     // error (no name)
            'SC-UNK,Thing,Unknowns,',                // error (unknown category)
        ]);

        $this->post($this->adminUrl('products/import/preview'), ['file' => $file, 'mode' => 'both'])
            ->assertOk()->assertSee('Update')->assertSee('New')->assertSee('Error');

        // nothing written yet
        $this->assertDatabaseMissing('products', ['sku' => 'SC-NEW']);
        $this->assertSame(1, Product::count());
    }

    public function test_import_commit_creates_and_updates_per_mode(): void
    {
        $cat = ProductCategory::factory()->create(['name' => 'Scooters']);
        $existing = Product::factory()->create(['sku' => 'SC-X1', 'name' => 'Old', 'product_category_id' => $cat->id]);
        $this->actingAs($this->staff('website_editor'));

        $file = $this->csv([
            'sku,name,category,spec:Voltage',
            'SC-X1,Volt X1 new,Scooters,60 V',
            'SC-NEW,Bolt,Scooters,48 V',
        ]);
        $preview = $this->post($this->adminUrl('products/import/preview'), ['file' => $file, 'mode' => 'both']);
        $token = $preview->viewData('token');

        $this->post($this->adminUrl('products/import/commit'), ['token' => $token, 'mode' => 'both'])
            ->assertRedirect($this->adminUrl('products'));

        $this->assertSame('Volt X1 new', $existing->fresh()->name);
        $this->assertDatabaseHas('products', ['sku' => 'SC-NEW', 'name' => 'Bolt']);
        $this->assertSame('60 V', Product::where('sku', 'SC-X1')->value('specs')['Voltage'] ?? null);
    }

    public function test_import_commit_can_create_missing_categories_and_hide_new(): void
    {
        $this->actingAs($this->staff('website_editor'));

        $file = $this->csv([
            'sku,name,category',
            'SC-NEW,Bolt,Brand New Cat',
        ]);
        $token = $this->post($this->adminUrl('products/import/preview'), ['file' => $file, 'mode' => 'both'])->viewData('token');

        $this->post($this->adminUrl('products/import/commit'), [
            'token' => $token, 'mode' => 'both', 'make_categories' => '1', 'new_hidden' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('product_categories', ['name' => 'Brand New Cat']);
        $product = Product::where('sku', 'SC-NEW')->sole();
        $this->assertFalse($product->is_active);
    }
}
