# Step 18d — Products admin (Blade)

> Plan gap found 2026-12-22. `html/admin/` has four product pages (`products.html`, `product-view.html`,
> `product-form.html`, `products-import.html`) that Step 08/16 referenced but no step ever built — Step 18
> only rebuilt the Filament resources that already had data. This step builds them in Blade, same rules as
> Step 18 (copy the demo markup, server-render tables, `@can`/policies, query-string lists).
> The `products` / `product_categories` tables, models and the app `GET /products` API already exist (Step 03/08/16).

---

## 18d.1 Permissions

- `RoleSeeder::MATRIX` already grants `product` (sales_coordinator: view; website_editor: CRUD) and
  `productcategory` (website_editor: CRUD), but `SUBJECTS` never listed them, so the permissions were never
  created. Add `'Product', 'ProductCategory'` to `RoleSeeder::SUBJECTS` and re-run the seeder.
- Policies: `ProductPolicy`, `ProductCategoryPolicy` — mirror `CustomerPolicy` (each ability → `can('<Action>:<Subject>')`).

## 18d.2 Routes (`routes/admin.php`, inside the `password.fresh`+`2fa` group)

`Route::controller(ProductController::class)`:
- `GET products` → `index` (tabs: products + categories, stat strip, bulk bar)
- `GET products/create` → `create`  ·  `POST products` → `store`
- `GET products/{product}` → `show`  ·  `GET products/{product}/edit` → `edit`
- `PUT products/{product}` → `update`  ·  `DELETE products/{product}` → `destroy`
- `POST products/{product}/duplicate` → `duplicate`
- `POST products/bulk` → `bulk` (action = show|hide|category|delete, ids[])

`Route::controller(ProductCategoryController::class)`:
- `POST categories` → `store`  ·  `PUT categories/{category}` → `update`  ·  `DELETE categories/{category}` → `destroy`

`Route::controller(ProductImportController::class)`:
- `GET products/import` (named `products.import`) → `form`
- `POST products/import/preview` → `preview` (parse + validate, no writes)
- `POST products/import/commit` → `commit`

Route-model-bind order: put the static `products/create` and `products/import` routes **before** `products/{product}`.

## 18d.3 Controllers

- **ProductController** — `index`: two paginators are overkill; products table is `x-admin.table` with search
  (`name`, `sku`), category + status (`is_active`) filters, sort (name/sku/category/sort_order/used). Stats:
  total, shown-in-app, missing photos-or-specs, deal lines this month (`visit_items` join, display tz). Categories
  tab: `ProductCategory::withCount('products')` grid. `store`/`update` validate the fields below; slug auto from
  `Product::creating` when blank (keep). `destroy`: block when the product has `visit_items` (used in a report) →
  back with an error toast; otherwise delete and remove its stored files. `bulk`: authorize per action
  (`update` for show/hide/category, `delete` for delete), ignore ids used in visits when deleting.
- **ProductCategoryController** — CRUD; `destroy` blocked when it still has products.
- **ProductImportController** — CSV only (see 18d.6).

### Validated product fields
`product_category_id` (exists), `name` (required), `sku` (nullable, unique ignoring self), `short_description`
(nullable ≤500), `sort_order` (int ≥0), `is_active` (bool), `specs` (array of label→value, drop empty rows),
`images[]` (image uploads, stored on `public` disk under `products/`), `brochure` (pdf → `brochure_path`).
Website fields (`description`, `price`, `show_price`, `is_featured`, `meta_title`, `meta_description`) are saved
when present but the form keeps them under the "Website" `<details>` as in the demo (Step 16 owns the site).

## 18d.4 Views (from the demo, markup unchanged except the allowed Step 18 swaps)

- `admin/products/index.blade.php` — `products.html`. Tabs via existing `data-tab`/`data-panel` (admin.js). The
  products panel uses `<x-admin.table>`; the row's "show in app" switch posts to `products.bulk` (action=show/hide,
  single id) with JS, matching the demo toggle. Category grid cards open the category modal (`<template>` form).
  The bulk bar (`#bulk`) submits to `products.bulk`.
- `admin/products/form.blade.php` — `product-form.html`. One real `<form>` (create + edit), section nav, dropzones
  for photos/brochure, the specs repeater (name=`specs[label][]` / `specs[value][]`), website + SEO `<details>`.
- `admin/products/show.blade.php` — `product-view.html`. Specs/photos/brochure tabs, "used in visits" table
  (`visit_items` with visit+employee+store), completeness card, active toggle (posts bulk show/hide), duplicate/delete.
- `admin/products/import.blade.php` — `products-import.html`, trimmed to the CSV flow (18d.6).

## 18d.5 Nav

`config/admin.php` already has the `admin.products.index` item (hidden until the route exists). Gate it:
`'can' => ['viewAny', Product::class]`. No other nav change.

## 18d.6 Bulk import — scope deviation

The demo import wizard takes `.xlsx`/`.csv` + a `photos.zip` across four steps. No Excel library is installed and
shared hosting discourages new heavy deps, so **this step ships CSV only, no photos.zip** (photos stay a per-product
upload). xlsx + zip are deferred to Step 15 (which adds the spreadsheet library for exports) — note it in Status.
Flow kept faithful but server-side:
1. `form` — upload card + template columns + rules (demo step 1).
2. `preview` — parse the CSV in memory, match by `sku`, classify each row new/update/no-change/error, show the
   demo step-3 result table. Nothing written. Carry the parsed rows in the response (hidden field / cache token).
3. `commit` — apply inside a transaction per the chosen mode (both / new-only / update-only), optionally create
   missing categories, new products hidden if asked. Redirect to the products list with a toast summary.

CSV columns: `sku,name,category,short_description,sort_order,active` + `spec:<Label>` columns → `specs`.

## 18d.7 Tests — `AdminProductsTest`

- Products list: 200 for a role with `View:Product` (sales_coordinator), sees seeded products; search by name/sku
  and the category + status filters narrow rows; a role without the permission gets 403.
- Create: validation (missing name, duplicate sku) then a successful create (slug generated, specs saved, redirect).
- Update + the active toggle via `products.bulk`.
- Delete: blocked (back with error) when the product has a `visit_item`; allowed otherwise.
- Categories: create / rename / delete; delete blocked while it has products.
- Bulk: show/hide/move-category/delete on selected ids; `update`-only role can't delete.
- Import: `preview` classifies rows without writing; `commit` creates/updates per mode and honours "create missing
  categories" and "new products hidden".
- Nav/assets: products page renders with `admin-assets/*` present; menu item shows for permitted role only.
- Add a `ProductFactory` (+ `ProductCategoryFactory`).

## 18d.8 Done when

- [ ] Four product pages look like the demo (user checks) and use real data
- [ ] Permissions enforced on menu, pages, bulk actions; website_editor manages catalogue, sales_coordinator read-only
- [ ] CSV import preview + commit work; xlsx/zip deferred (noted)
- [ ] `php artisan test` green
