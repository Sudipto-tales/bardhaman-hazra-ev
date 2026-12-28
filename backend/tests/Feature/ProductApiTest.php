<?php

namespace Tests\Feature;

use App\Models\Employee;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** GET /products exposes the catalogue to the app, including Storm's per-colour images as full URLs. */
class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Sanctum::actingAs(Employee::create(['name' => 'A', 'phone' => '9000000001', 'password' => 'x']));
        $this->seed(ProductSeeder::class);
    }

    private function products(): array
    {
        return $this->getJson('http://'.config('app.api_domain').'/products', ['X-App-Version' => '9999'])
            ->assertOk()
            ->json('products');
    }

    public function test_returns_the_catalogue_without_prices(): void
    {
        $products = $this->products();

        $this->assertCount(14, $products);
        foreach ($products as $p) {
            $this->assertArrayNotHasKey('price', $p);      // price intentionally not exposed to the app
            $this->assertArrayHasKey('colors', $p);
        }
    }

    public function test_storm_colours_carry_full_image_urls(): void
    {
        $storm = collect($this->products())->firstWhere('name', 'Storm');

        $this->assertCount(5, $storm['colors']);
        foreach ($storm['colors'] as $c) {
            $this->assertNotEmpty($c['name']);
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $c['hex']);
            // resolved to a servable URL (absolute via APP_URL in prod; /storage-prefixed on the fake disk), not the raw stored path
            $this->assertStringContainsString('/storage/products/storm/', $c['image']);
            $this->assertStringEndsWith('.webp', $c['image']);
        }
    }

    public function test_models_without_colour_photos_have_empty_colours(): void
    {
        // Storm has photo swatches; Thunder/Lima/Neon carry a single hero accent; the rest have none.
        $xplore = collect($this->products())->firstWhere('name', 'Xplore 2.0');
        $this->assertSame([], $xplore['colors']);

        $thunder = collect($this->products())->firstWhere('name', 'Thunder');
        $this->assertSame('Grey & Orange', $thunder['colors'][0]['name']);     // app's ColorDto needs a name
    }
}
