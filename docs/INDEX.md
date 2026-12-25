# Docs index

Find the step here first, then `grep -n '^## ' <file>` and read only that section.
No line numbers on purpose (they go stale). Keep this file updated when a doc gains a new topic.

## Steps (`docs/implementation/`)

| Step | File | Size | Covers | Key code |
|---|---|---|---|---|
| 01 | 01-requirements.md | 4K | Dev software, test devices, accounts/keys (no Android Maps key, no FCM, no Turnstile in v1), hosting checklist | — |
| 02 | 02-laravel-setup.md | 7K | Laravel project, MySQL, subdomain routing, Sanctum, Filament install, local domains | `routes/*`, `bootstrap/app.php` |
| 03 | 03-database.md | 25K | ALL core tables + models + seed | tables: employees, locations, stops, daily_summaries, attendances, customers, customer_contacts, products, product_categories, visits, visit_items, visit_photos, store_reviews, alerts (enquiries + website product columns → Step 16) |
| 04 | 04-api-auth.md | 18K | App login, tokens, server tracking settings, JSON errors, rate limit, token revoke, app-version (426) / password / consent middleware, privacy notice | `POST /login`, `GET /me`, `POST /consent`, `/privacy`, AuthController |
| 05 | 05-location-upload.md | 15K | Batch GPS upload contract + server rules, alert helper | `POST /locations/batch`, LocationController |
| 06 | 06-distance-stops-summary.md | 29K | Distance/stop algorithm, daily summary cron, geocoding, tuning | DayAnalyzer, SummarizeTracking, GeocodeStops |
| 07 | 07-roles-and-staff.md | 31K | Staff vs employees, spatie roles + Shield, first admin, forced password change, staff/employee admin pages | `PUT /password`, CreateAdmin, RoleSeeder, ForcePasswordChange; alters users, employees |
| 08 | 08-visit-reports.md | 54K | Visit report rules, option lists, visit/customer/product API, offline rules. QR store review deferred to 16 | `POST /visits`, `GET /customers/sync`, `GET /customers/{id}`, `GET /products` |
| 09 | 09-android-setup-tracking.md | 78K | Android project, manifest, DI container, Retrofit, DataStore session, trusted time, Room queue, point filter, activity recognition, foreground service, upload worker, boot, permissions, screens | TrackingService, PointFilter, UploadWorker, TimeKeeper, BootReceiver |
| 10 | 10-android-visit-reports.md | 69K | App visit flow: catalog cache, draft, location/time capture, photos, screens, upload | VisitDraft, Catalog, StoreDao, ProductDao |
| 11 | 11-attendance.md | 110K | Check-in/out (server + app), selfie, day summary, holidays (leave = per-employee holiday), midnight auto check-out, admin pages, duty window | `POST /attendance`, AttendanceController, HolidayResource (list, no month grid), WorkCalendar; table holidays; alters attendances |
| 12 | 12-alerts.md | 48K | Alert catalogue, raise/resolve/notify, heartbeat + last contact, time-based checks, admin, app side | `POST /heartbeat`, AlertNotifier, CheckAlerts; alters alerts, employees |
| 13 | 13-admin-pwa.md | 11K | Admin PWA: icons, manifest, service worker, offline page | — |
| 14 | 14-admin-live-map.md | 68K | Live map page (server + browser JS), live status, Google Maps key optional, daily summary admin page | LiveMap, LiveStatus, DailySummaryResource |
| 15 | 15-reports-export.md | 42K | Excel exports (OpenSpout; built in Blade: `Admin\ExportController` reuses page queries) + PDF via print CSS (no Dompdf): distance & time, attendance sheet, sales by employee/product | Export, AttendanceSheet, ProductSales |
| 16 | 16-website-enquiries.md | 6K | Website = `html/website/` copied into Blade unchanged (§16.0). Product page fields, storage idea, open questions; QR store review (from 08) + Turnstile | `resources/views/site/*`; 16b: tables enquiries, contact_messages, dealer_enquiries, service_requests, newsletter_subscribers; web-domain `POST /api/{enquiries,leads,contact,dealer-enquiries,service-requests,callbacks,newsletter}` (`Site\FormController`); 16c-1: tables showrooms, test_rides; `GET /api/showrooms`, `GET /api/showrooms/{code}/slots`, `POST /api/test-rides` (`Site\ShowroomController`); 16c-2: tables warranty_registrations, extended_warranties; `POST /api/otp/{send,verify}`, `/api/warranty/{registrations,extended,lookup}` (`Site\OtpController`, `Site\WarrantyController`, `App\Services\Otp`, `config/warranty.php`); 16c-3: tables job_applications, contest_entries; `POST /api/{applications,contest-entries}` |
| 18 | 18-admin-blade.md | 5K | Admin rebuilt in Blade from `html/admin/` (replaces Filament + Shield), Fortify login/2FA/reset/profile, layout, permissions, page map demo → step | `resources/views/admin/*`, Fortify |
| 18d | 18d-products.md | 6K | Products admin (plan gap): products list/view/form, categories, bulk actions, CSV import. Adds Product/ProductCategory perms + policies | `Admin/ProductController`, `ProductImportController`, `resources/views/admin/products/*` |
| 18e | 18e-settings.md | 3K | Settings admin (plan gap, build after 12): general/tracking/attendance/alerts/retention/privacy/email/security | `Admin/SettingsController`, `Setting` model, `resources/views/admin/settings.blade.php` |
| 18f | 18f-app-releases.md | 6K | App releases admin (plan gap, build after 18e, before 17 go-live): APK upload + pure-PHP inspect (AXML manifest, v2 signing cert), draft→live→archived, fixed download link, min version in settings, phones by version, optional CI upload | `Admin/AppReleaseController`, `ApkInspector`, `AppVersion::min()`; table app_releases |
| 18g | 18g-admin-row-actions-grid.md | 6K | Admin lists (plan gap): View/Edit/Delete row actions (`x-admin.row-actions`, policy-gated) + List/Grid toggle in `x-admin.table` (`?view=grid`, localStorage), CSS `.seg`/`.row-acts`/`.card-grid`; new destroy routes customers/staff/roles with guards. Decisions D1–D4 open. |
| 18h | 18h-admin-resources-editor.md | 8K | Admin polish (plan gap): grid default (`?view=table`), `.switch` fix + `.toggle-cell`, upload previews (`uploads.js`), Resources › Media (`media`, `site_images` slots `config/site_images.php` + `site_image()` helper, `media-picker.js`) + Brochures (`brochures`, many per product, `/brochures/{id}`, `products.brochure_path` dropped), rich editor (`editor.js` + `App\Support\RichText`, `job_openings.body`), dashboard fluid rows. |
| 17 | 17-deployment.md | 58K | Skeleton deploy after 04, credentials, server reqs + upload limits table (§17.3), go-live gates, first deploy, sideloaded APK release + forced update, GitHub Actions deploy/rollback, rclone backups, monitoring, security | — |
| 19 | 19-website-dynamic.md | 7K | Public website content from DB (plan gap): §19.1 featured hero turntable (done — image+accent hex per featured, `is_featured` drives it), §19.2 Tier A wiring (homepage/showroom/footer), §19.3 blog, §19.4 news (done), §19.5 career openings (done — `JobOpening`, DEPARTMENTS=DC keys, `#career-data`, admin Content › Careers), §19.6 SEO/sitemap (todo). Pattern: DB → view composer → inline JSON → existing page script; admin CRUD like 18d | `AppServiceProvider::mapToLineup`/`careerListing`, `site.*` composers; tables posts, news_articles, job_openings |

## Build order notes

- Order: 01 → 02 → 03 → 04 → (17.2–17.6 skeleton deploy) → 05 → 06 → 07 → 08 → 09 → 16 → 18 → 18d → 11 → 12 → 18e → 10 → 14 → 15 → 18f → 13 → 17 rest.
  (18d products and 18e settings are plan gaps found 2026-12-22: `html/admin/` pages no step owned. 18d needs nothing new; 18e builds after 12 so its tracking/attendance/alert options exist. 18f app releases = plan gap found 2026-12-23; after 18e, replaces 17 §17.8's scp upload.)
- UI (decided 2026-12-08): website and admin copy `html/website/` and `html/admin/` unchanged. Steps 11–15 docs describe Filament resources: keep their logic and tests, build the admin screens in Blade from the matching `html/admin/*.html` (page map: 18 §18.5).
- Why 11 and 12 before 10: attendance (duty window, breaks) controls tracking, and 11 §11.12 / 12 §12.10 change the step 9 app code. Building them before visits (10) avoids rework.
  - **Revised 2026-12-22:** only 11/12's *server + Blade admin* come before 10. Their **Android halves (11 §11.9–11.12, 12 app code) land with Step 10** — they need Step 10's `visit.capture`/`Fix`/`Photos` (camera + one-shot GPS + photo stamping), which don't exist earlier. Step 11 server+admin is built; see CLAUDE.md status.
- After the skeleton deploy, deploy after every finished step.
- Upload/PHP limits live only in 17 §17.3 limits table.

## Steps that change earlier steps' code

When building these, the earlier code must be edited too:
- 07 → alters `users`, `employees` (from 03)
- 10 §10.2 → server tweaks already folded into 03 and 08 docs
- 11 §11.12 → edits Step 9/10 Android code; alters `attendances`
- 12 §12.8 → small additions to earlier controllers; alters `alerts`, `employees`
- 14 §14.3 → reusable jump filter extracted from Step 6
- 18f → `EnsureAppVersion` + `/me` read min version from settings; rewrites 17 §17.8 release steps
- 18 → replaces the Filament admin pages from 07 and 08 (and removes Filament + Shield); rewrites their admin tests

## Topic → file (non-step docs)

| Need | File |
|---|---|
| Overall spec, stack, GPS filtering rules, costs, architecture, decisions 2026-12-05, data & privacy (DPDP) | `docs/PLAN.md` |
| Design intent | `docs/design/01-philosophy.md` |
| Colours, status colours, typography, spacing, layout (glass: not in v1) | `docs/design/02-foundations.md` |
| Map markers, routes, freshness, map states (admin PWA map; v1 scope at top) | `docs/design/03-map.md` |
| Buttons, cards, badges, sheets, chips, empty/error states | `docs/design/04-components.md` |
| Employee app screens (v1); manager screens archived | `docs/design/05-screens.md` |
| Compose theme wiring, insets, a11y (motion = Material defaults) | `docs/design/06-android-motion-a11y.md` |
| Do/don't rules + design tokens + Filament mapping (v1) — superseded for web UI by `html/` | `docs/design/07-rules-tokens.md` |
| Website / admin page designs (source of truth for web UI) | `html/website/`, `html/admin/` (`README.md`, `plan.html`) |
