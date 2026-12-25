# 18g — Admin row actions (view / edit / delete) + grid view

Plan gap (2026-12-25). Every admin list shows rows only; actions are hidden behind a row click,
on the detail page, or missing. Goal: each CRUD list has **View · Edit · Delete** icons on the row
(policy-gated) and the entity lists get a **List / Grid** toggle.
Design source: `html/admin/products.html` (`.row-acts` icon cell + `.seg` table/grid toggle + `.prod-grid` cards).

## 18g.1 Audit (current state)

| List (route) | View | Edit | Delete | Notes |
|---|---|---|---|---|
| Products `products.index` | row click → show | only on show page | only on show page | bulk bar has delete; grid exists in demo only |
| Posts `posts.index` | — (no show page) | row click → edit | **no button anywhere** (route `posts.destroy` exists) | |
| News `news.index` | — | row click → edit | **no button anywhere** (route `news.destroy` exists) | |
| Careers `jobs.index` | — | row click → edit | only on edit page | |
| Customers `customers.index` | row click → show | only on show page (drawer) | **no route** (policy `delete` exists) | contacts CRUD is on show page |
| Employees `employees.index` | row click → show | only on show page | **no route** (policy exists); Deactivate on show page; purge = artisan `PurgeEmployee` only | |
| Staff `staff.index` | — | Edit button (drawer) | **no route** (policy exists); deactivate via edit | |
| Roles `roles.index` | side list | inline matrix | **no route** (policy exists) | |
| Holidays `holidays.index` | — | Edit button | in edit modal only | |
| Visits `visits.index` | row click → show | — | **no route** (policy exists) | field evidence, read-only by design |
| Alerts / Attendance / Reports | read-only logs | — | — | out of scope |

Also missing: `.seg` and `.row-acts` have **no CSS** (not in `html/admin/assets/admin.css` either).

## 18g.2 Shared building blocks

1. **`<x-admin.row-actions>`** (`resources/views/components/admin/row-actions.blade.php`)
   Props: `view` (url|null), `edit` (url|null), `delete` (url|null), `name` (for confirm text + aria),
   `confirm` (optional extra warning), `blocked` (reason string → delete shown disabled with tooltip).
   Renders `<span class="row-acts">` with icon buttons `visibility` / `edit` / `delete` (red), same as demo.
   Delete = small `<form method=POST>@method('DELETE')` + `confirm()`; `onclick="event.stopPropagation()"`
   so `tr.clickable` row navigation still works. Caller passes urls only when `@can` allows → no
   policy logic inside the component.
2. **Table component: grid mode** (`components/admin/table.blade.php`)
   - New optional named slot `grid` + prop `gridable` (bool). When set, toolbar gets the `.seg`
     toggle (`table_rows` / `grid_view`) as links to `?view=table|grid` (filters, search, sort, page kept —
     `$keep()` already carries the query string).
   - `view=grid` → render `<div class="card-grid">{{ $grid }}</div>` instead of `.table-wrap`; pager stays.
   - Headers are gone in grid mode → toolbar shows a **Sort** select built from `columns[*].sort`.
   - Remember choice: `localStorage['admin.view.'+path]`; small script in admin.js redirects once when the
     URL has no `view` and the stored value is `grid`. Server default = table.
   - Empty state shared with table.
3. **CSS** (`public/admin-assets/admin.css` + same in `html/admin/assets/admin.css`):
   `.seg` (pill segmented control, `.on` = brand), `.row-acts` (inline-flex, gap 4px, 32px icon `.btn`s,
   visible on row hover on desktop, always on touch), `.card-grid` + `.ent-card` = generalised
   `.prod-grid`/`.prod-card` (image/avatar top, title, sub line, badges row, `.row-acts` bottom-right).
   Keep `.prod-grid`/`.prod-card` as aliases so products markup from the demo still works.
4. **Pagination in grid**: same paginator; grid uses 24 per page (multiple of 2/3/4 cols) via
   `per_page` chosen in the controller when `view=grid`.

## 18g.3 Per-list work

| List | Row actions | Grid card | New backend |
|---|---|---|---|
| Products | View · Edit · Delete (blocked with reason if used in visits — reuse `destroy` rule) · keep bulk | photo (contain, no crop), name, SKU · category, colour swatches, Shown badge, checkbox for bulk | — |
| Posts | View (public URL, new tab, only if published) · Edit · Delete | cover image, title, category, status, date | — (route exists) |
| News | same as Posts | same | — |
| Careers | View (public `/career#id` if open) · Edit · Delete | department colour chip, title, location · type, open/closed | — |
| Customers | View · Edit (opens show page drawer `?edit=1`) · Delete | initials avatar, name, area/phone, visits count, deal value | `customers.destroy` |
| Employees | View · Edit (`?edit=1`) · Deactivate/Activate (no delete at all, D2) | avatar, name, code, phone, active badge, last contact | — (see decision D2) |
| Staff | Edit (drawer) · Delete | avatar, name, email, role, 2FA, active | `staff.destroy` |
| Holidays | Edit · Delete in row (not only modal) | — (no grid: date list) | — |
| Roles | Delete on the side list (not for `super_admin`, not while users hold it) | — | `roles.destroy` |
| Visits | View only | — (no grid: log) | — (decision D3) |

Delete rules (server, in controller or model guard, with a flash error instead of 500):
- **Customer**: block if it has visits → offer "Deactivate" (`is_active` already exists).
- **Staff**: not self, not the last active super_admin (UserPolicy already guards super_admin edits).
- **Role**: not `super_admin`, not when `users_count > 0`.
- Product: existing rule (used in a visit item → hide instead).

## 18g.4 Decisions (user, 2026-12-25)

- **D1 Grid scope**: Products, Posts, News, Careers, Customers, Employees, Staff.
  Not for Visits/Alerts/Attendance/Holidays/Reports.
- **D2 Employee delete**: none. Row shows Deactivate/Activate only (no hard delete anywhere in the admin;
  `PurgeEmployee` stays an artisan command).
- **D3 Visits**: View only.
- **D4**: default = list; last choice remembered per page (localStorage).

## 18g.5 Tests (`AdminRowActionsTest`, `AdminGridViewTest`)

- Each list renders the `row-acts` cell with only the actions the role may use (viewer role sees View only;
  no Edit/Delete markup).
- `?view=grid` renders `.card-grid`, keeps filters/search in the toggle + pager links, 24 per page.
- Delete endpoints: success redirect + flash; forbidden for roles without `Delete:*`; guarded cases
  (customer with visits, self staff, role in use, super_admin role) return back with an error and the row
  still exists.
- Posts/News delete buttons now present and work.
- Existing suites (AdminProductsTest, AdminNewsTest, AdminJobOpeningsTest, StaffAccessTest …) still pass.

## 18g.6 Done when (built 2026-12-26)

- [x] Every list in 18g.3 shows its row actions, policy-gated, without breaking row-click navigation.
- [x] Grid toggle on the D1 lists; filters/sort/page survive switching; choice remembered (D4).
- [x] New destroy routes with guards + flash messages; no orphaned data.
- [x] CSS for `.seg`, `.row-acts`, `.card-grid` in both `backend/public/admin-assets` and `html/admin/assets`.
- [x] Tests pass; CLAUDE.md status line + `docs/INDEX.md` row added.

Order: 18g.2 components + CSS → Products (reference) → Posts/News/Careers → Customers/Staff/Roles
(new destroy routes) → Employees → Holidays/Visits → tests.
