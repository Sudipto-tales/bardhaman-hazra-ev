<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pages that load scripts/data.js get the live catalogue as #catalog-data (partials/api), which replaces the
 * prototype HZ.MODELS: model pickers, the scooter detail page, the dealer count and the story facts.
 */
class WebsiteCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(ProductSeeder::class);
    }

    private function catalog(string $uri): ?array
    {
        $html = $this->get('http://'.config('app.web_domain').'/'.$uri)->assertOk()->getContent();
        if (! preg_match('~<script id="catalog-data"[^>]*>(.*?)</script>~s', $html, $m)) {
            return null;
        }

        return json_decode($m[1], true);
    }

    public function test_detail_page_gets_the_whole_catalogue_with_specs(): void
    {
        $models = collect($this->catalog('ev-details'))->keyBy('id');

        $this->assertCount(14, $models);
        $storm = $models['storm'];
        $this->assertSame('Storm', $storm['name']);
        $this->assertSame('Flagship', $storm['cat']);
        $this->assertSame(180, $storm['range']);
        $this->assertSame('4–5 hrs', $storm['chg']);
        $this->assertSame(3, $storm['warr']);
        $this->assertSame('200 kg', $storm['load']);
        $this->assertSame('60V / 72V', $storm['volt']);
        $this->assertSame(['li', 'gr'], $storm['packs']);
        $this->assertCount(5, $storm['sw']);                                  // colours with their own photo
        $this->assertSame('Dual disc with regenerative braking', $storm['specs']['Brakes']);
        $this->assertStringContainsString('/storage/products/storm/', $storm['img']);

        // no invented figures
        $this->assertArrayNotHasKey('from', $storm);
        $this->assertArrayNotHasKey('top', $storm);
        $this->assertSame(82000, $storm['price']);                            // dealer list "from" price

        $this->assertArrayNotHasKey('sw', $models['x1']);                     // colours only as text
        $this->assertNotEmpty($models['x1']['specs']['Available colours']);
    }

    public function test_pages_with_model_pickers_get_the_catalogue(): void
    {
        foreach (['test-ride', 'service-support', 'warranty-registration', 'extended-warranty', 'become-a-dealer', 'our-story'] as $page) {
            $this->assertCount(14, $this->catalog($page) ?? [], $page);
        }
    }

    public function test_inactive_products_are_left_out(): void
    {
        Product::where('slug', 'x1')->update(['is_active' => false]);

        $ids = array_column($this->catalog('test-ride'), 'id');
        $this->assertNotContains('x1', $ids);
        $this->assertCount(13, $ids);
    }

    public function test_home_cards_carry_the_shown_price(): void
    {
        $html = $this->get('http://'.config('app.web_domain').'/')->assertOk()->getContent();
        preg_match('~<script id="home-data"[^>]*>(.*?)</script>~s', $html, $m);
        $models = collect(json_decode($m[1] ?? '{}', true)['models'] ?? [])->keyBy('id');

        $this->assertSame(82000, $models['storm']['p']);

        \App\Models\Product::where('slug', 'storm')->update(['show_price' => false]);   // admin switch off → hidden
        $html = $this->get('http://'.config('app.web_domain').'/')->getContent();
        preg_match('~<script id="home-data"[^>]*>(.*?)</script>~s', $html, $m);
        $this->assertArrayNotHasKey('p', collect(json_decode($m[1], true)['models'])->keyBy('id')['storm']);
    }

    public function test_home_and_scooters_pages_use_their_own_data(): void
    {
        $this->assertNull($this->catalog(''));
        $this->assertNull($this->catalog('models'));
    }
}
