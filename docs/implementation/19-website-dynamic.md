# 19 — Public website: dynamic content from the database

Make the public website (`html/website/` → `resources/views/site/*`) read its content from the
database instead of the design's hardcoded arrays, and give staff admin CRUD to manage it.

**Plan gap** (no step owned this). Build after the website steps (16/16a–c) and the products admin (18d).
All phases are listed here so the whole thing can be scoped and executed as one effort, one phase per
session (token budget — see root `CLAUDE.md`). Phase 19.1 is already built (this doc records it).

---

## 19.0 How the website gets data today

The design ships a **client-side data layer** `window.HZ` in `public/scripts/data.js`
(`HZ.MODELS / SHOWROOMS / NEWS / POSTS / POST_CATS / AUTHORS`, plus careers `JOBS` inline in
`public/scripts/pages/career.js`). Page scripts render from `HZ.*`. Only two areas are DB-driven:

- **Models page** — `View::composer('site.models')` → `AppServiceProvider::mapToLineup()` → inline
  `<script id="models-data">` JSON → `models.js` (`#models-data`, falls back to its built-in `DEMO`).
- **Showroom locator** — `GET /api/showrooms` JSON → `locator.js` (Step 16c, `Site\ShowroomController`).

**Approach for the rest: server-render each page's `HZ` slice from the DB as inline JSON**, the same
pattern as the models page. SEO-safe, no extra fetches (shared hosting), and the existing page scripts
keep working unchanged. `listing.js` already notes it: *"swap HZ.NEWS / HZ.POSTS for GET /api/news …"*.

Each **new content type** ships: `make:migration` + `make:model`, a seeder that migrates the design's
hardcoded content in (so nothing changes visually on day one), Blade admin list/form (mirroring **18d
products**), a `RoleSeeder` SUBJECTS entry + policy (**re-run RoleSeeder**), a view composer, and tests.

---

## 19.1 Featured hero turntable — DONE (this session)

The scooters page hero turntable now shows the **featured** products with each one's own photo and a
background wash in its stored accent hex.

- `AppServiceProvider::mapToLineup()` emits `'f' => true` on featured products; `'c'` = first colour hex.
- `public/scripts/models.js`: `HERO` = `MODELS.filter(m => m.f)` (falls back to all if none featured);
  `setHero()` sets `#bikeImg` `src`/`alt` from the model (was hardcoded `storm.png` and never updated);
  featured photos are preloaded.
- `resources/views/site/models.blade.php` + `html/website/models.html`: `#bikeImg` starts as a
  transparent placeholder with an `onerror` fallback to `assets/storm.png` (design parity kept — see
  `WebsiteTest::test_rendered_pages_match_the_design`).
- **Accent hex for Lima/Neon** (no colour photos): a single `colors` entry `{name, hex, image: main}`
  seeded, hex sampled from each main image's dominant hue then normalised to a vivid wash
  (Lima `#80CA21`, Neon `#CA5921`; Storm keeps its 5 photo swatches). `ProductSeeder` `hero_color`
  key drives it; applied to existing rows with an idempotent update (only when `colors` is empty).
- Which scooters appear is driven entirely by the **Featured** toggle on each product (`is_featured`).

Tests: `WebsiteFeaturedTest` (hero `f` flag, featured count, per-featured image + hex). Colour-less
example in `ProductApiTest` / `ProductSeederTest` moved from Neon → Thunder.

---

## 19.2 Phase A — company contact info from Settings — DONE

**Built (company info).** Footer (all 21 pages) + the Settings table now drive the public contact
details and social links, which were hardcoded (socials were literal `href="#"` placeholders).

- `config/company.php` gained `phone` (display string), `email`, `social.{instagram,youtube,facebook}`.
  Website defaults **equal the design values** (socials default `null`) so the design-parity test
  (`WebsiteTest::test_rendered_pages_match_the_design`) stays byte-identical — no `html/website/` edit.
- `partials/footer.blade.php` renders from `config('company.*')`: call/WhatsApp links use the phone's
  digits (`preg_replace('/\D/','',…)`), each empty social URL coalesces to `#`.
- `App\Support\Settings`: new **`website`** registry section (`company.phone` string, `company.email`
  email, three social URLs string). Saved rows override `config()` at boot — the footer is live-editable.
  Social defaults must stay `null` (not `''`) or an empty value ≠ default tries to persist `null`.
- `resources/views/admin/settings.blade.php`: a "Website" nav link + section card (bespoke `$text()`
  inputs, since `setting-rows` skips string/email types). Admin has no byte-parity test.
- Tests: `WebsiteTest::test_footer_shows_configured_company_contact` (config override → footer updates).

**Not done in this phase (deferred, with reasons — the rest of Tier A):**
- **Homepage `#lineup`** (`site.index`) uses a bespoke inline `models` array keyed on **price/EMI/rating**
  the catalogue doesn't store (no prices/SKUs — see [[scooter-catalogue-seed]]). Wiring it well needs
  pricing data first; revisit when prices land.
- **Site-wide `HZ.MODELS` override** for form model dropdowns is **unsafe**: `ev-details.js` reads rich
  `HZ.MODELS` + `HZ.MODEL_DETAIL` + `HZ.PACKS` fields the DB lacks, so a global override breaks it.
  Needs a page-scoped data shape, not a blanket swap.
- **Showroom page** (`site.showroom`) is a video-walkthrough experience, not a data list; the dealer
  **locator** is already DB-driven via `GET /api/showrooms` (Step 16c). Nothing to wire here now.
- **Contact page** (`site.contact`): also wired to `config('company.*')` (call/email/WhatsApp in the
  hero, the dept cards, the "Reach us" list and the WhatsApp card — all from config).

**Done when:** footer contact/socials come from Settings and update live; parity test still passes;
`php artisan test --filter="Website|AdminSettings"` green. ✓

## 19.3 Phase B — Blog → `posts` (+ `post_categories`, `authors`) — DONE

The public `/blog` + `/blog-single` pages render DB posts; staff manage them in the admin.

- **Tables** (`create_blog_tables`): `authors` (slug, name, role, color), `post_categories`
  (name, sort_order), `posts` (slug, title, category, author_id, excerpt, body, pending, link,
  image, image_pos, read_minutes, is_featured, status, published_at). Models `Author`,
  `PostCategory`, `Post` (`scopePublished()` = published & `published_at<=now`).
- **Seeder** `BlogSeeder` (in `DatabaseSeeder`): migrates `HZ.POSTS/POST_CATS/AUTHORS` from data.js.
- **Public**: `AppServiceProvider::blogListing()` composer on `site.blog` + `site.blog-single` emits
  `{items, cats, authors}` as inline `#listing-data` (same shape the scripts read); design `assets/*`
  images pass through, uploads resolve to `/storage`. `listing.js` + `article.js` now read
  `#listing-data` (fallback to `HZ.*`). Parity test strips `#listing-data`.
- **Admin** `Admin\PostController` (list + filters + stats, create/edit form with HTML body + cover
  upload + slug auto/unique + draft/publish + schedule + featured), routes, `posts/{index,form}` views,
  **Content › Blog** nav + `post` access module. `Post` in `RoleSeeder` SUBJECTS + `website_editor`
  matrix; `PostPolicy`. **Re-run RoleSeeder.**
- **Tests**: `WebsiteBlogTest` (published render, drafts/future hidden, single by slug, image resolve),
  `AdminPostsTest` (CRUD, unique slug, category validation, image delete, permission gates). ✓

**Done when:** `/blog` + `/blog-single` render from DB; drafts never public; admin manages posts; tests green. ✓

## 19.4 Phase C — News → `news_articles` (reuse Phase B pattern)

Fields from `HZ.NEWS`: `slug, title, category(Company announcements|Events & launches|Industry news),
published_at, author, image, image_pos, is_featured, excerpt, body(html), link, pending, status`.
Composers for `site.news` / `site.news-single`; admin `Admin\NewsController`; `RoleSeeder` `NewsArticle`
(+ policy, **re-run RoleSeeder**). Tests `WebsiteNewsTest`, `AdminNewsTest`.
**Done when:** `/news` + `/news-single` render from DB; admin manages articles; tests green.

## 19.5 Phase D — Career openings → `job_openings`

Fields from `JOBS` (in `career.js`): `slug, title, department, location, type, experience, summary,
responsibilities(json), requirements(json), is_open, sort_order`. Department→colour map stays in the
script (`DC`). Composer for `site.career` emits the openings list; move `JOBS` out of `career.js`.
Applications already POST to `JobApplication` (Step 16c-3) — unchanged.
Admin `Admin\JobOpeningController`; `RoleSeeder` `JobOpening` (+ policy, **re-run RoleSeeder**).
Tests `WebsiteCareersTest`, `AdminJobOpeningsTest`.
**Done when:** career page lists live openings; apply form still works; admin manages openings; tests green.

## 19.6 Phase E — SEO & polish

- Per-page `<meta>` / OpenGraph (title, excerpt, image) for blog/news single pages from the DB row.
- `status` + `published_at` gating verified across blog/news; scheduled-future posts stay hidden.
- Sitemap route built from published posts/news + static pages.
- Shrink/retire `public/scripts/data.js` as each `HZ.*` moves to the DB (keep only truly-static bits).

**Done when:** single pages carry correct meta/OG from the DB; sitemap lists published content; no page
still depends on a hardcoded `HZ.*` array that has a DB source.

---

## Cross-cutting rules

- **Design parity:** every markup change to a `site.*` Blade must be mirrored into `html/website/`
  (`WebsiteTest::test_rendered_pages_match_the_design`). JS DB-wiring may live only in `public/scripts/`
  (as `models.js` already does) since the parity test checks HTML, not scripts.
- **Render pattern:** DB → view composer → inline `<script type="application/json">` → existing page
  script. No client `fetch()` for public content.
- **HTML bodies** (blog/news) are stored sanitized and rendered raw, like the models page emits HTML specs.
- Each phase **re-runs RoleSeeder** (new SUBJECTS) and ships its "Tests" + "Done when".

## Execution order

19.1 ✓ → 19.2 (Tier A) → 19.3 (Blog, sets the pattern) → 19.4 (News) → 19.5 (Careers) → 19.6 (SEO).
