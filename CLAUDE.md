# Tracker

Field-employee tracking: Kotlin Android app + Laravel backend (website, Blade admin, API) on shared hosting.
Full spec: `docs/PLAN.md`. Build steps: `docs/implementation/NN-*.md`. UI design: `docs/design/`; web UI = `html/website/` + `html/admin/` copied into Blade unchanged; app UI = `html/app/` (Compose theme + `ui/Common.kt` match it).

## Layout
- `backend/` Laravel: `tracker.test` (website), `admin.tracker.test` (Blade admin + Fortify), `api.tracker.test` (Sanctum API). Same `public/`, `Route::domain()`.
- `android/` Kotlin + Compose, package `com.tracker.field`, minSdk 26, Kotlin DSL + version catalog.
- `docs/` spec. Code is source of truth once a step is built.

## Fixed decisions
- DB stores UTC; display `Asia/Kolkata`.
- Shared hosting: no websockets, no long processes; background work = cron + `schedule:run`. Live map polls.
- Staff (`users`, web) and Field Employees (`employees`, app) are separate accounts. Roles: spatie/laravel-permission; permission names `<Action>:<Subject>` created in `RoleSeeder`.
- App works offline first: Room queue → WorkManager upload.
- No Android Studio: Android built from terminal (JDK 21 + cmdline-tools + `./gradlew`), phone via `adb`.

## Commands
- Backend tests: `cd backend && php artisan test --compact 2>&1 | tail -30`
- Android tests: `cd android && ./gradlew testDebugUnitTest -q 2>&1 | tail -30`

## Working rules (token budget)
- One step per session. Read ONLY the current step's doc, plus earlier code it touches.
- Find docs via `docs/INDEX.md` first (step → topics, tables, endpoints, classes, cross-step edits). Never search across all docs blindly.
- Don't read whole docs. Map sections first: `grep -n '^## ' docs/implementation/NN-*.md`, then Read with offset/limit.
  Steps 08, 09, 10, 11, 12, 14, 15, 17 are large (40–110 KB) — always read by section.
- Don't read other steps' docs; check the built code (`grep`) instead.
- Design: read `docs/design/` only for UI work. Once tokens exist in code (CSS vars / Compose theme), use those, not the docs.
- Generate boilerplate with `php artisan make:*` / Gradle, don't hand-write it.
- Pipe long output through `tail`/`grep`. Use `grep -n` before Read.
- Every step ships with its tests (doc's "Tests" section). Finish with the step's "Done when" checklist.
- No Playwright / browser automation / screenshot-driven checks, and no MCP browser tools. Test with Pest/PHPUnit feature tests (HTTP), JVM unit tests, and `curl`. UI looks are checked by the user manually.
- Don't loop on failures. Small, obvious fix (typo, import, one assertion) → just fix it. Anything big (same failure after 2 tries, design/schema/doc change, new dependency, multi-file rework, env/tooling problem) → STOP and show the user a short summary first: what failed, root cause, proposed fix, files touched. Wait for OK before starting.
- Don't open or read image files (screenshots, golden images) unless the user asks.

## Status
Each finished step adds one line: step number, date, one-line deviation from the doc (if any).
- [ ] 01 requirements
- [x] 02 Laravel setup — 2026-12-07. Laravel 13 + Filament 5. Git repo at project root. No HasApiTokens on User (employees only). Panel access for non-local envs left to 07.
- [x] 03 database — 2026-12-07. As doc; added DatabaseSchemaTest (doc had no Tests section).
- [x] 04 API auth — 2026-12-07. Fixed doc test typo (B phone → 9000000002); added phone-limit + no-Accept 401 tests; `redirectGuestsTo` null on api domain (was 500).
- [x] 05 location upload — 2026-12-07. As doc; added heartbeat-accuracy test.
- [x] 06 distance/stops/summary — 2026-12-07. Test fix: visit times passed to `Visit::create` need `->utc()` (Eloquent stores wall-clock, no tz convert). Geocode not run live.
- [x] 07 roles & staff — 2026-12-07. Shield 4.3 (perms `Update:Employee`, only Employee/User/Role exist yet → other roles get perms as later resources land; re-run RoleSeeder). ForcePasswordChange defers to 2FA setup (Filament MFA check runs after it). Test: shield:generate `--option=permissions` (don’t overwrite edited UserPolicy). Panel access check for non-local envs done (`canAccessPanel` = is_active).
- [x] 08 visit reports — 2026-12-07. §8.6 QR review skipped (Step 16). Map pin/mini map = OpenStreetMap links (no embedded map). Added Visit::flags()/scopeFlagged (MariaDB SQL), FilamentTimezone = display tz, AdminVisitPagesTest. Local php.ini post_max_size 8M < 16M (17 §17.3), not changed.
- [x] 16a website pages — 2026-12-09. Pages only (forms still prototype). Assets in `public/` root, not `public/site/`; site privacy at `/privacy-policy`.
- [x] 16b website forms — 2026-12-20. Forms post to `/api/*` on web domain (not api domain), CSRF off there; 16c pages stay prototype via `config('site.prototype')` (incl. service-support, needs showrooms). No honeypot.
- [x] 16c-1 showrooms + test rides — 2026-12-20. Showrooms seeded from design list (prototype data); 1 booking per hourly slot; homepage `#rideForm` still fake (design change needed).
- [x] 16c-2 OTP + warranty — 2026-12-20. SMS = log driver only; extended warranty returns reference only (payment link by staff). Fixed 16b: CSRF exclusion must name `PreventRequestForgery` (Laravel 13), forms were 419 live.
- [x] 16c-3 careers + contest — 2026-12-20. All website pages live. Not built: app-link (no form on the page), Turnstile (needs design markup) → decide before go-live.
- [x] 18a admin shell + auth — 2026-12-20. Server-rendered shell (admin.js patched: skips its shell when `.shell` exists). Filament moved to `/filament` until 18c. First-time 2FA setup page added (not in demo). Not built: password history rule, profile photo, stored preferences (theme only, localStorage), email-change confirmation.
- [x] 18b staff, roles, employees — 2026-12-20. RoleSeeder now creates the permission names (no Shield generator). Employees list: no live status/GPS/app-version/area columns (14/12); employee page: no Attendance tab (11), no speed chart. Reset password = generated temp password (staff + employees). Duty time = two time inputs (demo: preset select).
- [x] 18d products — 2026-12-22. Plan gap (html/admin product pages). Products list/view/form, categories (tab + modal), bulk bar (show/hide/move/delete), CSV import (preview→commit). Added Product/ProductCategory to RoleSeeder SUBJECTS (perms were referenced but never created) — re-run RoleSeeder. Deviations: import is CSV only + synchronous (no xlsx/photos.zip/queue → Step 15); Export buttons omitted (Step 15 owns exports); specs = flat label→value repeater (not demo's grouped specs); form Website block wires only columns that exist (description/price/show_price/is_featured/meta_*), rest → Step 16; show page drops phone-mock/charts/website-groups/history tabs + sales-by-product link (Step 15/16). Delete blocked when product used in a visit_item (hide instead). AdminProductsTest (17).
- [x] 18c customers, visits, Filament removed — 2026-12-20. Customer drawer → customer page (deal value, contacts CRUD, visits, details). Visits: date filter = presets (today/yesterday/7d/30d) + "Flagged only"; grouping via `?group=`. Filament, Shield, Livewire removed; `app_authentication_*` columns dropped. Step 18 done.
- [~] 11 attendance (server + admin only) — 2026-12-22. Server + Blade admin done & tested (172 pass); **app half (§11.9–11.12) deferred to Step 10** (needs Step 10's `visit.capture`/`Fix`/`Photos` camera+one-shot-GPS helpers, which don't exist yet — building them here = pulling Step 10 forward; half-wiring §11.12's `isCheckedIn` gate would break Step 9's duty flow). Admin built in Blade (Filament removed, INDEX §35): Holidays & leave CRUD (locked weekly rules), Daily page (statuses/late/early/flags/details/add-record), All records, private selfie route (own 403, no auth redirect). Added Attendance/Holiday to RoleSeeder SUBJECTS — re-run RoleSeeder. `OFFICE_*` in `.env`. AttendanceAdminTest adapted from doc's Filament version to Blade HTTP. Not done yet: Android DutyWindow/Punch/ReminderWorker/data, consent-text bump, `attendance.sheet` nav (Step 15).
- [~] 12 alerts (server + admin only) — 2026-12-23. Server + Blade admin done & tested (189 pass); **app half (§12.10 heartbeat sender + GPS-off warning) deferred to Step 10** (needs Step 10's service/worker/punch hooks). Deviations: notifications/bell rebuilt on native Laravel `notifications` table + Notifiable (doc's Filament `Notification::sendToDatabase`/`AlertResource` gone since 18c); `AlertNotification` carries a prebuilt digest payload, bell = staff member's unread rows rendered in the shell topbar (shell placeholders `$openAlerts`/`#bellDd` wired), nav badge = active state-alert count, no 30s live poll (server-rendered on page load). Alerts page is view-only (no manual Resolve; state alerts resolve themselves) with severity/type/employee/Active-only filters; opening it marks the bell read. `AlertPolicy` + `Alert` in RoleSeeder SUBJECTS — re-run RoleSeeder. `ALERT_EMAIL_CRITICAL` env (default false). Employees list Last-contact cell gained a phone-state subline (`phoneSummary()`). AlertTest (from doc) + AlertAdminPagesTest.
- [x] 18e settings — 2026-12-23. `settings` key/value table where key = config path; saved values override `config()` at boot (`App\Support\Settings::apply()` in AppServiceProvider), so features read `config()` unchanged; equal-to-default deletes the row. Added `setting_changes` (history drawer), `config/company.php` (name + support phone → `/me` `company`), `alerts.email_to` (empty = staff with Alerts access), `admin.login_limit` (Fortify). Privacy "Publish new version" = today's date. Not wired: logo upload, date format (shown locked). `Settings` in RoleSeeder SUBJECTS (super_admin only) — re-run RoleSeeder. AdminSettingsTest (7).
- [x] 14 live map + Distance & time — 2026-12-23. Blade + JSON endpoints (`LiveMapController` positions/dayRoute/customers) instead of the Filament page + Livewire. Access = `ViewAny:LiveMap` / `ViewAny:DistanceReport` (new RoleSeeder subjects, matching the roles page modules; MATRIX `dailysummary` → `livemap` + `distancereport`, Manager + HR view) — re-run RoleSeeder. Google Maps only with `GOOGLE_MAPS_JS_KEY` (else "Map not set up yet", list keeps polling); no key tested live. `DayAnalyzer::clean()` extracted from current code (keeps heartbeat handling). Distance & time = server table (date range default last 7 days, employee filter, group-by-employee subtotal rows, totals, km/day bars, moving % donut); Excel → 15. Chips add "Off duty". Doc test fix: `status()` helper renamed (PHPUnit final). LiveStatusTest + LiveMapTest (8).
- Next (revised 2026-12-23): 18e ✓ → 14 ✓ → **15** (split 15a export helper + Distance & time export / 15b attendance sheet / 15c sales by product + employee; fills dashboard cards) → **10 + 11-app + 12-app together** → **18f app releases** → 13 PWA → profile leftovers (photo, email-change confirm, password history, stored prefs) → 17. (18d/18e/18f = plan gaps: html/admin pages no step owned. 11/12 app code lands with 10: it depends on 10's camera/GPS capture. 14/15 built before 10 at the user's request (2026-12-23): live map status gets real check-in/heartbeat data once 10's app halves land.)
