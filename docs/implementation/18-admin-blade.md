# Step 18 — Admin in Blade (replaces Filament)

> Decided 2026-12-08. The admin panel must look exactly like `html/admin/`. Filament renders its own markup, so the admin is rebuilt as plain Laravel controllers + Blade, copying the demo HTML unchanged. Filament and Filament Shield are removed at the end of this step.
> Built after Step 16 (website), before Step 11. Steps 11–15 then build their admin screens in Blade from the matching `html/admin/*.html` page instead of Filament resources (keep each doc's logic and tests).

---

## 18.1 Rules

- **Decided 2026-12-20:** the demo builds the shell and every table in JS from `data.js`. The real admin renders that same markup on the server (Blade): shell, table card, toolbar, pager; search/filter/sort/paging via query string. `admin.js` has one small patch: when `.shell` is already in the page it skips building the shell, the demo role switcher/banner and `applyPerms`. Drawer forms come from `<template>` blocks with real `<form>`s.
- **Split:** 18a = assets, layout, Fortify sign-in/2FA/forced password/reset, profile, dashboard placeholder, 403. 18b = staff, roles, employees. 18c = customers, visits, remove Filament + Shield. Until 18c Filament runs at `/filament`.

- Copy, don't redesign. Page markup comes from `html/admin/<page>.html` as-is. Allowed changes only:
  - `href`/`src` → `route()` / `asset()`
  - sample rows/values from `assets/data.js` → Blade loops over real data
  - `<form>` → `method`, `action`, `@csrf`, `@method`, `old()`, `@error`
  - role checks: demo `data-perm` / `data-role` → `@can` / `@role`
- Static files: `html/admin/assets/admin.css`, `admin.js` → `backend/public/admin-assets/` unchanged. `data.js` is not copied. If `admin.js` reads `data.js`, page data is passed as a JSON `<script>` block in the same shape instead of editing the script.
- No Livewire, no SPA. Lists: search, filters, sort, paging via query string (`?q=&status=&page=`), rows rendered by the server. `admin.js` keeps drawers, modals, toasts, charts, dark mode, Motion.
- Display timezone `Asia/Kolkata` (reuse the helper currently in `FilamentTimezone`, rename to `DisplayTime`).
- Domain: `admin.tracker.test` via `Route::domain(config('app.admin_domain'))`, middleware `web, auth:web, active, password.fresh, 2fa`.

## 18.2 Auth — Laravel Fortify

`composer require laravel/fortify` (headless: routes + actions, our views). Approved by the user 2026-12-08.

| Feature | Demo page | Notes |
|---|---|---|
| Login | `login.html` (step 1) | guard `web` (staff `users`), rate limited, `is_active` required |
| 2FA (TOTP + recovery codes) | `login.html` (step 2), `profile.html` | Fortify two-factor; columns `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at` on `users` |
| Forced password change | `login.html` (step 3) | keep `ForcePasswordChange` middleware from Step 07, now with a Blade view |
| Password reset | `password-reset.html` | Fortify reset; mail via existing mailer |
| Profile | `profile.html` | Fortify update profile / password / 2FA enable-disable |

Existing Filament MFA data: if any staff already set up 2FA under Filament, they set it up again once (local only so far — no production users).

## 18.3 Roles and permissions

- Keep spatie/laravel-permission, roles, `RoleSeeder`, policies in `app/Policies`.
- Keep the current permission names (`View:Employee`, `Update:Employee`, …) so seeds and policies don't change. Remove Shield's generator; new permissions are added to `RoleSeeder` by hand.
- Sidebar menu and buttons follow the role matrix in `html/admin/assets/admin.js` (`ROLES`, `PAGE_PERM`) → mapped to `@can`.
- No access → the demo's 403 card (Blade view for `abort(403)` on the admin domain).

## 18.4 Layout

- `resources/views/admin/layouts/app.blade.php` — shell (sidebar, top bar, user menu, dark-mode toggle) copied from the demo pages.
- `resources/views/admin/layouts/auth.blade.php` — from `login.html` / `password-reset.html`.
- Partials for repeated demo blocks (table toolbar, pagination, empty state, drawer, modal, toast flash).
- The demo's "View the panel as" role switcher is not built (demo-only).

## 18.5 Pages in this step (replace Filament resources from 07–08)

| Page | Demo | Replaces |
|---|---|---|
| Dashboard (placeholder cards until 14/15) | `index.html` | Filament dashboard |
| Staff list / create / edit | `staff.html` | `UserResource` |
| Roles | `roles.html` | Shield role resource |
| Employees list / view / create / edit | `employees.html`, `employee-view.html` | `EmployeeResource` |
| Customers list / view | `customers.html` | `CustomerResource` + relation managers |
| Visits list / view (flags, OSM links) | `visits.html`, `visit-view.html` | `VisitResource` |
| Profile | `profile.html` | Filament profile |

Later demo pages and their steps: attendance-* + holidays → 11, alerts → 12, offline → 13, live-map + index cards → 14, reports-* + attendance-sheet → 15, products* → 08/16, settings → 04/11/12, app-releases → 17.

## 18.6 Removal

Only after all tests pass on the Blade pages:
`composer remove filament/filament bezhansalleh/filament-shield`, delete `app/Filament`, the panel provider, `filament:upgrade` from composer scripts, published Filament assets/config. Keep `Visit::flags()` / `scopeFlagged`.

## 18.7 Tests

- Rewrite `StaffAccessTest`, `AdminVisitPagesTest` as HTTP feature tests (`actingAs` + `get`/`post`, assert status, see text, DB changes).
- New `AdminAuthTest`: login, inactive staff blocked, 2FA challenge, recovery code, forced password change, password reset link + reset.
- Per page: list 200 for allowed role, 403 for others, search/filter narrows rows, create/update validation and save.
- Every demo page used renders without missing assets (`public/admin-assets/*` exists).

## 18.8 Done when

- [ ] All admin pages from 18.5 look like the demo (checked by the user) and use real data
- [ ] Login, 2FA, forced password change, password reset, profile work
- [ ] Role permissions enforced on menu, pages and actions
- [ ] Filament + Shield removed; `php artisan test` green
