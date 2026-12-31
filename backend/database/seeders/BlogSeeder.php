<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Database\Seeder;

/**
 * Blog content (Step 19.3), migrated from the design's window.HZ.POSTS/POST_CATS/AUTHORS
 * (public/scripts/data.js). Prototype copy — confirm before go-live. Idempotent (updateOrCreate).
 */
class BlogSeeder extends Seeder
{
    /** HZ.AUTHORS */
    private const AUTHORS = [
        'editorial' => ['Hazra Editorial', 'Guides team', '#f0532b'],
        'priya' => ['Priya Sharma', 'Mobility Editor · Hazra Insights', '#7b2ff7'],
    ];

    /** HZ.POST_CATS, in order */
    private const CATEGORIES = [
        'Electric Scooters', 'Battery & Charging', 'EV Technology', 'Buying Guides',
        'Running Cost', 'Ownership', 'Design', 'News',
    ];

    public function run(): void
    {
        foreach (self::AUTHORS as $slug => [$name, $role, $color]) {
            Author::updateOrCreate(['slug' => $slug], compact('name', 'role', 'color'));
        }
        foreach (self::CATEGORIES as $i => $name) {
            PostCategory::updateOrCreate(['name' => $name], ['sort_order' => $i + 1]);
        }

        $authorId = Author::pluck('id', 'slug');
        foreach ($this->posts() as $p) {
            Post::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'],
                'category' => $p['category'],
                'author_id' => $authorId[$p['author']] ?? null,
                'excerpt' => $p['excerpt'] ?? null,
                'body' => $p['body'] ?? null,
                'pending' => $p['pending'] ?? null,
                'link' => $p['link'] ?? null,
                'image' => $p['img'] ?? null,
                'image_pos' => $p['pos'] ?? '50% 50%',
                'read_minutes' => $p['read'] ?? null,
                'is_featured' => $p['featured'] ?? false,
                'status' => 'published',
                'published_at' => $p['date'].' 09:00:00',
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function posts(): array
    {
        return [
            [
                'slug' => 'battery-last-five-years', 'title' => 'How to make your EV battery last five years or more',
                'category' => 'Battery & Charging', 'date' => '2026-11-18', 'read' => 6, 'author' => 'editorial',
                'img' => 'assets/dynamo-hero-night.webp', 'pos' => '50% 48%', 'featured' => true,
                'excerpt' => 'Charging habits, heat and storage decide how long a pack lasts. Here is what actually helps.',
                'body' => '<p>A battery pack is the most valuable part of an electric scooter. How you charge, park and store it decides how much capacity it keeps over the years.</p>'
                    .'<h2 id="charge">Charge in the middle</h2><p>Lithium-ion cells are least stressed between roughly 20% and 80%. Daily top-ups inside that band are kinder than running to empty and charging to full every time. Charge to 100% when you need the range for a long day.</p>'
                    .'<h2 id="heat">Keep it cool</h2><p>Heat is the biggest enemy. Park in shade where you can, and let the pack cool for 20–30 minutes after a hard ride before plugging in. Avoid charging in direct sun.</p>'
                    .'<h2 id="charger">Use the supplied charger</h2><p>Use the charger that came with your scooter or an authorised replacement. A mismatched charger can overcharge cells and voids battery cover under the <a href="warranty-policy.html">warranty policy</a>.</p>'
                    .'<h2 id="storage">Storing for weeks</h2><p>Leaving the scooter for a while? Store it at around half charge in a dry place and top it up once a month.</p>'
                    .'<div class="fact"><b>Good to know</b>Lithium battery packs carry a 3-year standard warranty. Register on the day of purchase to activate it.</div>',
            ],
            [
                'slug' => 'graphene-vs-lithium', 'title' => 'Graphene vs lithium‑ion: which pack is right for your commute?',
                'category' => 'Buying Guides', 'date' => '2026-11-04', 'read' => 8, 'author' => 'editorial',
                'img' => 'assets/dynamo-hero.webp', 'pos' => '50% 48%',
                'excerpt' => 'Price, weight, charge time and warranty compared, so you can pick for the riding you actually do.',
                'body' => '<p>Several Hazra models come with a choice of graphene or lithium-ion packs. Both get you to work; they differ in price, weight, charging time and cover.</p>'
                    .'<h2 id="price">Price</h2><p>Graphene variants cost less up front. On models offered with both, the graphene version is the lower-priced option — compare them on the <a href="models.html">models page</a>.</p>'
                    .'<h2 id="charging">Charging time</h2><p>Lithium-ion packs typically charge faster (about 4–5 hours) than graphene packs (about 6–8 hours) on the supplied charger.</p>'
                    .'<h2 id="warranty">Warranty</h2><p>Lithium batteries carry 3 years of standard cover; graphene batteries carry 1 year. See the <a href="warranty-policy.html#table">component table</a>.</p>'
                    .'<h2 id="pick">How to choose</h2><ul><li>Short, predictable daily trips and a tight budget: graphene.</li><li>Longer commutes, faster turnaround and longer battery cover: lithium-ion.</li></ul>',
            ],
            [
                'slug' => 'charging-at-home', 'title' => 'Charging at home: wiring, safety and what it really costs',
                'category' => 'Running Cost', 'date' => '2026-10-22', 'read' => 5, 'author' => 'editorial',
                'img' => 'assets/storm.webp', 'pos' => '50% 50%',
                'excerpt' => 'A normal household socket is enough. Here is how to do it safely and work out the cost per charge.',
                'body' => '<p>Most riders charge at home overnight. You do not need special equipment — but a few habits keep it safe.</p>'
                    .'<h2 id="socket">The socket</h2><p>Use a dedicated, earthed 15A/16A socket in good condition. Avoid extension boards and multi-plugs, and keep the charger off the floor where water can collect.</p>'
                    .'<h2 id="cost">Working out the cost</h2><p>Cost per full charge = pack capacity (kWh) × your electricity tariff (₹/kWh), plus a small allowance for charging losses. Your bill shows your tariff. Try the <a href="index.html#savings">savings calculator</a> for a monthly estimate.</p>'
                    .'<h2 id="safety">Safety checklist</h2><ul><li>Charge in a ventilated space, not in a closed cupboard.</li><li>Unplug the charger from the wall first, then the scooter.</li><li>Stop using any cable that is cut, hot or discoloured, and contact service.</li></ul>',
            ],
            [
                'slug' => 'licence-free-scooters', 'title' => 'Licence‑free scooters: what the rules actually say',
                'category' => 'Buying Guides', 'date' => '2026-10-09', 'read' => 4, 'author' => 'editorial',
                'img' => 'assets/dynamo-hero.webp', 'pos' => '50% 48%',
                'excerpt' => 'Low-speed electric scooters are exempt from registration and a licence. Here is where the line is.',
                'body' => "<p>Under India's motor vehicle rules, low-speed electric two-wheelers — a top speed of up to 25 km/h and a motor of up to 250 W — are not treated as motor vehicles. They need no registration and no driving licence.</p>"
                    .'<h2 id="who">Who they suit</h2><p>Students, short neighbourhood trips and riders without a licence. Several Hazra models are in this class — filter by top speed on the <a href="models.html">models page</a>.</p>'
                    .'<h2 id="above">Above 25 km/h</h2><p>Faster scooters need registration, a number plate, insurance and a valid licence, just like a petrol scooter.</p>'
                    .'<div class="fact"><b>Check locally</b>Rules can be updated. Confirm with your RTO or showroom before you buy.</div>',
            ],
            [
                'slug' => 'future-urban-mobility', 'title' => 'The future of urban mobility is electric',
                'category' => 'Electric Scooters', 'date' => '2026-08-12', 'read' => 8, 'author' => 'priya',
                'img' => 'assets/showroom/area-01.webp', 'pos' => '50% 50%',
                'excerpt' => 'Indian cities are shifting to lighter, smarter two-wheelers. Here is how the change is happening street by street.',
                'body' => '<p>From quiet morning rides to evening last-mile deliveries, electric two-wheelers are rewriting how Indian cities move. The shift is no longer theoretical — it is visible on every arterial road.</p>'
                    .'<p>For years, the conversation around electric mobility in India stayed in policy papers and pilot projects. That has changed. Walk through any mid-sized city today and you will notice more silent scooters, more charging points tucked into shops, and more riders who no longer calculate petrol costs before every trip.</p>'
                    .'<h2 id="why">Why the shift is accelerating</h2><p>Three forces are converging. Battery costs have fallen enough that a well-built electric scooter can compete on total cost of ownership for a typical urban rider. Cities are tightening emission norms. And riders have discovered that the daily experience — instant torque, no gear shifts and near-silent running — is simply better in stop-and-go traffic.</p>'
                    .'<blockquote>The moment you stop thinking about fuel and start thinking about range, the whole relationship with the vehicle changes.</blockquote>'
                    .'<h2 id="cities">City-level changes you can already see</h2><p>Charging hubs near offices and metro stations have become reliable enough that many commuters leave their petrol scooters at home. Smaller towns are following a different path: neighbourhood battery swapping and dealer networks that double as service points.</p>'
                    .'<h2 id="riders">What riders actually want</h2><ul><li>Predictable range in real traffic, not just on paper</li><li>Service centres within a reasonable distance</li><li>Clear, honest total-cost comparisons with petrol</li><li>Design that feels premium without feeling fragile</li></ul>'
                    .'<h2 id="ahead">Looking ahead</h2><p>The next few years will be less about proving electric works and more about making it the default. Better batteries, denser charging and smarter software will keep closing the remaining gaps. For cities, the prize is cleaner air and quieter streets. For riders, a simpler daily commute.</p>',
            ],
            [
                'slug' => 'two-wheelers-electric-first', 'title' => "Why India's two‑wheelers will go electric first",
                'category' => 'EV Technology', 'date' => '2026-09-12', 'read' => 9, 'author' => 'editorial',
                'img' => 'assets/storm.webp', 'pos' => '30% 50%',
                'excerpt' => 'Small packs, short trips and home charging make scooters the easiest vehicles to electrify.',
                'body' => "<p>Two-wheelers carry most of India's daily trips, and they are the easiest vehicles to electrify.</p><h2 id=\"packs\">Small packs, big impact</h2><p>A scooter needs a pack a fraction of the size of a car's, so it is cheaper to build and quick to charge from an ordinary socket.</p><h2 id=\"trips\">Short, predictable trips</h2><p>Most daily rides are short and repeat every day, so range can be planned with confidence.</p>",
                'pending' => 'Remaining sections of the long-read',
            ],
            [
                'slug' => 'monsoon-riding-tips', 'title' => 'Five monsoon riding tips from our service team',
                'category' => 'Ownership', 'date' => '2026-08-30', 'read' => 5, 'author' => 'editorial',
                'img' => 'assets/dynamo-hero.webp', 'pos' => '50% 48%',
                'excerpt' => 'Puddles, braking and parking — simple habits that keep you and your scooter safe in the rain.',
                'body' => '<h2 id="water">1. Respect deep water</h2><p>Avoid riding through water deep enough to reach the floorboard or the motor hub. If you are unsure of the depth, go around.</p><h2 id="brakes">2. Brake early</h2><p>Wet roads double stopping distances. Brake gently and earlier, and avoid painted lines and metal covers.</p><h2 id="tyres">3. Check tyres</h2><p>Keep tyres at the recommended pressure and replace them when the tread is worn.</p><h2 id="charge">4. Dry before you charge</h2><p>Never charge with a wet charging port or wet hands. Let the scooter dry first.</p><h2 id="park">5. Park high</h2><p>Park on raised ground where water cannot pool around the scooter overnight, and book a <a href="service-support.html#request">pre-monsoon check-up</a>.</p>',
            ],
            [
                'slug' => 'delivery-rider-log', 'title' => "1,000 km in a week: a Kolkata delivery rider's log",
                'category' => 'Ownership', 'date' => '2026-09-28', 'read' => 7, 'author' => 'editorial',
                'img' => 'assets/dynamo-hero-night.webp', 'pos' => '50% 48%',
                'excerpt' => 'A week on the road with a working rider, told in their own words.', 'body' => '',
                'pending' => 'Rider interview, photos and verified ride data',
            ],
        ];
    }
}
