# Step 18e — Settings admin (Blade)

> Plan gap found 2026-12-22. `html/admin/settings.html` exists but no step owned it (README mapped it to
> "04/11/12"). Build it **after Step 12**, so the tracking / attendance / alert options it edits already exist.
> Same Step 18 rules (copy the demo markup, server-render, `@can`/policy, posts validated).

---

## 18e.1 Storage

- One `settings` key/value table (or a `spatie/laravel-settings`-free simple `Setting` model: `key`, `value` JSON,
  cached). Decide at build time; no new heavy dep if a small model + cache does it. Seed defaults from the demo values.
- Sections and their owning steps — only wire a field whose backing feature exists:
  - **General** — company name, support phone (shown in app, Step 04 `/me`), date format. (available now)
  - **Tracking** — interval, accuracy, filtering knobs (Step 05/06 tuning).
  - **Attendance** — office lat/long, check-in radius, duty window defaults (Step 11).
  - **Alerts** — critical-alert email recipients, which alerts are on (Step 12).
  - **Data retention** — how long locations/photos are kept (Step 06/17 pruning).
  - **Privacy** — privacy-notice text/version (Step 04 consent).
  - **Email** — from name/address (uses existing mailer config).
  - **Security** — session/2FA policy knobs (Step 18a).

## 18e.2 Permissions

- New subject `Settings` in `RoleSeeder::SUBJECTS`; grant `View:Settings`,`Update:Settings` to `super_admin` only
  (via MATRIX). `SettingsPolicy` mirrors the others. Nav item (`admin.settings`, already in `config/admin.php`)
  gated `@can('update', ...)` / `can('View:Settings')`.

## 18e.3 Routes / controller / view

- `GET settings` → `SettingsController@edit`; `PUT settings` → `update` (section-scoped: `?section=` or one form).
- `admin/settings.blade.php` from `settings.html`, section nav (`snav`), each section a real `<form>` posting to
  `settings.update` with `@csrf @method('PUT')`, `old()`, `@error`.

## 18e.4 Tests — `AdminSettingsTest`

- 200 for super_admin, 403 for others; save persists and re-renders the new value; validation on each section
  (email list, numeric radius/interval, lat/long range).

## 18e.5 Done when

- [ ] Settings page looks like the demo (user checks); only live features' fields are wired, the rest noted
- [ ] super_admin only; values persist and are read by the owning features
- [ ] `php artisan test` green
