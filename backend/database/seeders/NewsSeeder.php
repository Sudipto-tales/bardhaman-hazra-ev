<?php

namespace Database\Seeders;

use App\Models\NewsArticle;
use Illuminate\Database\Seeder;

/**
 * Newsroom content: EV industry news, West Bengal / Bardhaman updates, policy and rider guides
 * (2026-12-27; replaces the Step 19.4 prototype copy). Figures are attributed to and linked to their
 * source in each body. Cover photos are freely licensed (Wikimedia Commons) and credited at
 * the end of each article. Idempotent: updateOrCreate by slug; the old prototype slugs are removed.
 */
class NewsSeeder extends Seeder
{
    /** Prototype articles from the design (HZ.NEWS) that this content replaces. */
    private const RETIRED = [
        'nja-7-launch', 'dealerships-400', 'battery-second-life', 'east-india-50-points',
        'charging-network-partner', 'reels-contest-winners', 'chalo-1000-v2-range-update', 'summer-service-camps',
    ];

    public function run(): void
    {
        NewsArticle::whereIn('slug', self::RETIRED)->delete();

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

    private static function src(string $url, string $label): string
    {
        return '<p><strong>Source:</strong> <a href="'.$url.'" target="_blank" rel="noopener">'.$label.'</a></p>';
    }

    private static function photo(string $credit): string
    {
        return '<p><em>Photo: '.$credit.', via Wikimedia Commons.</em></p>';
    }

    /** @return array<int, array<string, mixed>> */
    private function articles(): array
    {
        return [
            [
                'slug' => 'e-scooter-market-record-year', 'featured' => true,
                'title' => "India's electric scooter market heads towards a record year",
                'category' => 'Industry news', 'date' => '2026-12-24',
                'img' => 'assets/news/market.webp', 'pos' => '50% 60%',
                'excerpt' => 'Electric scooter wholesales reached about 1.4 million units in April–November 2026, up 94% year on year, putting the segment on course for a two-million-unit year in FY2027.',
                'body' => '<p>India\'s electric scooter segment is on track for its biggest year yet. Wholesales between April and November 2026 reached 13,99,727 units (about 1.4 million), a 94% jump over the 7,21,731 units sold in the same eight months a year earlier, according to Autocar India.</p>'
                    .'<p>At that pace the segment is expected to cross the two-million mark for the full financial year ending March 2027 — a first for electric scooters in India.</p>'
                    .'<h2 id="why">What is driving the growth</h2>'
                    .'<ul><li><strong>Running costs:</strong> charging at home costs a fraction of petrol for the same distance.</li><li><strong>More choice:</strong> buyers can now pick from a wide range of models, from low-speed city scooters to high-speed long-range ones.</li><li><strong>Better networks:</strong> more dealers, service points and public chargers outside the big metros.</li></ul>'
                    .'<h2 id="riders">What it means for riders</h2>'
                    .'<p>A bigger market brings more competition on price and features, better spare-parts availability and a growing pool of trained technicians. For buyers in smaller towns, it also means electric scooters are becoming an everyday choice rather than an experiment.</p>'
                    .self::src('https://www.autocarindia.com/industry/india-e-scooter-sales-set-to-cross-2-million-mark-in-fy2027-441664', 'Autocar India, “India e-scooter sales set to cross 2 million mark in FY2027” (24 December 2026)')
                    .self::photo('Ayshraj2T, CC0'),
            ],
            [
                'slug' => 'west-bengal-ev-two-wheeler-growth',
                'title' => 'West Bengal records strong growth in electric two-wheeler registrations',
                'category' => 'West Bengal', 'date' => '2026-12-18',
                'img' => 'assets/news/wb-growth.webp', 'pos' => '50% 55%',
                'excerpt' => 'Electric scooter and motorcycle registrations in West Bengal reached 39,596 in January–November 2026, 63% more than in the same months of 2025.',
                'body' => '<p>More riders in West Bengal are switching to electric. Registrations of electric scooters and motorcycles in the state reached 39,596 between January and November 2026, up 63% from 24,320 in the same period of 2025, according to figures compiled from the government\'s Vahan registration dashboard.</p>'
                    .'<p>Across all categories, West Bengal registered 1,49,206 electric vehicles in those eleven months — more than double the 70,007 recorded a year earlier. E-rickshaws still make up the largest share, at 80,769 units.</p>'
                    .'<h2 id="context">Why it matters</h2>'
                    .'<p>Electric two-wheelers are still a small share of all scooters and motorcycles sold in the state, but the gap is closing quickly. District towns such as Bardhaman, Durgapur and Asansol are seeing more showrooms, service points and public chargers, which removes two of the biggest worries for first-time buyers: range and after-sales support.</p>'
                    .'<div class="fact"><p><strong>Note:</strong> registration counts are taken from the Vahan dashboard and can be revised as late registrations are added.</p></div>'
                    .self::src('https://solentra.in/ev-sales/west-bengal.html', 'Solentra, West Bengal EV sales 2026 (Vahan data, counted 8 December 2026)')
                    .self::photo('Vyacheslav Argenberg, CC BY 4.0'),
            ],
            [
                'slug' => 'west-bengal-ev-charging-network',
                'title' => 'West Bengal strengthens its public EV charging network',
                'category' => 'West Bengal', 'date' => '2026-07-28',
                'img' => 'assets/news/charging-wb.webp', 'pos' => '50% 45%',
                'excerpt' => 'Government figures put the number of sanctioned public charging stations in West Bengal at 482, with 463 operational — including 28 in Purba Bardhaman and 42 in Paschim Bardhaman.',
                'body' => '<p>West Bengal had 482 sanctioned public EV charging stations, of which 463 were operational as of 1 July 2026, according to figures released by the Government of India through the Press Information Bureau.</p>'
                    .'<p>The two Bardhaman districts account for a notable share: Purba Bardhaman had 28 operational stations and Paschim Bardhaman, which includes Durgapur and Asansol, had 42.</p>'
                    .'<h2 id="scooters">What it means for scooter riders</h2>'
                    .'<p>Most electric scooter owners charge at home, overnight, from a normal wall socket. Public chargers matter most for longer trips and for riders without parking near a socket. Before relying on one, check the connector type, opening hours and live status in the operator\'s app — not every public station supports two-wheelers.</p>'
                    .self::src('https://www.pib.gov.in/PressReleasePage.aspx?PRID=2290690&lang=1&reg=22', 'Press Information Bureau, Government of India (28 July 2026)')
                    .self::photo('Gpkp, CC BY-SA 4.0'),
            ],
            [
                'slug' => 'bardhaman-ev-charging-guide',
                'title' => "Bardhaman's EV charging infrastructure: what riders should know",
                'category' => 'West Bengal', 'date' => '2026-12-26',
                'img' => 'assets/news/bardhaman-charging.webp', 'pos' => '50% 60%',
                'excerpt' => 'Public chargers are listed along NH-2 (Grand Trunk Road) and elsewhere in Bardhaman. Check connector type and live availability before you plan a stop.',
                'body' => '<p>Public charging in Bardhaman is growing, with several stations listed along NH-2 (the Grand Trunk Road) and around the town. One example is the station at Rudra Hyundai on NH-2 (Bardhaman 713102), listed on the Statiq network as open 24 hours with a 120 kW DC charger.</p>'
                    .'<p>That example also shows why planning matters: when we checked, the listing showed both of the station\'s CCS-2 connectors as faulted. Fast DC chargers like this are built mainly for cars, and most electric scooters cannot use them anyway.</p>'
                    .'<h2 id="checklist">Before you head to a public charger</h2>'
                    .'<ul><li>Check the <strong>connector type</strong> — many scooters charge only from their own portable charger and a 15 A socket.</li><li>Check <strong>live status</strong> in the operator\'s app; listings can be out of date.</li><li>Check <strong>opening hours</strong> and whether the site is inside private premises.</li><li>Carry your scooter\'s own charger, and ask your dealer which public points work with your model.</li></ul>'
                    .'<p>For daily riding, home charging remains the simplest and cheapest option. Public points are best treated as a back-up for longer trips.</p>'
                    .self::src('https://www.statiq.in/WB-%7C-Bardhaman-%7C-Rudra-Hyundai-ev-charging-station-id-12062', 'Statiq, WB | Bardhaman | Rudra Hyundai station listing')
                    .self::photo('Manukrishnan80, CC BY-SA 4.0 (illustrative: charging station in Kollam, Kerala)'),
            ],
            [
                'slug' => 'e-scooter-road-safety-rules-west-bengal',
                'title' => 'Road safety rules for electric scooters under discussion in West Bengal',
                'category' => 'West Bengal', 'date' => '2026-12-20',
                'img' => 'assets/news/safety.webp', 'pos' => '50% 40%',
                'excerpt' => 'Kolkata Police have asked the state transport department to frame rules for e-scooters similar to those for all bikes, as concerns grow over helmets and underage riding.',
                'body' => '<p>Kolkata Police have asked West Bengal\'s transport department to frame rules for electric scooters similar to those that apply to other two-wheelers, the Times of India has reported. The concerns centre on low-speed e-scooters, which are widely ridden without helmets and, in some cases, by riders who are under age.</p>'
                    .'<h2 id="low-speed">Why low-speed scooters are different</h2>'
                    .'<p>Under central rules, scooters with a top speed of up to 25 km/h and a motor of up to 250 W are not treated as motor vehicles. They need no registration or driving licence, which has made them popular with students and short-distance commuters — but it also leaves gaps in how traffic rules are enforced.</p>'
                    .'<h2 id="riders">What riders should do today</h2>'
                    .'<ul><li>Wear a certified helmet on every ride, whatever the scooter\'s speed class.</li><li>Do not let children ride high-speed models; these need registration, insurance and a licence.</li><li>Follow lane discipline and signals as you would on any two-wheeler.</li></ul>'
                    .'<p>Any new state rules would apply to all brands. We will update this story when the transport department responds.</p>'
                    .self::src('https://timesofindia.indiatimes.com/city/kolkata/frame-rules-for-e-scooters-similar-to-all-bikes-police-to-transport-department/articleshow/136993091.cms', 'Times of India, “Frame rules for e-scooters similar to all bikes: Police to transport department”')
                    .self::photo('Indrajit Das, CC BY-SA 3.0'),
            ],
            [
                'slug' => 'pm-e-drive-explained',
                'title' => 'PM E-DRIVE explained: how the electric two-wheeler incentive works',
                'category' => 'Government & policy', 'date' => '2026-12-22',
                'img' => 'assets/news/pm-edrive.webp', 'pos' => '50% 55%',
                'excerpt' => 'The central PM E-DRIVE scheme reduces the price of eligible electric two-wheelers at the time of purchase. Here is how it works and what to check before you buy.',
                'body' => '<p>PM E-DRIVE is the Government of India\'s programme, run by the Ministry of Heavy Industries, to support the switch to electric vehicles. For electric two-wheelers it offers a demand incentive that lowers the price the buyer pays.</p>'
                    .'<h2 id="how">How it works</h2>'
                    .'<ul><li>The incentive is linked to the scooter\'s battery capacity, with a cap per vehicle.</li><li>It applies only to <strong>eligible models</strong> from manufacturers registered under the scheme.</li><li>The discount is given at the dealership, using an e-voucher generated with the buyer\'s Aadhaar verification.</li><li>The amount depends on the <strong>date of purchase</strong>, as rates and the overall allocation change over the scheme\'s life.</li></ul>'
                    .'<h2 id="check">Before you buy</h2>'
                    .'<p>Ask the dealer whether the model you want is eligible, what incentive applies on the day you buy, and whether it is already included in the quoted price. Low-speed scooters that do not need registration are generally not covered.</p>'
                    .'<div class="fact"><p>The official scheme booklet lists the current rates, eligibility conditions and the number of vehicles covered. Rules change, so always check the latest version.</p></div>'
                    .self::src('https://heavyindustries.gov.in/sites/default/files/2026-09/pm_e-drive_booklet_compressed.pdf', 'Ministry of Heavy Industries, PM E-DRIVE scheme booklet (PDF)')
                    .self::photo('Gpkp, CC BY-SA 4.0'),
            ],
            [
                'slug' => 'west-bengal-e-scooter-manufacturing',
                'title' => 'West Bengal moves towards more electric scooter manufacturing',
                'category' => 'Industry news', 'date' => '2026-07-29',
                'img' => 'assets/news/manufacturing.webp', 'pos' => '50% 50%',
                'excerpt' => 'Kolkata-based Mercstone EV and Thailand-based Assara Electric have announced a phased ₹250 crore investment to manufacture electric scooters in West Bengal.',
                'body' => '<p>Kolkata-based Mercstone International (Mercstone EV) and Thailand-based Assara Electric Company have launched an electric scooter in West Bengal and announced a phased investment of ₹250 crore to manufacture electric scooters in the state, The Week reported. The launch took place in Kolkata.</p>'
                    .'<p>The companies put the expected price of the scooter between ₹50,000 and ₹60,000.</p>'
                    .'<h2 id="local">Why local manufacturing matters</h2>'
                    .'<p>Building scooters closer to where they are sold can shorten supply chains, make spare parts easier to find and create local jobs in assembly, testing and service. It also signals growing confidence in demand from eastern India, which has trailed the south and west in EV adoption.</p>'
                    .self::src('https://www.theweek.in/news/biz-tech/2026/07/29/mercstone-ev-and-assara-electric-launch-electric-scooter-in-west-bengal-marking-major-foreign-investment.html', 'The Week, “Mercstone EV and Assara Electric launch electric scooter in West Bengal” (29 July 2026)')
                    .self::photo('Jinoy Tom Jacob, CC BY-SA 4.0 (illustrative: scooter assembly line)'),
            ],
            [
                'slug' => 'battery-technology-e-scooter-adoption',
                'title' => 'Battery technology becomes the deciding factor in electric scooter adoption',
                'category' => 'Industry news', 'date' => '2026-12-03',
                'img' => 'assets/news/battery.webp', 'pos' => '50% 50%',
                'excerpt' => 'As electric two-wheelers go mainstream, battery safety, durability and domestic supply chains are becoming the issues that matter most — and experts say gaps remain.',
                'body' => '<p>Electric two-wheelers are moving into the mainstream in India, but industry experts quoted by ET Auto say gaps in the supply chain persist — above all in battery cells, most of which are still imported.</p>'
                    .'<h2 id="safety">Safety first</h2>'
                    .'<p>After a series of battery fires in 2022, India tightened its battery safety standard for electric vehicles (AIS-156), with stricter requirements for cell protection, thermal behaviour and the battery management system. Buyers now look as closely at a battery\'s safety record and warranty as at its range.</p>'
                    .'<h2 id="durability">Durability and chemistry</h2>'
                    .'<ul><li><strong>Lithium-ion</strong> packs are lighter and last more charge cycles; LFP (lithium iron phosphate) chemistry is gaining ground for its thermal stability.</li><li><strong>Lead-acid</strong> batteries cost less up front but are heavier and need replacing sooner.</li><li>A good <strong>battery warranty</strong> — and a dealer nearby to honour it — is often worth more than a few extra kilometres of range.</li></ul>'
                    .'<p>Local cell manufacturing, backed by the government\'s production-linked incentive scheme for advanced batteries, is expected to reduce import dependence over the next few years.</p>'
                    .self::src('https://auto.economictimes.indiatimes.com/news/industry/indias-e2w-market-moving-towards-mainstream-adoption-but-supply-chain-gaps-persist-say-experts/136383416', 'ET Auto, “India\'s e2W market moving towards mainstream adoption but supply chain gaps persist, say experts”')
                    .self::photo('Sevenethics, CC0'),
            ],
            [
                'slug' => 'e-scooters-daily-travel-bardhaman',
                'title' => 'Are electric scooters becoming the future of daily travel in Bardhaman?',
                'category' => 'Guides', 'date' => '2026-12-25',
                'img' => 'assets/news/commute-bardhaman.webp', 'pos' => '50% 60%',
                'excerpt' => 'Short trips, flat roads and rising fuel bills make Bardhaman a natural fit for electric scooters. A look at who is switching and what to consider.',
                'body' => '<p>Most daily trips in and around Bardhaman are short: home to college, the market, the station or the office, usually well under 30 km. That is exactly the kind of riding electric scooters do best.</p>'
                    .'<h2 id="fit">Why the town suits electric</h2>'
                    .'<ul><li><strong>Short, repeatable trips</strong> — a single overnight charge covers several days for many riders.</li><li><strong>Flat roads</strong> — less strain on the motor and battery than hilly routes.</li><li><strong>Home charging</strong> — most houses have a socket where a scooter can be parked overnight.</li><li><strong>Low running costs</strong> — electricity per kilometre costs far less than petrol.</li></ul>'
                    .'<h2 id="consider">What to consider</h2>'
                    .'<p>If you ride often to Durgapur, Kolkata or rural areas, pick a model with enough real-world range plus a margin, and check where service is available. Students and those without a licence should look at low-speed models, which need no registration — while still wearing a helmet.</p>'
                    .'<p>Across West Bengal, registrations of electric scooters and motorcycles rose 63% in January–November 2026 (<a href="news-single.html?slug=west-bengal-ev-two-wheeler-growth">read the story</a>). The trend is visible on Bardhaman\'s roads too.</p>'
                    .self::photo('Atishtiwari18, CC BY-SA 3.0'),
            ],
            [
                'slug' => 'e-scooter-monsoon-care',
                'title' => 'Electric scooters in the monsoon: battery care and safety tips',
                'category' => 'Guides', 'date' => '2026-12-10',
                'img' => 'assets/news/monsoon.webp', 'pos' => '50% 55%',
                'excerpt' => 'Electric scooters handle rain well, but standing water, wet charging and neglected brakes are another matter. A simple checklist for the wet season.',
                'body' => '<p>Electric scooters are built to handle rain, with sealed motors and weather-protected battery packs. A few habits will keep yours safe and reliable through the monsoon.</p>'
                    .'<h2 id="riding">Riding</h2>'
                    .'<ul><li>Avoid water deeper than the scooter\'s footboard; turn back rather than wade through.</li><li>Brake earlier and more gently — wet roads and painted markings are slippery.</li><li>Use the lower riding mode for smoother power on wet surfaces.</li></ul>'
                    .'<h2 id="charging">Charging</h2>'
                    .'<ul><li>Charge only under cover, never in the rain or on a wet floor.</li><li>Make sure the charging port and plug are dry before connecting.</li><li>Use a properly earthed socket, and do not use extension boards.</li></ul>'
                    .'<h2 id="care">Care</h2>'
                    .'<ul><li>Wipe the scooter down after heavy rain and keep it parked under cover.</li><li>Check tyre tread and brakes before the season starts.</li><li>If the scooter has been through deep water, do not charge it — get it checked at an authorised service centre first.</li></ul>'
                    .self::photo('melgupta, CC BY-SA 2.0'),
            ],
        ];
    }
}
