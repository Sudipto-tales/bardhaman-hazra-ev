# Public website audit — 2026-12-25

Scope: every page in `config/site.php` (`backend/resources/views/site/*`), its scripts (`backend/public/scripts/**`), the DB-wired parts (AppServiceProvider composers) and the local DB contents. Checked against the real catalogue (`docs/dynamo_scooters/Dynamo_Electric_Scooters_Data.md`, 17 models, seeded in `products`).

Legend: ✅ wired to DB · ⚠️ partly wired / wrong data · ❌ hardcoded prototype data · 🖼 image gap or wrong image

---

## 1. What is already DB-wired (works)

| Where | Source | Status |
|---|---|---|
| Home §02 "electric family" (6 cards) + §"one sheet" lineup | `site.index` composer → `#home-data` (products) | ✅ |
| Home §03 highlights cards | static, but real Dynamo figures + real photos | ✅ (static) |
| Scooters page: hero turntable, Featured strip, full grid | `site.models` composer → `$featured` + `#models-data` | ✅ |
| Blog list + article | `#listing-data` (posts/authors/categories tables) | ✅ (content is prototype, see §4) |
| News list + article | `#listing-data` (news_articles) | ⚠️ **table empty locally** — `NewsSeeder` never run → /news shows nothing. Run `php artisan db:seed --class=NewsSeeder` |
| Careers openings | `#career-data` (job_openings, 8 rows) | ✅ |
| Footer + Contact page phone/email/socials | `config('company.*')`, admin Settings | ✅ (socials still `#`) |
| Showroom locator search (`Locator.find`) | `GET /api/showrooms` (live mode) | ✅ wired — but the 17 DB rows are the prototype list (see §3) |
| Test-ride slots + booking | `/api/showrooms/{code}/slots`, `/api/test-rides` | ✅ |
| All forms (enquiry, contact, dealer, service, warranty, OTP, careers, contest entry) | `/api/*` on web domain | ✅ |

## 2. Critical breaks (wrong data actually reaches users / the DB)

> **Fixed 2026-12-25 (2.1–2.7, 2.9):** `#catalog-data` (partials/api, `AppServiceProvider::mapToCatalog`) replaces `HZ.MODELS` on every page that loads data.js; `ev-details.js` rebuilt on DB specs (backend copy only; html/website keeps the prototype); test-ride cards, our-story facts, home finder + ride form use the real catalogue. **Still open: 2.8 warranty figures (`HZ.WARRANTY`).**

`backend/public/scripts/data.js` still holds the **prototype "Matic" catalogue** (`HZ.MODELS`, 10 fake models with prices, top speeds, violet/indigo colours) and `HZ.MODEL_DETAIL` / `HZ.PACKS`. Everything below still reads it:

| # | Page / feature | Problem | Effect |
|---|---|---|---|
| 2.1 | **Scooter detail page** `ev-details` (`pages/ev-details.js`) | Looks up `?model=<slug>` in `HZ.MODELS`. Scooters page links send real slugs (`storm`, `lima`…) which don't exist there → falls back to **Matic S1** | Clicking "full specs" on ANY real scooter shows Matic S1 with fake ₹61,062 price, EMI, 55 km/h, violet colours. **Biggest issue on the site.** |
| 2.2 | Test ride model picker (`pages/test-ride.js` `#modelOpts`) | Options = 10 Matic models | Bookings saved with `model='matic-s1'`, `product_id=null` |
| 2.3 | Every `<select data-models>` (`site.js:210`) — service request, warranty registration, extended warranty, enquiries | Matic list | Requests stored against non-existent models, `product_id` null |
| 2.4 | Home "Ride it to work" form (`index.blade.php:1561`) | Hardcoded `<option>Matic S1…` (and the form is still fake — noted in CLAUDE.md 16c-1) | — |
| 2.5 | Home finder quiz §04 (`models=[…]` at `index.blade.php:1612`) | Matic array with ratings, prices, EMI | Recommends scooters that don't exist |
| 2.6 | Become-a-dealer "Models to sell" counter (`pages/dealer.js`) | `HZ.MODELS.length` = 10 | Real = 17 |
| 2.7 | Our Story speed chart (`pages/our-story.js`) | Matic top speeds | Fake figures |
| 2.8 | Warranty figures (`HZ.WARRANTY`, `warranty.js`) used on warranty-policy, registration, extended-warranty, service-support | Chassis/motor/controller **1 yr**, Li battery 3 yr, paid plans ₹2,000 / ₹3,500 | Dynamo publishes **vehicle 3 yr** (Storm/Thunder/Lima) or **2 yr** (most) / 1 yr (one model), **Li battery 2+1 yr**, lead-graphene 1 yr. Site contradicts the product data |
| 2.9 | `HZ.PACKS` (battery pack facts) | Graphene charge 6–8 h, Li warranty 3 yr | Dynamo: 4–5 h, Li 2+1 yr |

**Fix direction (one piece of work):** inject the catalogue on every page that loads `data.js` (a global composer emitting `#catalog-data`, or a small `GET /api/models`), make `HZ.MODELS` come from it, and rebuild `ev-details` on DB fields (specs JSON, colours, images). Delete `HZ.MODEL_DETAIL`. Warranty numbers → per-product specs + a Settings/config block for plans.

## 3. Hardcoded JS/HTML data that can be fed from the DB

| Data | Where now | DB option | Effort |
|---|---|---|---|
| Model list (all pickers, dealer count, story chart) | `data.js HZ.MODELS` | `products` (exists) | S — see §2 |
| Model detail page | `data.js HZ.MODEL_DETAIL/PACKS` + `ev-details.js` | `products.specs/colors/images` (exists) | M |
| Showroom dropdowns `select[data-centres]` | `data.js HZ.SHOWROOMS` (static) | `showrooms` table (exists; locator already uses it) | S |
| Showroom list itself | `showrooms` table = **prototype list** (Ghaziabad flagship, Delhi, Mumbai, Pune, Bangalore, Indore… 17 rows) | Replace with real outlets (Bardhaman hub + real dealers) — **need list from you** | data |
| Contact page map switcher | `pages/contact.js LOC` (HQ Bardhaman + Ghaziabad) | `showrooms` / company settings | S |
| WhatsApp/Call dock | `partials/dock.blade.php` hardcodes `+91 98290 16542` | `config('company.phone')` (footer already uses it) | XS |
| Become-a-dealer / CTA `tel:` links | hardcoded number in blade | same | XS |
| Contests | `pages/contest.js CONTESTS` (6 fake contests) | new `contests` table + admin (like news/jobs) | M |
| Home news strip `#news` (4 items) | inline `news=[…]` in index | `news_articles` (exists) | S |
| Home journal strip `#journal` (7 posts) | inline `posts=[…]` in index | `posts` (exists) | S |
| Home reviews (8, all name Matic models) | inline `reviews=[…]` | new `testimonials` table, or remove until real reviews | M / decision |
| Home FAQs (mention Matic S1/Pro/Lite) | inline `faqs=[…]` | new `faqs` table (also usable on contact/service) | M |
| Home comparison table (`cmpRows`: "400+ dealers", "Up to 5 yrs", ₹0.24/km) | inline | Settings block, or static after fixing numbers | S |
| Home seals (ARAI / ISO / "5 YR" / "26K+ riders · 18 states") — marked PROTOTYPE in code | inline `seals=[…]` | static after you confirm facts | decision |
| Home hero stat copy "400+ dealers across India" (`index:1039`, `1176`) | static | static after fact check | XS |
| Savings calculator petrol ₹105/L, ₹8/unit | inline defaults | Settings (optional) | XS |
| Extended-warranty plans + prices | `HZ.WARRANTY.plans` | Settings or `warranty_plans` | S |
| Service-support issue categories | `pages/service-support.js CATS` | fine as static | — |

## 4. Content that does not match Dynamo (text, numbers, colours)

**Model names "Matic …" still visible**
- `index.blade.php`: finder (1612–1620), reviews (1671–1678), FAQs (1696, 1698), ride form (1561).
- `models.blade.php:88` static hero label "Matic S1 · 01 / 10", `₹35k` / `₹61k` / `55 km/h` placeholders (JS overwrites, but visible before load and to crawlers).
- `showroom.blade.php:231–240`: "Matic S1", "Matic Pro" cards, `?q=matic%20s1` links, "From ₹35k", "400+ Dealers in India" (`:122`).
- `ev-details.blade.php:41` "Matic S1." heading.
- `app-download-page.blade.php:67` "Matic S1 × 2" mock order.
- `pages/warranty-policy.js` one Matic reference.

**News / blog seed content (now in DB)**
- News: "NJA ~ 7 arrives with a 72V platform", "CHALO 1000 V2 range update", "400 dealerships and counting", "50 new dealership points across East India", "charging network partner", "Summer service camps across 12 cities" — none are Dynamo/Hazra facts. Edit/delete in admin (Content › News).
- Blog posts are generic guides (fine), but covers are old `scutie_light` / `dark_scutie` / `storm.webp` images.

**Numbers with no source** (no prices/top speed/ratings exist in the catalogue — your earlier rule)
- Prices / EMI: ev-details, models static labels, showroom "From ₹35k", finder, `HZ.MODELS`.
- Top speed (km/h): models hero readout, finder, story chart, home dash "top N km/h" modes.
- Ratings (4.8 ★, review counts): finder, models.js DEMO.
- "400+ dealers", "26K+ riders", "18 states", "8+ cities live" (dealer page), "Up to 5 yrs warranty", "ISO 9001 Sahibabad line", "ARAI".
- Brand story: "Built a few hundred at a time", "Sahibabad assembly line", "Ghaziabad flagship showroom", "Our quickest scooter yet" — written as if Hazra **manufactures** the scooters. Dynamo builds them; Hazra is the Bardhaman dealer hub. **Needs your decision on brand voice** (Hazra-as-dealer vs Dynamo).

**Colours**
- Accent palette violet `#7b2ff7` / indigo `#3a1a6b` / magenta `#a41fbf` is used as *scooter colours* in `HZ.MODEL_DETAIL`, the home finder, models.js DEMO, showroom cards, contest. Real Dynamo colours: Storm Orange/Blue/White/Green/Grey; Thunder Grey/Sage Green/White Green/Beige/Silver; Lima Pink/Mint/White/Unicorn/Orange/Black; etc.
- Review text "Got the violet colour" — no Dynamo model is sold in violet.
- Card accents fall back to flame `#f0532b` for 14 of 17 models (no real hex). Fine, but can be improved by adding hex values to each model's colours.
- **Thunder colour photos already exist** (`assets/scooters/thunder/{grey,sage-green,white-green}.webp`) but Thunder has `colors = null` in the DB → no colour picker. Quick win: seed them like Storm.
- Only Storm (5) and Lima/Neon (1 each) have `colors` rows.

## 5. Images — wrong or placeholder

Old prototype scooter photos still in use: `scutie_light.webp`, `dark_scutie.webp`, `storm.webp`/`storm.png` (not a current Dynamo shot).

| Page | Spot | Current | Suggested replacement |
|---|---|---|---|
| All pages | `og:image` / twitter image | `scutie_light.webp` | `hero-trio.webp` or `dynamo-hero.webp` |
| Home | floating bike `#bfloat` (1015) | scutie_light | Storm cutout (`docs/dynamo_scooters/Storm/storm_orange.png`) |
| Home | §roads 3 photos (1245–1247) | scutie_light, dark_scutie, storm | lifestyle `shoot_s*.jpg` (scratchpad from last session), `lima_gallery*`, `thunder_gallery` |
| Home | §upclose hotspot photo (1267) | scutie_light (hotspot x/y tuned to it) | `hf_cockpit2.jpg` / Storm gallery — hotspots must be re-positioned |
| Home | final CTA `.fin__img` (1579) | storm.webp | AI pre-footer scene (planned) or `dynamo-hero-night.webp` |
| Home | news / journal strips | old images | come from DB once wired |
| Scooters | `preload storm.png` (27) | old | drop / point to first featured |
| Scooter detail | hero, colour gallery, battery bay, 3-photo gallery, final CTA (37, 95, 136, 163–167, 252) | all old photos + `.ph` "Colour photos" placeholder (82) | per-product `images` + `colors[].image` from DB |
| Showroom | 3 "offer" cards (232–240) | old | Storm / Lima / trio |
| Our Story | hero carousel, detail, gallery ×3, final (80, 100, 135–139, 156) | old | trio, Bardhaman showroom (`assets/showroom/area-*`), lifestyle shots |
| Become a dealer | bento card + road strip (60, 90), hero plate | old | `dealer-support.webp` (scratchpad), showroom photos |
| Warranty registration / Extended warranty | hero plate (44) | old | Storm gallery / Lima gallery |
| Career | hero figure (46) | storm.webp | showroom/team photo |
| Blog/News covers | DB `image` column | old | upload per article in admin |

## 6. Gaps where images (or content) can go

Explicit placeholders (`.ph` boxes) on the live site:
- **Our Story §06 Team** — 4 empty "Photo, name and role" boxes (`our-story:121–124`). Needs real team photos — or a `team_members` table + admin.
- **Our Story §03 Journey** — "Confirm milestone years and facts" (`:77`).
- **Our Story §04** — "Facility details" (`:98`) — good spot for a showroom/workshop photo.
- **Our Story §05** — "Measured impact" card placeholder (`:111`).
- **Scooter detail** — "Colour photos" placeholder (`ev-details:82`).
- **Service & support** — free-service schedule (`:88`) and RSA programme (`:161`).
- **Warranty policy** — pickup/towing/turnaround (`:122`).
- **Privacy policy / Terms** — legal text not supplied (`privacy:37`, `terms:37`).
- **Footer socials** — `#` links ("link to be added").

Image-friendly empty areas (no photo today, design has space): service-support hero plate, contact hero, test-ride hero, contest featured card, app-download page mock-ups (could use real app screenshots), blog/news cards with old covers.

Unused real assets ready to place: `dynamo-hero-night.webp` (only in one spot), Thunder colour shots, Storm gallery1/hero, Lima gallery1/2, Thunder gallery, XL/3X1 gallery, cockpit, storm-banner, lifestyle shoots s43–s73, dealer-support (last four sets are in an old session scratchpad — copy into `docs/dynamo_scooters/` before they get cleaned).

## 7. Suggested order

1. **Catalogue everywhere** (§2): DB-fed `HZ.MODELS`, rebuild ev-details on DB data, fix all model selects → fixes the worst user-facing and data-quality bugs.
2. Run `NewsSeeder`, then edit/delete the fake news items in admin; swap blog/news covers.
3. Wire home `#news` / `#journal` to the DB; showroom dropdowns + dock phone to DB/config.
4. Remove "Matic"/price/top-speed/rating text and violet colours (§4); seed Thunder colours.
5. Image swaps (§5) — mirror each in `html/website/` (parity test).
6. Content decisions from you (below), then contests / FAQs / testimonials / team tables if wanted.

## 8. Needs your input

- Brand voice: Hazra (dealer) vs Dynamo (maker) — affects Our Story, home seals, "built by us" copy.
- Real showroom/dealer list (replaces the 17 prototype rows).
- Real figures: dealer count, riders delivered, states, certifications, warranty plan prices.
- Real reviews (or remove the section), FAQs, contests, team photos, social links, legal text.
