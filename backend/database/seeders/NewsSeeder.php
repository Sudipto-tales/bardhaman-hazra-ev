<?php

namespace Database\Seeders;

use App\Models\NewsArticle;
use Illuminate\Database\Seeder;

/**
 * Newsroom content (Step 19.4), migrated from the design's window.HZ.NEWS
 * (public/scripts/data.js). Prototype copy — confirm before go-live. Idempotent (updateOrCreate).
 */
class NewsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->articles() as $a) {
            NewsArticle::updateOrCreate(['slug' => $a['slug']], [
                'title' => $a['title'],
                'category' => $a['category'],
                'author' => $a['author'] ?? 'Hazra Newsroom',
                'excerpt' => $a['excerpt'] ?? null,
                'body' => $a['body'] ?? null,
                'pending' => $a['pending'] ?? null,
                'link' => $a['link'] ?? null,
                'image' => $a['img'] ?? null,
                'image_pos' => $a['pos'] ?? '50% 50%',
                'is_featured' => $a['featured'] ?? false,
                'status' => 'published',
                'published_at' => $a['date'].' 09:00:00',
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function articles(): array
    {
        return [
            [
                'slug' => 'nja-7-launch', 'title' => 'NJA ~ 7 arrives with a 72V platform',
                'category' => 'Events & launches', 'date' => '2026-11-12', 'author' => 'Hazra Newsroom',
                'img' => 'assets/storm.webp', 'pos' => '50% 50%', 'featured' => true, 'link' => 'models.html',
                'excerpt' => 'Our quickest scooter yet, with a new controller and projector lighting.',
                'body' => '<p>Our quickest scooter yet, with a new controller and projector lighting. See the full specification on the <a href="models.html">NJA ~ 7 page</a>.</p>',
                'pending' => 'Full launch press release',
            ],
            [
                'slug' => 'dealerships-400', 'title' => '400 dealerships and counting',
                'category' => 'Company announcements', 'date' => '2026-10-20', 'author' => 'Hazra Newsroom',
                'img' => 'assets/scutie_light.webp', 'pos' => '75% 60%',
                'excerpt' => 'New showrooms across Bihar, Odisha and Madhya Pradesh this quarter.',
                'body' => '<p>New showrooms across Bihar, Odisha and Madhya Pradesh this quarter. Find your nearest one on the <a href="showroom.html">showroom locator</a>.</p>',
                'pending' => 'Full announcement and city list',
            ],
            [
                'slug' => 'battery-second-life', 'title' => 'A second life for old packs',
                'category' => 'Company announcements', 'date' => '2026-09-18', 'author' => 'Hazra Newsroom',
                'img' => 'assets/dark_scutie.webp', 'pos' => '30% 70%',
                'excerpt' => 'Trade in a used battery and get credit toward a new Li‑ion pack.',
                'body' => '<p>Trade in a used battery and get credit toward a new Li‑ion pack. Ask at your nearest <a href="service-support.html">service centre</a> for details.</p>',
                'pending' => 'Programme terms and credit amounts',
            ],
            [
                'slug' => 'east-india-50-points', 'title' => 'Hazra opens 50 new dealership points across East India',
                'category' => 'Company announcements', 'date' => '2026-09-02', 'author' => 'Hazra Newsroom',
                'img' => 'assets/showroom/area-02.webp', 'pos' => '50% 50%',
                'excerpt' => 'Expansion strengthens service coverage and brings electric two-wheelers closer to riders in West Bengal, Odisha, Bihar and the North-East.',
                'body' => '<p>Hazra Electrical Bike today announced the opening of 50 new dealership and service points across East India. The network expansion covers key cities and district towns in West Bengal, Odisha, Bihar, Jharkhand and selected locations in the North-East.</p>'
                    .'<p>The move is part of a broader plan to make ownership of an electric two-wheeler as straightforward as owning a conventional scooter. Every new location will offer sales, test rides, battery care guidance and authorised service.</p>'
                    .'<h2 id="why-east">Why East India, why now</h2>'
                    .'<p>Demand for electric scooters in the region has grown steadily over the last two years. Riders cite rising fuel costs, shorter urban trips and improving charging options as the main reasons they are ready to switch. At the same time, many potential buyers still travel long distances to find a trusted showroom or service centre.</p>'
                    .'<p>By placing dealership points closer to where people live and work, Hazra aims to remove that friction. The company will also run local rider clinics and battery education sessions at the new outlets.</p>'
                    .'<h2 id="expect">What customers can expect</h2>'
                    .'<ul><li>Full product range</li><li>On-site test rides and transparent pricing</li><li>Authorised warranty registration and service</li><li>Genuine spare parts and battery support</li></ul>'
                    .'<p>Further details on exact city lists and opening dates will be published on the <a href="showroom.html">dealer locator</a> in the coming weeks. Existing customers in the region can use the nearest new point for service bookings once it goes live.</p>'
                    .'<blockquote>Electric mobility only becomes real when the product, the service and the people are within reach. These 50 points are another step toward that everyday reality.</blockquote>',
            ],
            [
                'slug' => 'charging-network-partner', 'title' => 'Hazra partners with a regional charging network',
                'category' => 'Company announcements', 'date' => '2026-08-28', 'author' => 'Hazra Newsroom',
                'img' => 'assets/scutie_light.webp', 'pos' => '20% 40%',
                'excerpt' => 'New public charging locations for riders.',
                'body' => '<p>New public charging locations for riders.</p>',
                'pending' => 'Partner name, locations and launch date',
            ],
            [
                'slug' => 'reels-contest-winners', 'title' => 'Reels contest winners announced',
                'category' => 'Events & launches', 'date' => '2026-08-20', 'author' => 'Hazra Newsroom',
                'img' => 'assets/scutie_light.webp', 'pos' => '20% 30%', 'link' => 'contest.html',
                'excerpt' => 'Fifty riders, fifty cities — the best rides of the monsoon.',
                'body' => '<p>Fifty riders, fifty cities — the best rides of the monsoon. See the <a href="contest.html">contest page</a>.</p>',
                'pending' => 'Winner list',
            ],
            [
                'slug' => 'chalo-1000-v2-range-update', 'title' => 'CHALO 1000 V2 range update announced',
                'category' => 'Events & launches', 'date' => '2026-08-15', 'author' => 'Hazra Newsroom',
                'img' => 'assets/dark_scutie.webp', 'pos' => '60% 60%', 'link' => 'ev-details.html',
                'excerpt' => 'Software and battery-management improvements.',
                'body' => '<p>Software and battery-management improvements for CHALO 1000 V2 owners. Model details: <a href="ev-details.html">CHALO 1000 V2</a>.</p>',
                'pending' => 'Update notes and measured range figures',
            ],
            [
                'slug' => 'summer-service-camps', 'title' => 'Summer service camps across 12 cities',
                'category' => 'Events & launches', 'date' => '2026-08-02', 'author' => 'Hazra Newsroom',
                'img' => 'assets/showroom/area-05.webp', 'pos' => '50% 50%',
                'excerpt' => 'Free check-ups for existing owners.',
                'body' => '<p>Free check-ups for existing owners. <a href="service-support.html#request">Book a service</a> or ask your showroom about the next camp.</p>',
                'pending' => 'Camp cities and dates',
            ],
        ];
    }
}
