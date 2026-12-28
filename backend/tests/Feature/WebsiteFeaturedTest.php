<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The scooters page shows a live "Featured" strip from the catalogue (Storm/Thunder/Lima/Neon). */
class WebsiteFeaturedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(ProductSeeder::class);
    }

    private function models()
    {
        return $this->get('http://'.config('app.web_domain').'/models');
    }

    public function test_featured_strip_lists_the_four_featured_scooters(): void
    {
        $this->models()->assertOk()
            ->assertViewHas('featured', fn ($featured) => $featured->count() === 4)
            ->assertSee('Featured')
            ->assertSee('Storm')->assertSee('Thunder')->assertSee('Lima')->assertSee('Neon')
            ->assertSee('From ₹82,000')->assertSee('From ₹78,000')   // dealer price list, shown
            ->assertSee('object-fit:contain', false);   // images are not cropped
    }

    public function test_strip_is_hidden_when_nothing_is_featured(): void
    {
        Product::query()->update(['is_featured' => false]);

        $this->models()->assertOk()->assertDontSee('Our flagship scooters');
    }

    public function test_lineup_data_is_injected_for_the_whole_catalogue(): void
    {
        $html = $this->models()->assertOk()->getContent();

        preg_match('~<script id="models-data"[^>]*>(.*?)</script>~s', $html, $m);
        $models = json_decode($m[1] ?? '[]', true);

        $this->assertCount(14, $models);
        $byId = collect($models)->keyBy('id');

        $storm = $byId['storm'];
        $this->assertSame('Storm', $storm['n']);
        $this->assertSame('Flagship', $storm['cats'][0]);
        $this->assertStringContainsString('/storage/products/storm/', $storm['img']);
        $this->assertCount(5, $storm['sw']);                          // real colour swatches
        $this->assertSame('#F97316', $storm['sw'][0][0]);             // hex
        $this->assertSame(180, $storm['v']['li']['km']);             // range parsed from the spec
        $this->assertEquals(82000, $storm['v']['li']['p']);           // shown price → "From ₹82,000"

        $this->assertArrayNotHasKey('sw', $byId['xplore-2']);        // non-featured, no colours → no swatches

        // hero turntable reads the `f` flag: only the 4 featured scooters carry it
        $this->assertTrue($byId['storm']['f']);
        $this->assertSame(4, collect($models)->where('f', true)->count());
        $this->assertArrayNotHasKey('f', collect($models)->firstWhere('f', null) ?? []);

        // every featured scooter has a hero image + an accent hex sampled from it (Storm from its
        // colour photos, Thunder/Lima/Neon from a stored accent) so the turntable background matches the bike
        foreach (['storm', 'thunder', 'lima', 'neon'] as $slug) {
            $this->assertNotEmpty($byId[$slug]['img'], "$slug hero image");
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $byId[$slug]['c'], "$slug accent hex");
        }
        $this->assertSame('#D98C4E', $byId['lima']['c']);
        $this->assertSame('#5F8F86', $byId['neon']['c']);
        $this->assertSame('#E2702E', $byId['thunder']['c']);
        // hero photos are background-free cut-outs on the same frame, so every bike sits in the circle alike
        foreach (['storm', 'thunder', 'lima', 'neon'] as $slug) {
            $this->assertStringContainsString('-cut.webp', $byId[$slug]['img'], "$slug cut-out");
        }
    }

    private function dataBlock(string $html, string $id): array
    {
        preg_match('~<script id="'.$id.'"[^>]*>(.*?)</script>~s', $html, $m);

        return json_decode($m[1] ?? '[]', true) ?? [];
    }

    public function test_scooters_page_uses_background_free_cutouts_only_there(): void
    {
        $html = $this->models()->assertOk()->getContent();
        $lima = collect($this->dataBlock($html, 'models-data'))->keyBy('id')['lima'];

        $this->assertStringEndsWith('/products/lima/lima_main-cut.webp', $lima['img']);   // card + hero turntable
        $this->assertStringEndsWith('/products/lima/lima_main-cut.webp', $lima['sw'][0][2]); // colour swatch → cut-out
        $this->assertStringContainsString('products/lima/lima_main-cut.webp', $html);      // featured strip
        Storage::disk('public')->assertExists('products/lima/lima_main.jpg');             // original kept

        // every other page keeps the original photo
        $web = 'http://'.config('app.web_domain');
        $detail = $this->get($web.'/ev-details?model=lima')->assertOk()->getContent();
        $this->assertStringNotContainsString('-cut.webp', $detail);
        $this->assertStringEndsWith('/products/lima/lima_main.jpg', collect($this->dataBlock($detail, 'catalog-data'))->keyBy('id')['lima']['img']);
        $this->assertStringNotContainsString('-cut.webp', $this->get($web.'/')->assertOk()->getContent());
    }

    public function test_swatches_carry_each_colours_own_photo(): void
    {
        $web = 'http://'.config('app.web_domain');
        $storm = collect($this->dataBlock($this->models()->getContent(), 'models-data'))->keyBy('id')['storm'];
        $this->assertStringEndsWith('/products/storm/blue.webp', $storm['sw'][1][2]);

        $home = collect($this->dataBlock($this->get($web.'/')->getContent(), 'home-data')['family'])->keyBy('id')['storm'];
        $this->assertSame(['#2563EB', 'Blue'], array_slice($home['sw'][1], 0, 2));
        $this->assertStringEndsWith('/products/storm/blue.webp', $home['sw'][1][2]);
    }

    public function test_detail_page_flags_transparent_photos(): void
    {
        $web = 'http://'.config('app.web_domain');
        $cat = collect($this->dataBlock($this->get($web.'/ev-details?model=storm')->getContent(), 'catalog-data'))->keyBy('id');

        $this->assertContains(Storage::disk('public')->url('products/storm/blue.webp'), $cat['storm']['cuts']); // transparent webp
        $this->assertArrayNotHasKey('cuts', $cat['lima']);                                                  // photos with a background
    }
}
