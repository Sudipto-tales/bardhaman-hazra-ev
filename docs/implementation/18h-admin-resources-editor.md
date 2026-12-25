# 18h — Admin polish: grid default, toggles, upload previews, Resources (Media + Brochures), rich editor, dashboard

Plan gap (2026-12-26, user request). Built in one session; code is the source of truth.
Decisions (user, 2026-12-26): **own editor** (no library), **main site images only**, **several brochures per
scooter** (+ general catalogue), **Careers gets the editor too**.

## 18h.1 Grid by default
- `x-admin.table gridable` shows the grid unless `?view=table`; `list-js` remembers **table** per page (localStorage).
- `ListQuery::perPage(gridable: true)` → 24 unless `?view=table` (10). Callers: Products, Posts, News, Careers,
  Customers, Employees, Staff, Media, Brochures. Non-gridable lists keep `?view=grid` semantics (unused).

## 18h.2 Switch + products list
- `.switch` (a `<label>`) was inline → width/height ignored, off the text baseline. Now `inline-block;
  vertical-align:middle`, darker off-track + inset ring, focus ring, disabled state (both admin.css copies).
- `.toggle-cell` = switch + state word ("Shown"/"Hidden"), JS flips `.on` + text. Products list rows **and grid
  cards** (editors only). Column "Used" → **"In visits"**, shows `0` (grey) instead of `—`, tooltip.

## 18h.3 Upload previews — `public/admin-assets/uploads.js`
Delegated on `document` (works in drawer templates and added colour rows):
- image files → thumbnail tiles (name · size · ✕ removes that file via `DataTransfer`); other files → chip.
- `data-current="url"` on an input shows the saved image as a "Current" tile (employee + customer photo).
- `.dropzone` drag-and-drop. `[data-pick-media]` + `input[data-media-id]` inside a `.field` = "Choose from
  Media" (Posts/News cover → `image_media_id`, the cover path becomes the library file's `media/…` path).
- Posts/News never delete `assets/*` or `media/*` files when a cover is replaced/removed/the item deleted.

## 18h.4 Resources (nav group "Resources": Media, Brochures)
Migration `create_media_and_brochures_tables`:
- `media` (path, name, mime, size, width, height, alt, folder ∈ `Media::FOLDERS`, uploaded_by).
- `site_images` (key PK = slot, media_id cascade).
- `brochures` (product_id nullable = general catalogue, title, path, size, is_published, downloads, sort_order).
- `products.brochure_path` → moved into `brochures` then **dropped**. `job_openings.body` added (§18h.5).

**Media** (`Admin\MediaController`, `admin/media/{index,site,_head}`):
- Library tab: multi-upload (20 × 8 MB, jpg/png/webp/gif/svg), folder filter, search, grid/list, details drawer
  (preview, copy link, alt + folder edit, "Used in", delete). Delete blocked while used (`Media::usage()` =
  site slots + Blog/News/Careers bodies containing the path).
- Site images tab: slots from `config/site_images.php` (19 main images: home hero day/night, feature tiles,
  battery photos, final CTA, about/team photo, showroom poster + 9 showroom photos, contest video poster).
  Choose (picker) / Upload / Reset. Blade calls `site_image('<file>')` (helper `app/helpers.php`, autoloaded)
  → `App\Support\SiteImages::url()`: replacement url or `asset('assets/<file>')`, so the parity test still holds
  while slots are empty. Not slots: logo/favicon, generic scooter renders (`scutie_*`, `storm.*`), JS-built images.
- Media picker `public/admin-assets/media-picker.js`: `MediaPicker.open({onPick})`, JSON from `media.picker`,
  upload inside the picker (fetch → `media.store` JSON). Enabled by `<meta name="media-picker">` in the layout
  (only for staff with `ViewAny:Media`; `data-upload` only with `Create:Media`).

**Brochures** (`Admin\BrochureController`, `admin/brochures/{index,_form}`): list/grid, filters (scooter incl.
"General catalogue", status), drawer create/edit (title, scooter, PDF ≤ 20 MB, published, order), delete.
Errors in bag `brochure`, failed form reopens. Product form/page list the product's brochures + "Add / manage"
(`brochures?product=<id>&new=1`). Deleting a product deletes its brochures.
- Website: `/brochures/{id}` (`site.brochure`, published only, counts downloads). `mapToCatalog()` adds
  `bro: [[title, url]]` → `ev-details.js` (backend copy only) adds "Download brochure" button(s) to the hero CTA.
- App API: `brochure_url` = first published brochure (unchanged field).

Permissions: `Media`, `Brochure` in RoleSeeder SUBJECTS; `website_editor` gets full CRUD. **Re-run RoleSeeder.**

## 18h.5 Rich text editor — `public/admin-assets/editor.js`
`<textarea data-editor data-preview-css="…">` → toolbar (paragraph/heading/subheading, bold, italic, lists,
quote, "Good to know" box `.fact`, link, image from Media with full/left/right + caption, divider, undo/redo,
HTML source view, Preview in an iframe with the site CSS) + contenteditable; writes HTML back to the textarea.
Paste is tidied client-side. Used on Blog + News **Body** and Careers **Description** (new, optional, shown
under the bullet lists — `career.js` renders `j.html` in `.prose`).
Server: `App\Support\RichText::clean()` on save (allow-list: p br hr h2 h3 strong b em i u s ul ol li
blockquote a img figure figcaption div.fact; figure classes wide/left/right; safe hrefs; unique h2 ids).
Website CSS (both site.css copies): `.prose img/figure/figcaption/hr`, left/right floats, `.cr-job__more`.

## 18h.6 Dashboard
Blade had lost `index.html`'s page `<style>` (`.tile-top`, `.duo`, `.greet`, `.cta`, `.status-split`,
`.live-card .big` had no CSS). Restored in `@push('head')` and the layout changed from the fixed 12-col bento to
wrapping rows (`.dash-row`, cards `w-xs/s/m/l` = flex basis, grow to fill → no holes when a role can't see a
card). Cards are size containers: money/holiday text scale with `cqi`, Snapshot / stat+chart / status split /
CTA reflow by card width. Live-status and Field-team lists scroll (max height) instead of stretching rows.
Rows: KPI tiles → Snapshot · Live status · Attendance → Distance · Visits week · Order value → Field team · greeting.
`html/admin/index.html` keeps the old bento (design prototype) — **deviation**.

## Tests
`AdminResourcesTest` (14), `AdminEditorTest` (4), `Unit/RichTextTest` (3); `AdminRowActionsTest` updated for
grid default. Full suite 307 pass. UI looks: user checks manually (no screenshots).

## Done when
- [x] Gridable lists open in grid; table choice remembered.
- [x] Product toggle visible + aligned, In-visits column shows counts.
- [x] Every file input previews; Choose from Media on covers.
- [x] Media library + site image slots + picker; Brochures (many per scooter, general), website download, app url.
- [x] Editor on Blog/News/Careers, cleaned server-side, renders on the site.
- [x] Dashboard rows fill without gaps; cards reflow by width.
