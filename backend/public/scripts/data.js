/* data.js — site content in the shape a CMS / API will return.
   MODELS: copied from scripts/models.js (prototype figures — confirm before launch).
   SHOWROOMS: copied from dealer-locator.html (prototype dealer list — confirm before launch) + head office (contact.html) + flagship showroom with real hours (showroom.html).
     schedule: {weekday 0=Sun: [open, close]} drives test-ride slots; absent → default slots, labelled as such.
     hours:null = not published yet; the UI says "call to confirm" instead of inventing hours.
     lat/lng for Bardhaman HQ is approximate (town centre) — replace with the exact pin.
   NEWS / POSTS: headlines from index.html + articles from the earlier news/blog pages.
     body: HTML string; h2 inside body builds the table of contents. */
var HZ = window.HZ = window.HZ || {};
HZ.MODELS = [{"id":"matic-s1","name":"Matic S1","tag":"Bestseller","top":55,"img":"assets/dynamo-hero.webp","pos":"50% 48%","color":"#7b2ff7","from":61062,"range":120,"packs":["Graphene","Lithium-ion"]},
 {"id":"matic-pro","name":"Matic Pro","tag":"Top range","top":65,"img":"assets/dynamo-hero-night.webp","pos":"50% 48%","color":"#3a1a6b","from":79400,"range":200,"packs":["Lithium-ion"]},
 {"id":"matic-zip","name":"Matic Zip","tag":"New","top":25,"img":"assets/dynamo-hero.webp","pos":"50% 48%","color":"#f0532b","from":38500,"range":85,"packs":["Lithium-ion"]},
 {"id":"matic-eco","name":"Matic Eco","tag":"Value","top":50,"img":"assets/dynamo-hero.webp","pos":"50% 48%","color":"#f0532b","from":54900,"range":110,"packs":["Graphene","Lithium-ion"]},
 {"id":"matic-mini","name":"Matic Mini","tag":"Under ₹40k","top":25,"img":"assets/dynamo-hero-night.webp","pos":"50% 48%","color":"#12a5e0","from":36900,"range":80,"packs":["Graphene","Lithium-ion"]},
 {"id":"matic-city","name":"Matic City","tag":"Commuter","top":45,"img":"assets/dynamo-hero-night.webp","pos":"50% 48%","color":"#a41fbf","from":49750,"range":95,"packs":["Graphene","Lithium-ion"]},
 {"id":"matic-go","name":"Matic Go","tag":"Lowest price","top":25,"img":"assets/dynamo-hero.webp","pos":"50% 48%","color":"#f7941d","from":34990,"range":95,"packs":["Graphene","Lithium-ion"]},
 {"id":"matic-lite","name":"Matic Lite","tag":"No licence","top":25,"img":"assets/dynamo-hero.webp","pos":"50% 48%","color":"#f7941d","from":42400,"range":85,"packs":["Graphene","Lithium-ion"]},
 {"id":"matic-cargo","name":"Matic Cargo","tag":"Workhorse","top":50,"img":"assets/dynamo-hero-night.webp","pos":"50% 48%","color":"#15110e","from":84500,"range":130,"packs":["Lithium-ion"]},
 {"id":"matic-x","name":"Matic X","tag":"Flagship","top":70,"img":"assets/storm.webp","pos":"50% 50%","color":"#12a5e0","from":104900,"range":180,"packs":["Lithium-ion"]}];
/* Live catalogue: the server renders #catalog-data (partials/api, AppServiceProvider::mapToCatalog) on every page
   that loads this file, and it replaces the prototype list above. Shape: {id, name, tag, cat, desc, img, imgs, pos, color,
   range, chg, warr, load, volt, packs:['li','gr'], sw:[[hex,name,img]], specs:{label:value}} — no prices/top speed.
   HZ.LIVE = true when it did. Without it (html/website standalone) the prototype list stays. */
(() => { try { const c = JSON.parse(document.getElementById('catalog-data')?.textContent || 'null');
  if (Array.isArray(c) && c.length) { HZ.MODELS = c; HZ.LIVE = true; } } catch (e) {} })();
HZ.SHOWROOMS = [{"id":"ghz","name":"Hazra Flagship Showroom, Ghaziabad","type":"showroom","city":"Ghaziabad","state":"Uttar Pradesh","address":"Sahibabad Industrial Area, Ghaziabad, Uttar Pradesh 201010","pin":"201010","phone":"+91 98290 16542","lat":28.6731,"lng":77.3533,"hours":"Mon–Sat 10:00–20:00 · Sun 11:00–18:00","schedule":{"0":["11:00","18:00"],"1":["10:00","20:00"],"2":["10:00","20:00"],"3":["10:00","20:00"],"4":["10:00","20:00"],"5":["10:00","20:00"],"6":["10:00","20:00"]}},
 {"id":"hq","name":"Hazra Head Office & Showroom","type":"showroom","city":"Bardhaman","state":"West Bengal","address":"Gopalnagar Ave, Ichlabad, Bardhaman, Gopalnagar P, West Bengal 713103","pin":"713103","phone":"+91 98290 16542","lat":23.2324,"lng":87.8615,"hours":null,"maps":"https://maps.app.goo.gl/aJhPtyoZv4mcpLZKA"},
 {"id":"d1","name":"Hazra Delhi NCR","type":"showroom","city":"New Delhi","state":"Delhi","address":"Connaught Place, New Delhi 110001","pin":"110001","phone":"+91 98290 16542","lat":28.6315,"lng":77.2167,"hours":null},
 {"id":"d2","name":"Hazra Gurgaon","type":"showroom","city":"Gurugram","state":"Haryana","address":"Sector 29, Gurugram 122001","pin":"122001","phone":"+91 98123 45678","lat":28.4595,"lng":77.0266,"hours":null},
 {"id":"d3","name":"Hazra Noida","type":"service","city":"Noida","state":"Uttar Pradesh","address":"Sector 18, Noida 201301","pin":"201301","phone":"+91 98765 43210","lat":28.57,"lng":77.32,"hours":null},
 {"id":"d4","name":"Hazra Mumbai Central","type":"showroom","city":"Mumbai","state":"Maharashtra","address":"Lower Parel, Mumbai 400013","pin":"400013","phone":"+91 90012 34567","lat":18.994,"lng":72.825,"hours":null},
 {"id":"d5","name":"Hazra Thane","type":"service","city":"Thane","state":"Maharashtra","address":"Ghodbunder Road, Thane 400607","pin":"400607","phone":"+91 91234 56789","lat":19.2183,"lng":72.9781,"hours":null},
 {"id":"d6","name":"Hazra Pune","type":"showroom","city":"Pune","state":"Maharashtra","address":"Hinjewadi Phase 1, Pune 411057","pin":"411057","phone":"+91 78901 23456","lat":18.5912,"lng":73.7389,"hours":null},
 {"id":"d7","name":"Hazra Bangalore","type":"showroom","city":"Bengaluru","state":"Karnataka","address":"Whitefield, Bengaluru 560066","pin":"560066","phone":"+91 80123 45678","lat":12.9698,"lng":77.75,"hours":null},
 {"id":"d8","name":"Hazra Electronic City","type":"service","city":"Bengaluru","state":"Karnataka","address":"Electronic City Phase 2, Bengaluru 560100","pin":"560100","phone":"+91 87654 32109","lat":12.8399,"lng":77.677,"hours":null},
 {"id":"d9","name":"Hazra Jaipur","type":"showroom","city":"Jaipur","state":"Rajasthan","address":"C-Scheme, Jaipur 302001","pin":"302001","phone":"+91 56789 01234","lat":26.9124,"lng":75.7873,"hours":null},
 {"id":"d10","name":"Hazra Kolkata","type":"showroom","city":"Kolkata","state":"West Bengal","address":"Salt Lake Sector V, Kolkata 700091","pin":"700091","phone":"+91 67890 12345","lat":22.5726,"lng":88.3639,"hours":null},
 {"id":"d11","name":"Hazra Hyderabad","type":"showroom","city":"Hyderabad","state":"Telangana","address":"Hitech City, Hyderabad 500081","pin":"500081","phone":"+91 99887 76655","lat":17.4435,"lng":78.3772,"hours":null},
 {"id":"d12","name":"Hazra Ahmedabad","type":"service","city":"Ahmedabad","state":"Gujarat","address":"SG Highway, Ahmedabad 380054","pin":"380054","phone":"+91 88776 65544","lat":23.0225,"lng":72.5714,"hours":null},
 {"id":"d13","name":"Hazra Chandigarh","type":"showroom","city":"Chandigarh","state":"Chandigarh","address":"Sector 17, Chandigarh 160017","pin":"160017","phone":"+91 77665 54433","lat":30.7415,"lng":76.7681,"hours":null},
 {"id":"d14","name":"Hazra Lucknow","type":"service","city":"Lucknow","state":"Uttar Pradesh","address":"Hazratganj, Lucknow 226001","pin":"226001","phone":"+91 66554 43322","lat":26.8467,"lng":80.9462,"hours":null},
 {"id":"d15","name":"Hazra Indore","type":"showroom","city":"Indore","state":"Madhya Pradesh","address":"Vijay Nagar, Indore 452010","pin":"452010","phone":"+91 55443 32211","lat":22.7196,"lng":75.8577,"hours":null}];

/* ── WARRANTY (from the earlier warranty-free / warranty-paid pages) ──
   years: standard cover from purchase date. free: free extended years (needs registration on purchase day).
   paid: max extra years purchasable. Prices in INR. */
HZ.WARRANTY = {
  components: [
    { k: 'Chassis',          std: 1, free: 1, paid: 2 },
    { k: 'Motor',            std: 1, free: 1, paid: 2 },
    { k: 'Controller',       std: 1, free: 1, paid: 2 },
    { k: 'Lithium battery',  std: 3, free: 0, paid: 0 },
    { k: 'Graphene battery', std: 1, free: 0, paid: 0 },
    { k: 'Charger',          std: 1, free: 0, paid: 0 },
    { k: 'Tyres',            std: 1, free: 0, paid: 0 }
  ],
  plans: [ { id: 'basic', name: 'Basic', years: 1, price: 2000 }, { id: 'premium', name: 'Premium', years: 2, price: 3500 } ],
  paidWindowMonths: 3
};

/* ── NEWS ── category ∈ Company announcements | Events & launches | Industry news */
HZ.NEWS = [
 { slug: 'nja-7-launch', title: 'NJA ~ 7 arrives with a 72V platform', category: 'Events & launches', date: '2026-11-12', author: 'Hazra Newsroom', img: 'assets/storm.webp', pos: '50% 50%', featured: true,
   excerpt: 'Our quickest scooter yet, with a new controller and projector lighting.', link: 'models.html',
   body: '<p>Our quickest scooter yet, with a new controller and projector lighting. See the full specification on the <a href="models.html">NJA ~ 7 page</a>.</p>', pending: 'Full launch press release' },
 { slug: 'dealerships-400', title: '400 dealerships and counting', category: 'Company announcements', date: '2026-10-20', author: 'Hazra Newsroom', img: 'assets/dynamo-hero.webp', pos: '50% 48%',
   excerpt: 'New showrooms across Bihar, Odisha and Madhya Pradesh this quarter.', body: '<p>New showrooms across Bihar, Odisha and Madhya Pradesh this quarter. Find your nearest one on the <a href="showroom.html">showroom locator</a>.</p>', pending: 'Full announcement and city list' },
 { slug: 'battery-second-life', title: 'A second life for old packs', category: 'Company announcements', date: '2026-09-18', author: 'Hazra Newsroom', img: 'assets/dynamo-hero-night.webp', pos: '50% 48%',
   excerpt: 'Trade in a used battery and get credit toward a new Li‑ion pack.', body: '<p>Trade in a used battery and get credit toward a new Li‑ion pack. Ask at your nearest <a href="service-support.html">service centre</a> for details.</p>', pending: 'Programme terms and credit amounts' },
 { slug: 'east-india-50-points', title: 'Hazra opens 50 new dealership points across East India', category: 'Company announcements', date: '2026-09-02', author: 'Hazra Newsroom', img: 'assets/showroom/area-02.webp', pos: '50% 50%',
   excerpt: 'Expansion strengthens service coverage and brings electric two-wheelers closer to riders in West Bengal, Odisha, Bihar and the North-East.',
   body: `<p>Hazra Electrical Bike today announced the opening of 50 new dealership and service points across East India. The network expansion covers key cities and district towns in West Bengal, Odisha, Bihar, Jharkhand and selected locations in the North-East.</p>
<p>The move is part of a broader plan to make ownership of an electric two-wheeler as straightforward as owning a conventional scooter. Every new location will offer sales, test rides, battery care guidance and authorised service.</p>
<h2 id="why-east">Why East India, why now</h2>
<p>Demand for electric scooters in the region has grown steadily over the last two years. Riders cite rising fuel costs, shorter urban trips and improving charging options as the main reasons they are ready to switch. At the same time, many potential buyers still travel long distances to find a trusted showroom or service centre.</p>
<p>By placing dealership points closer to where people live and work, Hazra aims to remove that friction. The company will also run local rider clinics and battery education sessions at the new outlets.</p>
<h2 id="expect">What customers can expect</h2>
<ul><li>Full product range</li><li>On-site test rides and transparent pricing</li><li>Authorised warranty registration and service</li><li>Genuine spare parts and battery support</li></ul>
<p>Further details on exact city lists and opening dates will be published on the <a href="showroom.html">dealer locator</a> in the coming weeks. Existing customers in the region can use the nearest new point for service bookings once it goes live.</p>
<blockquote>Electric mobility only becomes real when the product, the service and the people are within reach. These 50 points are another step toward that everyday reality.</blockquote>` },
 { slug: 'charging-network-partner', title: 'Hazra partners with a regional charging network', category: 'Company announcements', date: '2026-08-28', author: 'Hazra Newsroom', img: 'assets/dynamo-hero.webp', pos: '50% 48%',
   excerpt: 'New public charging locations for riders.', body: '<p>New public charging locations for riders.</p>', pending: 'Partner name, locations and launch date' },
 { slug: 'reels-contest-winners', title: 'Reels contest winners announced', category: 'Events & launches', date: '2026-08-20', author: 'Hazra Newsroom', img: 'assets/dynamo-hero.webp', pos: '50% 48%',
   excerpt: 'Fifty riders, fifty cities — the best rides of the monsoon.', link: 'contest.html', body: '<p>Fifty riders, fifty cities — the best rides of the monsoon. See the <a href="contest.html">contest page</a>.</p>', pending: 'Winner list' },
 { slug: 'chalo-1000-v2-range-update', title: 'CHALO 1000 V2 range update announced', category: 'Events & launches', date: '2026-08-15', author: 'Hazra Newsroom', img: 'assets/dynamo-hero-night.webp', pos: '50% 48%',
   excerpt: 'Software and battery-management improvements.', link: 'ev-details.html', body: '<p>Software and battery-management improvements for CHALO 1000 V2 owners. Model details: <a href="ev-details.html">CHALO 1000 V2</a>.</p>', pending: 'Update notes and measured range figures' },
 { slug: 'summer-service-camps', title: 'Summer service camps across 12 cities', category: 'Events & launches', date: '2026-08-02', author: 'Hazra Newsroom', img: 'assets/showroom/area-05.webp', pos: '50% 50%',
   excerpt: 'Free check-ups for existing owners.', body: '<p>Free check-ups for existing owners. <a href="service-support.html#request">Book a service</a> or ask your showroom about the next camp.</p>', pending: 'Camp cities and dates' }
];

/* ── JOURNAL ── category ∈ HZ.POST_CATS */
HZ.POST_CATS = ['Electric Scooters', 'Battery & Charging', 'EV Technology', 'Buying Guides', 'Running Cost', 'Ownership', 'Design', 'News'];
HZ.AUTHORS = { editorial: { name: 'Hazra Editorial', role: 'Guides team', c: '#f0532b' }, priya: { name: 'Priya Sharma', role: 'Mobility Editor · Hazra Insights', c: '#7b2ff7' } };
HZ.POSTS = [
 { slug: 'battery-last-five-years', title: 'How to make your EV battery last five years or more', category: 'Battery & Charging', date: '2026-11-18', read: 6, author: 'editorial', img: 'assets/dynamo-hero-night.webp', pos: '50% 48%', featured: true,
   excerpt: 'Charging habits, heat and storage decide how long a pack lasts. Here is what actually helps.',
   body: `<p>A battery pack is the most valuable part of an electric scooter. How you charge, park and store it decides how much capacity it keeps over the years.</p>
<h2 id="charge">Charge in the middle</h2><p>Lithium-ion cells are least stressed between roughly 20% and 80%. Daily top-ups inside that band are kinder than running to empty and charging to full every time. Charge to 100% when you need the range for a long day.</p>
<h2 id="heat">Keep it cool</h2><p>Heat is the biggest enemy. Park in shade where you can, and let the pack cool for 20–30 minutes after a hard ride before plugging in. Avoid charging in direct sun.</p>
<h2 id="charger">Use the supplied charger</h2><p>Use the charger that came with your scooter or an authorised replacement. A mismatched charger can overcharge cells and voids battery cover under the <a href="warranty-policy.html">warranty policy</a>.</p>
<h2 id="storage">Storing for weeks</h2><p>Leaving the scooter for a while? Store it at around half charge in a dry place and top it up once a month.</p>
<div class="fact"><b>Good to know</b>Lithium battery packs carry a 3-year standard warranty. Register on the day of purchase to activate it.</div>` },
 { slug: 'graphene-vs-lithium', title: 'Graphene vs lithium‑ion: which pack is right for your commute?', category: 'Buying Guides', date: '2026-11-04', read: 8, author: 'editorial', img: 'assets/dynamo-hero.webp', pos: '50% 48%',
   excerpt: 'Price, weight, charge time and warranty compared, so you can pick for the riding you actually do.',
   body: `<p>Several Hazra models come with a choice of graphene or lithium-ion packs. Both get you to work; they differ in price, weight, charging time and cover.</p>
<h2 id="price">Price</h2><p>Graphene variants cost less up front. On models offered with both, the graphene version is the lower-priced option — compare them on the <a href="models.html">models page</a>.</p>
<h2 id="charging">Charging time</h2><p>Lithium-ion packs typically charge faster (about 4–5 hours) than graphene packs (about 6–8 hours) on the supplied charger.</p>
<h2 id="warranty">Warranty</h2><p>Lithium batteries carry 3 years of standard cover; graphene batteries carry 1 year. See the <a href="warranty-policy.html#table">component table</a>.</p>
<h2 id="pick">How to choose</h2><ul><li>Short, predictable daily trips and a tight budget: graphene.</li><li>Longer commutes, faster turnaround and longer battery cover: lithium-ion.</li></ul>` },
 { slug: 'charging-at-home', title: 'Charging at home: wiring, safety and what it really costs', category: 'Running Cost', date: '2026-10-22', read: 5, author: 'editorial', img: 'assets/storm.webp', pos: '50% 50%',
   excerpt: 'A normal household socket is enough. Here is how to do it safely and work out the cost per charge.',
   body: `<p>Most riders charge at home overnight. You do not need special equipment — but a few habits keep it safe.</p>
<h2 id="socket">The socket</h2><p>Use a dedicated, earthed 15A/16A socket in good condition. Avoid extension boards and multi-plugs, and keep the charger off the floor where water can collect.</p>
<h2 id="cost">Working out the cost</h2><p>Cost per full charge = pack capacity (kWh) × your electricity tariff (₹/kWh), plus a small allowance for charging losses. Your bill shows your tariff. Try the <a href="index.html#savings">savings calculator</a> for a monthly estimate.</p>
<h2 id="safety">Safety checklist</h2><ul><li>Charge in a ventilated space, not in a closed cupboard.</li><li>Unplug the charger from the wall first, then the scooter.</li><li>Stop using any cable that is cut, hot or discoloured, and contact service.</li></ul>` },
 { slug: 'licence-free-scooters', title: 'Licence‑free scooters: what the rules actually say', category: 'Buying Guides', date: '2026-10-09', read: 4, author: 'editorial', img: 'assets/dynamo-hero.webp', pos: '50% 48%',
   excerpt: 'Low-speed electric scooters are exempt from registration and a licence. Here is where the line is.',
   body: `<p>Under India's motor vehicle rules, low-speed electric two-wheelers — a top speed of up to 25 km/h and a motor of up to 250 W — are not treated as motor vehicles. They need no registration and no driving licence.</p>
<h2 id="who">Who they suit</h2><p>Students, short neighbourhood trips and riders without a licence. Several Hazra models are in this class — filter by top speed on the <a href="models.html">models page</a>.</p>
<h2 id="above">Above 25 km/h</h2><p>Faster scooters need registration, a number plate, insurance and a valid licence, just like a petrol scooter.</p>
<div class="fact"><b>Check locally</b>Rules can be updated. Confirm with your RTO or showroom before you buy.</div>` },
 { slug: 'future-urban-mobility', title: 'The future of urban mobility is electric', category: 'Electric Scooters', date: '2026-08-12', read: 8, author: 'priya', img: 'assets/showroom/area-01.webp', pos: '50% 50%',
   excerpt: 'Indian cities are shifting to lighter, smarter two-wheelers. Here is how the change is happening street by street.',
   body: `<p>From quiet morning rides to evening last-mile deliveries, electric two-wheelers are rewriting how Indian cities move. The shift is no longer theoretical — it is visible on every arterial road.</p>
<p>For years, the conversation around electric mobility in India stayed in policy papers and pilot projects. That has changed. Walk through any mid-sized city today and you will notice more silent scooters, more charging points tucked into shops, and more riders who no longer calculate petrol costs before every trip.</p>
<h2 id="why">Why the shift is accelerating</h2><p>Three forces are converging. Battery costs have fallen enough that a well-built electric scooter can compete on total cost of ownership for a typical urban rider. Cities are tightening emission norms. And riders have discovered that the daily experience — instant torque, no gear shifts and near-silent running — is simply better in stop-and-go traffic.</p>
<blockquote>The moment you stop thinking about fuel and start thinking about range, the whole relationship with the vehicle changes.</blockquote>
<h2 id="cities">City-level changes you can already see</h2><p>Charging hubs near offices and metro stations have become reliable enough that many commuters leave their petrol scooters at home. Smaller towns are following a different path: neighbourhood battery swapping and dealer networks that double as service points.</p>
<h2 id="riders">What riders actually want</h2><ul><li>Predictable range in real traffic, not just on paper</li><li>Service centres within a reasonable distance</li><li>Clear, honest total-cost comparisons with petrol</li><li>Design that feels premium without feeling fragile</li></ul>
<h2 id="ahead">Looking ahead</h2><p>The next few years will be less about proving electric works and more about making it the default. Better batteries, denser charging and smarter software will keep closing the remaining gaps. For cities, the prize is cleaner air and quieter streets. For riders, a simpler daily commute.</p>` },
 { slug: 'two-wheelers-electric-first', title: "Why India's two‑wheelers will go electric first", category: 'EV Technology', date: '2026-09-12', read: 9, author: 'editorial', img: 'assets/storm.webp', pos: '30% 50%',
   excerpt: 'Small packs, short trips and home charging make scooters the easiest vehicles to electrify.',
   body: `<p>Two-wheelers carry most of India's daily trips, and they are the easiest vehicles to electrify.</p><h2 id="packs">Small packs, big impact</h2><p>A scooter needs a pack a fraction of the size of a car's, so it is cheaper to build and quick to charge from an ordinary socket.</p><h2 id="trips">Short, predictable trips</h2><p>Most daily rides are short and repeat every day, so range can be planned with confidence.</p>`, pending: 'Remaining sections of the long-read' },
 { slug: 'monsoon-riding-tips', title: 'Five monsoon riding tips from our service team', category: 'Ownership', date: '2026-08-30', read: 5, author: 'editorial', img: 'assets/dynamo-hero.webp', pos: '50% 48%',
   excerpt: 'Puddles, braking and parking — simple habits that keep you and your scooter safe in the rain.',
   body: `<h2 id="water">1. Respect deep water</h2><p>Avoid riding through water deep enough to reach the floorboard or the motor hub. If you are unsure of the depth, go around.</p><h2 id="brakes">2. Brake early</h2><p>Wet roads double stopping distances. Brake gently and earlier, and avoid painted lines and metal covers.</p><h2 id="tyres">3. Check tyres</h2><p>Keep tyres at the recommended pressure and replace them when the tread is worn.</p><h2 id="charge">4. Dry before you charge</h2><p>Never charge with a wet charging port or wet hands. Let the scooter dry first.</p><h2 id="park">5. Park high</h2><p>Park on raised ground where water cannot pool around the scooter overnight, and book a <a href="service-support.html#request">pre-monsoon check-up</a>.</p>` },
 { slug: 'delivery-rider-log', title: "1,000 km in a week: a Kolkata delivery rider's log", category: 'Ownership', date: '2026-09-28', read: 7, author: 'editorial', img: 'assets/dynamo-hero-night.webp', pos: '50% 48%',
   excerpt: 'A week on the road with a working rider, told in their own words.', body: '', pending: 'Rider interview, photos and verified ride data' }
];

/* ── MODEL DETAIL (ev-details.html?model=<id>) — prototype figures, confirm before launch ──
   v:      battery variants, same as scripts/models.js. gr = graphene, li = lithium-ion. p = ex-showroom ₹, km = claimed range, kwh, pack.
   sw:     colours [hex, name, img?]. img = a photo of that colour (assets/products/<id>/<colour>.webp); absent → the model photo.
   motor:  [rated W, peak W]. torque Nm, load kg, brakes front/rear, wheel inch, boot L, kerb kg, ground mm, seat mm.
   lic:    false = low-speed model, no licence or registration needed. */
HZ.PACKS = { gr: { name: 'Graphene', charge: '6–8 h', cycles: '600+', warranty: 1, note: 'Lower price, tolerant of heat, heavier pack.' },
             li: { name: 'Lithium-ion', charge: '4–5 h', cycles: '1,500+', warranty: 3, note: 'Lighter, longer life, more range per charge.' } };
HZ.MODEL_DETAIL = {
 'matic-s1':   { line: 'The everyday all-rounder.', motor: [1200, 2000], torque: 95,  load: 150, brakes: ['Disc', 'Disc'], wheel: 12, boot: 24, kerb: 92,  ground: 165, seat: 780, lic: true,
   sw: [['#7b2ff7', 'Violet'], ['#12a5e0', 'Sky blue'], ['#f0532b', 'Flame red']],
   v: { gr: { p: 61062, km: 110, kwh: 2.2, pack: '60V 36Ah' }, li: { p: 72679, km: 120, kwh: 2.6, pack: '60V 42Ah' } } },
 'matic-pro':  { line: 'Range for the long way home.', motor: [1500, 2500], torque: 110, load: 160, brakes: ['Disc', 'Disc'], wheel: 12, boot: 28, kerb: 98,  ground: 170, seat: 790, lic: true,
   sw: [['#3a1a6b', 'Midnight indigo'], ['#f7941d', 'Sunset orange'], ['#a41fbf', 'Magenta']],
   v: { li: { p: 79400, km: 200, kwh: 3.2, pack: '72V 45Ah' } } },
 'matic-zip':  { line: 'Small, quick, licence-free.', motor: [250, 600], torque: 45, load: 130, brakes: ['Disc', 'Drum'], wheel: 10, boot: 18, kerb: 68, ground: 155, seat: 750, lic: false,
   sw: [['#f0532b', 'Flame red'], ['#efeaf8', 'Pearl white'], ['#15110e', 'Jet black']],
   v: { li: { p: 38500, km: 85, kwh: 2.0, pack: '60V 34Ah' } } },
 'matic-eco':  { line: 'Sensible, with a spark.', motor: [1000, 1800], torque: 85, load: 150, brakes: ['Disc', 'Drum'], wheel: 12, boot: 22, kerb: 88, ground: 160, seat: 770, lic: true,
   sw: [['#f0532b', 'Flame red'], ['#efeaf8', 'Pearl white'], ['#12a5e0', 'Sky blue']],
   v: { gr: { p: 54900, km: 100, kwh: 2.1, pack: '60V 35Ah' }, li: { p: 66300, km: 110, kwh: 2.4, pack: '60V 40Ah' } } },
 'matic-mini': { line: 'Easy first scooter.', motor: [250, 500], torque: 40, load: 120, brakes: ['Drum', 'Drum'], wheel: 10, boot: 16, kerb: 62, ground: 150, seat: 740, lic: false,
   sw: [['#12a5e0', 'Sky blue'], ['#f7941d', 'Sunset orange'], ['#efeaf8', 'Pearl white']],
   v: { gr: { p: 36900, km: 70, kwh: 1.7, pack: '48V 36Ah' }, li: { p: 41500, km: 80, kwh: 1.9, pack: '48V 40Ah' } } },
 'matic-city': { line: 'Tuned for stop-start traffic.', motor: [800, 1500], torque: 80, load: 150, brakes: ['Disc', 'Drum'], wheel: 10, boot: 22, kerb: 84, ground: 160, seat: 770, lic: true,
   sw: [['#a41fbf', 'Magenta'], ['#3a1a6b', 'Midnight indigo'], ['#7b2ff7', 'Violet']],
   v: { gr: { p: 49750, km: 90, kwh: 2.0, pack: '60V 32Ah' }, li: { p: 58900, km: 95, kwh: 2.2, pack: '60V 36Ah' } } },
 'matic-go':   { line: 'Go electric for less.', motor: [250, 500], torque: 40, load: 120, brakes: ['Drum', 'Drum'], wheel: 10, boot: 16, kerb: 64, ground: 150, seat: 740, lic: false,
   sw: [['#f7941d', 'Sunset orange'], ['#15110e', 'Jet black'], ['#12a5e0', 'Sky blue']],
   v: { gr: { p: 34990, km: 65, kwh: 1.6, pack: '48V 32Ah' }, li: { p: 39900, km: 95, kwh: 2.3, pack: '60V 38Ah' } } },
 'matic-lite': { line: 'No licence. No fuss.', motor: [250, 600], torque: 45, load: 130, brakes: ['Disc', 'Drum'], wheel: 10, boot: 20, kerb: 70, ground: 155, seat: 750, lic: false,
   sw: [['#f7941d', 'Sunset orange'], ['#efeaf8', 'Pearl white'], ['#f0532b', 'Flame red']],
   v: { gr: { p: 42400, km: 80, kwh: 1.9, pack: '48V 40Ah' }, li: { p: 51100, km: 85, kwh: 2.1, pack: '60V 35Ah' } } },
 'matic-cargo':{ line: 'Built to carry the day.', motor: [1200, 2200], torque: 120, load: 200, brakes: ['Disc', 'Disc'], wheel: 12, boot: 40, kerb: 110, ground: 170, seat: 800, lic: true,
   sw: [['#15110e', 'Jet black'], ['#efeaf8', 'Pearl white'], ['#f7941d', 'Sunset orange']],
   v: { li: { p: 84500, km: 130, kwh: 3.0, pack: '72V 42Ah' } } },
 'matic-x':    { line: 'Unleash the flagship.', motor: [2000, 3000], torque: 130, load: 160, brakes: ['Disc', 'Disc'], wheel: 12, boot: 26, kerb: 102, ground: 175, seat: 795, lic: true,
   sw: [['#efeaf8', 'Pearl white'], ['#3a1a6b', 'Midnight indigo'], ['#12a5e0', 'Sky blue']],
   v: { li: { p: 104900, km: 180, kwh: 3.0, pack: '72V 42Ah' } } }
};
