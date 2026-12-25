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
}
