<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The scooters page shows a live "Featured" strip from the catalogue (Storm/Neon/Lima). */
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

    public function test_featured_strip_lists_the_three_featured_scooters(): void
    {
        $this->models()->assertOk()
            ->assertViewHas('featured', fn ($featured) => $featured->count() === 3)
            ->assertSee('Featured')
            ->assertSee('Storm')->assertSee('Lima')->assertSee('Neon')
            ->assertSee('Price on request')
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

        $this->assertCount(17, $models);
        $byId = collect($models)->keyBy('id');

        $storm = $byId['storm'];
        $this->assertSame('Storm', $storm['n']);
        $this->assertSame('Flagship', $storm['cats'][0]);
        $this->assertStringContainsString('/storage/products/storm/', $storm['img']);
        $this->assertCount(5, $storm['sw']);                          // real colour swatches
        $this->assertSame('#F97316', $storm['sw'][0][0]);             // hex
        $this->assertSame(180, $storm['v']['li']['km']);             // range parsed from the spec
        $this->assertNull($storm['v']['li']['p']);                   // no price → "Price on request"

        $this->assertArrayNotHasKey('sw', $byId['thunder']);         // non-featured, no colours → no swatches

        // hero turntable reads the `f` flag: only the 3 featured scooters carry it
        $this->assertTrue($byId['storm']['f']);
        $this->assertSame(3, collect($models)->where('f', true)->count());
        $this->assertArrayNotHasKey('f', collect($models)->firstWhere('f', null) ?? []);

        // every featured scooter has a hero image + an accent hex sampled from it (Storm from its
        // colour photos, Lima/Neon from a stored accent) so the turntable background matches the bike
        foreach (['storm', 'lima', 'neon'] as $slug) {
            $this->assertNotEmpty($byId[$slug]['img'], "$slug hero image");
            $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $byId[$slug]['c'], "$slug accent hex");
        }
        $this->assertSame('#80CA21', $byId['lima']['c']);
        $this->assertSame('#CA5921', $byId['neon']['c']);
    }
}
