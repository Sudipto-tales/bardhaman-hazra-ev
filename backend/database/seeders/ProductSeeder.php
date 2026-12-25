<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dynamo electric-scooter catalogue (docs/dynamo_scooters/Dynamo_Electric_Scooters_Data.md).
 *
 * Re-runnable. Removes every existing product whose slug is not in this set — except a
 * product already slugged "storm", which is left fully untouched (its admin-set images/
 * colours are preserved). A leftover referenced by a visit item is deactivated, not deleted.
 *
 * No official prices exist (see the MD disclaimer): price stays null and show_price false
 * ("Price on request"). SKUs/brochures are not in the source → null. Only Storm has real
 * per-colour photos, so only Storm gets a `colors` picker; every other model lists its
 * colours as a text spec and shows its single catalogue photo.
 */
class ProductSeeder extends Seeder
{
    /** Swatch hex for Storm's five colour photos (names match html/website/assets/scooters/storm/*.webp). */
    private const STORM_SWATCHES = [
        'Orange' => ['#F97316', 'orange.webp'],
        'Blue' => ['#2563EB', 'blue.webp'],
        'White' => ['#E5E7EB', 'white.webp'],
        'Green' => ['#16A34A', 'green.webp'],
        'Grey' => ['#6B7280', 'grey.webp'],
    ];

    public function run(): void
    {
        $root = dirname(base_path());               // project root (backend/ is the Laravel app)
        $docs = $root.'/docs/dynamo_scooters';
        $stormColours = $root.'/html/website/assets/scooters/storm';

        $data = $this->catalogue();

        // Categories, in first-seen order.
        $catId = [];
        $catSort = 0;
        foreach ($data as $p) {
            $name = $p['category'];
            if (! isset($catId[$name])) {
                $cat = ProductCategory::updateOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'sort_order' => $catSort++, 'is_active' => true],
                );
                $catId[$name] = $cat->id;
            }
        }

        $stormExists = Product::where('slug', 'storm')->exists();

        foreach (array_values($data) as $i => $p) {
            if ($p['slug'] === 'storm' && $stormExists) {
                continue; // preserve an existing Storm exactly as it is
            }

            $colors = null;
            $cutout = isset($p['cutout']) ? $this->copy($docs.'/'.$p['dir'].'/'.$p['cutout'], $p['slug']) : null;
            if ($p['slug'] === 'storm') {
                // real per-colour photos + hero
                $images = [];
                if ($hero = $this->copy($docs.'/Storm/storm_hero.webp', 'storm')) {
                    $images[] = $hero;
                }
                $colors = [];
                foreach (self::STORM_SWATCHES as $cName => [$hex, $file]) {
                    $rel = $this->copy($stormColours.'/'.$file, 'storm');
                    if ($rel) {
                        $images[] = $rel;
                        $colors[] = ['name' => $cName, 'hex' => $hex, 'image' => $rel];
                    }
                }
            } else {
                $images = [];
                foreach ($p['files'] as $file) {
                    if ($rel = $this->copy($docs.'/'.$p['dir'].'/'.$file, $p['slug'])) {
                        $images[] = $rel;
                    }
                }
                // Featured models without colour photos still need a hero accent (hex sampled from the main image).
                if (isset($p['hero_color']) && $images) {
                    [$cName, $hex] = $p['hero_color'];
                    $colors = [array_filter(['name' => $cName, 'hex' => $hex, 'image' => $images[0], 'cut' => $cutout])];
                }
            }

            Product::updateOrCreate(
                ['slug' => $p['slug']],
                [
                    'product_category_id' => $catId[$p['category']],
                    'name' => $p['name'],
                    'sku' => null,
                    'short_description' => $p['category'].' · '.$p['specs']['Range'],
                    'description' => $this->describe($p),
                    'specs' => $p['specs'],
                    'images' => $images,
                    'cutout' => $cutout,
                    'colors' => $colors,
                    'brochure_path' => null,
                    'price' => null,
                    'show_price' => false,
                    'is_featured' => $p['featured'] ?? false,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                    'meta_title' => 'Dynamo '.$p['name'].' — Electric Scooter',
                    'meta_description' => Str::limit($this->describe($p), 290),
                ],
            );
        }

        // Remove everything not in this catalogue (Storm's slug is always in $keep).
        $keep = array_column($data, 'slug');
        Product::whereNotIn('slug', $keep)->get()->each(function (Product $old) {
            if ($old->visitItems()->exists()) {
                $old->update(['is_active' => false]);  // FK-protected (Step 18d) → hide, don't delete
            } else {
                $old->delete();
            }
        });

        // Drop stale, now-empty categories that this catalogue does not use (e.g. the old "General").
        ProductCategory::whereNotIn('id', array_values($catId))
            ->whereDoesntHave('products')
            ->delete();
    }

    /** Copy an absolute source file into storage/app/public/products/<slug>/, return the stored relative path. */
    private function copy(string $abs, string $slug): ?string
    {
        if (! is_file($abs)) {
            $this->command?->warn("ProductSeeder: image not found: $abs");

            return null;
        }
        $rel = "products/$slug/".basename($abs);
        Storage::disk('public')->put($rel, (string) file_get_contents($abs));

        return $rel;
    }

    private function describe(array $p): string
    {
        $s = $p['specs'];

        return "The Dynamo {$p['name']} is a {$p['category']} electric scooter with a claimed range of "
            .strtolower($s['Range']).", a {$s['Max Load']} maximum load and a {$s['Vehicle Warranty']} vehicle warranty. "
            ."Battery options: {$s['Battery']}.";
    }

    /** The 17 models, in display order. specs are ordered label→value, taken verbatim from the MD. */
    private function catalogue(): array
    {
        return [
            [
                'slug' => 'storm', 'name' => 'Storm', 'category' => 'Flagship', 'featured' => true,
                'dir' => 'Storm', 'files' => [],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '3 years (motor, controller & chassis)',
                    'Max Load' => '200 kg', 'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)',
                    'Battery Warranty' => 'Li 2+1 yrs · Lead-Graphene 1 yr', 'Motor' => 'BLDC hub',
                    'Brakes' => 'Dual disc with regenerative braking', 'Suspension' => 'Telescopic front · twin-shock hydraulic rear',
                    'Wheels' => '12″ front & rear (90/90-12)', 'Gradeability' => '14°', 'Ride modes' => 'Eco · City · Turbo · Reverse',
                    'Headlamp' => 'Projector LED with DRLs', 'Display' => 'Digital LED',
                    'Key Features' => 'Regenerative braking, Keyless entry, Reverse gear, USB charging, Anti-theft lock, Ambient lighting, Cruise control, Hill-hold assist, Soft pick-up, Walk assist',
                    'Available colours' => 'Orange, Blue, White, Green, Grey',
                ],
            ],
            [
                'slug' => 'thunder', 'name' => 'Thunder', 'category' => 'Exclusive', 'featured' => false,
                'dir' => 'Thunder', 'files' => ['thunder_main.jpg', 'thunder_gallery.jpg'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '3 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc with regenerative braking',
                    'Suspension' => 'Telescopic front · twin-shock hydraulic rear', 'Wheels' => '12″ front · 10″ rear',
                    'Key Features' => 'Regenerative braking, Keyless entry, Cruise control, USB, Anti-theft, Ambient lighting, Reverse, Hill-hold',
                    'Available colours' => 'Grey, Sage Green, White Green, Beige, Silver',
                ],
            ],
            [
                'slug' => 'lima', 'name' => 'Lima', 'category' => 'Ultra Premium', 'featured' => true,
                'dir' => 'Lima', 'files' => ['lima_main.jpg', 'lima_gallery1.jpg', 'lima_gallery2.jpg'],
                'cutout' => 'lima_main-cut.webp',   // background-free cover, Scooters page only
                'hero_color' => ['Lime', '#80CA21'],
                'specs' => [
                    'Range' => 'Up to 120 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '3 years', 'Max Load' => '185 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (48V / 60V)', 'Brakes' => 'Front disc, rear drum with regenerative braking',
                    'Suspension' => 'Telescopic front · twin-shock hydraulic rear', 'Wheels' => '10″ front & rear (90/100-10)',
                    'Dimensions' => '1735 × 680 × 1035 mm', 'Seat height' => '700 mm', 'Ground clearance' => '130 mm',
                    'Kerb weight' => '65 kg (without battery)', 'Boot' => '25 L',
                    'Key Features' => 'Floating LED display, Regenerative braking, Keyless entry, Reverse, USB, Ambient lighting, Anti-theft, Cruise control',
                    'Available colours' => 'Pink, Mint, White, Unicorn, Orange, Black',
                ],
            ],
            [
                'slug' => 'neon', 'name' => 'Neon', 'category' => 'Premium', 'featured' => true,
                'dir' => 'Neon', 'files' => ['neon_main.png'],
                'hero_color' => ['Amber', '#CA5921'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Key Features' => 'Colourful ambient lights, Soft pick-up, Remote seat opening, Hill-hold assist, Walk assist, Anti-theft alarm',
                    'Available colours' => 'Silver, Army Green, Black',
                ],
            ],
            [
                'slug' => 'xplore-2', 'name' => 'Xplore 2.0', 'category' => 'Premium', 'featured' => false,
                'dir' => 'Xplore_2.0', 'files' => ['xplore2o_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Dimensions' => '1950 × 690 × 1140 mm', 'Seat height' => '730 mm', 'Ground clearance' => '130 mm', 'Kerb weight' => '78 kg',
                    'Key Features' => 'Cruise control, Keyless entry, Child lock, Remote seat opening, Hill-hold, Walk assist, Soft pick-up, Reverse',
                    'Available colours' => 'Grey, Black, Red, Turquoise, White',
                ],
            ],
            [
                'slug' => 'rx4', 'name' => 'RX4', 'category' => 'High-speed', 'featured' => false,
                'dir' => 'RX4', 'files' => ['rx4_main.jpg'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion 38Ah only (72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Dimensions' => '1950 × 730 × 1165 mm', 'Seat height' => '790 mm', 'Ground clearance' => '180 mm', 'Kerb weight' => '70.7 kg',
                    'Key Features' => 'Cruise control, Keyless entry, USB, Remote central lock, Anti-theft, Reverse',
                    'Available colours' => 'Silver, White, Sea Green, Cherry, Black, Brown, Blue',
                ],
            ],
            [
                'slug' => 'rx1', 'name' => 'RX1', 'category' => 'High-speed', 'featured' => false,
                'dir' => 'RX1', 'files' => ['rx1_main.png'],
                'specs' => [
                    'Range' => 'Up to 120 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '185 kg',
                    'Battery' => 'Lithium-ion 38Ah (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front · 10″ rear',
                    'Dimensions' => '1900 × 720 × 1130 mm', 'Seat height' => '800 mm', 'Ground clearance' => '180 mm', 'Kerb weight' => '65.3 kg',
                    'Key Features' => 'Cruise control, Keyless entry, USB, Remote central lock, Anti-theft, Reverse',
                    'Available colours' => 'Grey, White, Sea Green, Red, Black, Matte Black, Grass, Army Green',
                ],
            ],
            [
                'slug' => 'x1', 'name' => 'X1', 'category' => 'Premium Entry', 'featured' => false,
                'dir' => 'X1', 'files' => ['x1_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '185 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (48V / 60V / 72V)', 'Brakes' => 'Front disc, rear drum',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front · 10″ rear',
                    'Dimensions' => '1880 × 690 × 1200 mm', 'Seat height' => '800 mm', 'Ground clearance' => '190 mm', 'Kerb weight' => '59.4 kg',
                    'Key Features' => 'Cruise control, Keyless entry, USB, Remote central lock, Soft pick-up, Walk assist, Hill-hold, Reverse',
                    'Available colours' => 'Grey, White, Sea Blue, Cherry, Matte Black, Black, Dark Green, Blue, Olive',
                ],
            ],
            [
                'slug' => 'dual', 'name' => 'Dual', 'category' => 'Utility Premium', 'featured' => false,
                'dir' => 'Dual', 'files' => ['dual_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '185 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (48V / 60V / 72V)', 'Brakes' => 'Front disc, rear drum',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front · 10″ rear',
                    'Dimensions' => '1840 × 720 × 1140 mm', 'Seat height' => '790 mm', 'Ground clearance' => '160 mm', 'Kerb weight' => '60.1 kg',
                    'Key Features' => 'Extended foot space, Cruise control, Keyless entry, USB, Remote central lock, Reverse',
                    'Available colours' => 'Grey, White, Sea Green, Cherry, Black, Matte Black, Army Green',
                ],
            ],
            [
                'slug' => 'x2', 'name' => 'X2', 'category' => '12″ Entry', 'featured' => false,
                'dir' => 'X2', 'files' => ['x2_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Key Features' => 'Cruise control, Keyless entry, Child lock, Remote seat opening, Hill-hold, Walk assist, Soft pick-up, Reverse',
                    'Available colours' => 'Grey, Black, Blue, Green, White',
                ],
            ],
            [
                'slug' => 'x3-t', 'name' => 'X3-T', 'category' => 'Practical', 'featured' => false,
                'dir' => 'X3-T', 'files' => ['x3t_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Dimensions' => '1950 × 690 × 1140 mm', 'Seat height' => '770 mm', 'Ground clearance' => '170 mm', 'Kerb weight' => '78 kg',
                    'Key Features' => 'Dual LED headlamps, Spacious boot, Cruise control, Keyless entry, USB, Remote central lock, Reverse',
                    'Available colours' => 'Silver, White, Bronze, Cherry, Matte Black, Black, Blue, Matt Teal, Olive',
                ],
            ],
            [
                'slug' => 'xplore', 'name' => 'Xplore', 'category' => '12″ Entry', 'featured' => false,
                'dir' => 'Xplore', 'files' => ['xplore_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Dimensions' => '1890 × 700 × 1110 mm', 'Seat height' => '770 mm', 'Ground clearance' => '150 mm', 'Kerb weight' => '66.3 kg',
                    'Key Features' => 'Cruise control, Keyless entry, USB, Remote central lock, Anti-theft, Reverse',
                    'Available colours' => 'Grey, White, Matte Black, Cherry, Black, Teal, Bronze, Turquoise, Yellow, Hot Pink',
                ],
            ],
            [
                'slug' => 'infinity-plus', 'name' => 'Infinity+', 'category' => '12″ Entry', 'featured' => false,
                'dir' => 'Infinity_Plus', 'files' => ['infinity_plus_main.png'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '200 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Dimensions' => '1940 × 690 × 1170 mm', 'Seat height' => '730 mm', 'Ground clearance' => '160 mm', 'Kerb weight' => '67.2 kg',
                    'Key Features' => 'Cruise control, Keyless entry, USB, Remote central lock, Anti-theft, Reverse',
                    'Available colours' => 'Black, White, Matt Green, Cherry, Matte Black, Blue, Grey',
                ],
            ],
            [
                'slug' => 'eway-sl', 'name' => 'eWay (SL)', 'category' => 'Entry Level', 'featured' => false,
                'dir' => 'eWay_SL', 'files' => ['eway_sl_main.png'],
                'specs' => [
                    'Range' => 'Up to 120 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '1 year', 'Max Load' => '185 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (48V / 60V)', 'Brakes' => 'Front disc, rear drum',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '10″ front & rear',
                    'Dimensions' => '1880 × 690 × 1130 mm', 'Seat height' => '770 mm', 'Ground clearance' => '170 mm', 'Kerb weight' => '54.6 kg',
                    'Key Features' => 'Reverse gear, Keyless entry, USB, Remote central lock, Anti-theft',
                    'Available colours' => 'Grey, White, Blue, Cherry, Black',
                ],
            ],
            [
                'slug' => 'xl', 'name' => 'XL', 'category' => 'Commercial', 'featured' => false,
                'dir' => 'XL', 'files' => ['xl_main.png', 'xl_gallery.jpg'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '300 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Motor' => 'BLDC mid-mounted', 'Brakes' => 'Dual disc',
                    'Suspension' => 'Heavy-duty telescopic front · 3-pair hydraulic rear', 'Wheels' => '12″ front & rear',
                    'Dimensions' => '2000 × 710 × 1040 mm', 'Seat height' => '730 mm', 'Ground clearance' => '170 mm', 'Kerb weight' => '78 kg',
                    'Key Features' => '300 kg loading capacity, Complete metal body, Keyless entry, Remote central lock, Anti-theft, Reverse',
                    'Available colours' => 'Black',
                ],
            ],
            [
                'slug' => '3xl-loader', 'name' => '3XL Loader', 'category' => 'Cargo 3-Wheeler', 'featured' => false,
                'dir' => '3XL_Loader', 'files' => ['3xl_main.png'],
                'specs' => [
                    'Range' => 'Up to 200 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '500 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Motor' => 'BLDC mid-mounted', 'Brakes' => 'Triple disc',
                    'Suspension' => 'Heavy-duty telescopic front · heavy-duty hydraulic rear', 'Wheels' => '12″',
                    'Key Features' => '500 kg loading capacity, Adjustable loading bay, Triple disc brakes, Complete metal body, Remote central lock, Reverse',
                    'Available colours' => 'Black',
                ],
            ],
            [
                'slug' => '3x1', 'name' => '3X1', 'category' => 'Specially-abled', 'featured' => false,
                'dir' => '3X1', 'files' => ['3x1_main.png', '3x1_gallery.jpg'],
                'specs' => [
                    'Range' => 'Up to 180 km', 'Charging' => '4–5 hrs', 'Vehicle Warranty' => '2 years', 'Max Load' => '185 kg',
                    'Battery' => 'Lithium-ion · Lead-Graphene (60V / 72V)', 'Motor' => 'BLDC mid-mounted', 'Brakes' => 'Front disc, rear drum',
                    'Suspension' => 'Telescopic front · hydraulic rear', 'Wheels' => '10″', 'Seat height' => '770 mm',
                    'Key Features' => 'Three-wheel stability, Steel guard with storage box, Cruise control, Keyless entry, USB, Reverse',
                    'Available colours' => 'White, Blue, Cherry, Black',
                ],
            ],
        ];
    }
}
