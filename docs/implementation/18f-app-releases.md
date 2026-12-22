# Step 18f — App releases admin (Blade)

> Plan gap found 2026-12-23. `html/admin/app-releases.html` (+ `plan.html` → "App releases") exists but no step
> owned it: Step 17 §17.8 only uploads the APK by `scp` and forces updates by editing `MIN_APP_VERSION` in `.env`.
> This step moves that into the admin. Build it **after 18e** (it stores the minimum version in `settings`) and
> **before 17 go-live** (17 §17.8 then points here). Same Step 18 rules (copy the demo markup, server-render,
> `@can`/policy, posts validated).

---

## 18f.1 Decisions

- **No new dependency.** The APK is a ZIP: read it with `ZipArchive` (ext-zip) + `openssl` (both on shared hosting).
  `App\Services\ApkInspector` does three things:
  1. `AndroidManifest.xml` is binary XML (AXML): a small parser (string pool + start-tag chunks only) reads
     `package`, `versionCode`, `versionName`, `minSdkVersion`. No `aapt` on the host.
  2. Signing certificate SHA-256: read the **APK Signing Block** (v2/v3, the block before the ZIP central directory,
     ID `0x7109871a` / `0xf05368c0`) → first certificate DER → `hash('sha256')`. Fallback: v1 `META-INF/*.RSA` via
     `openssl_pkcs7_read`. AGP drops v1 when minSdk ≥ 24, so v2 parsing is the main path.
  3. Returns a value object; throws `InvalidApk` with a readable reason.
- **Upload rules** (refuse with a form error):
  - package ≠ `com.tracker.field`;
  - `versionCode` ≤ the highest existing release's code;
  - certificate SHA-256 ≠ the first release's (phones refuse to update over a different key). The first release
    sets it; it is shown on the page.
  - file > 100 MB (also check 17 §17.3 `upload_max_filesize` / `post_max_size`).
- **Statuses:** `draft` → `live` (only one) → `archived`. Archived APKs stay on disk for rollback.
- **Files:** uploads go to `storage/app/releases/tracker-<versionCode>.apk` (private disk). **Publish** copies the
  file to the public fixed link `storage/app/public/app/tracker.apk` (served as `/storage/app/tracker.apk`, the
  existing `APK_URL`). The previous live release becomes `archived` (its private file stays).
  **Rollback** = publish an archived release (allowed despite the lower code; only *uploads* need a higher code).
- **Minimum version** moves from `.env` to settings key `app.min_version` (18e `Setting`). `config('tracker.min_app_version')`
  stays as the fallback when the key is unset. `EnsureAppVersion` and `/me` read through one helper
  (`App\Support\AppVersion::min()`). Raising it only allowed to a code that is (or was) live.
- **"Phones by version"** = `employees.device_state->app_version` (heartbeat, Step 12), active employees only,
  grouped; "unknown" for employees with no heartbeat yet. No new column.
- **CI upload (phase 2, optional in this step):** GitHub Actions posts the signed APK to
  `POST api.<domain>/releases` with a bearer **upload token** (stored hashed in settings `app.release_token`,
  shown once on Rotate). CI uploads always land as `draft`; "Publish automatically" setting defaults **off**.
  Build phase 1 (manual upload) first; phase 2 only if the user wants CI.

## 18f.2 Database

`app_releases` (`php artisan make:model AppRelease -m`):

| column | type | note |
|---|---|---|
| id | bigint | |
| version_code | unsigned int, unique | |
| version_name | string(20) | |
| min_sdk | unsigned smallint, null | |
| cert_sha256 | char(64) | |
| size | unsigned bigint | bytes |
| file | string | private path |
| status | enum draft/live/archived | index |
| notes | text, null | "What's new" (shown in admin; app use later) |
| source | enum manual/ci | |
| uploaded_by | fk users, null | null for CI |
| published_at | timestamp, null | UTC |
| timestamps | | |

## 18f.3 Permissions

- `AppRelease` already in `config/admin.php` (`app_release`) and nav (`admin.app-releases.index`). Add
  `'AppRelease'` to `RoleSeeder::SUBJECTS`; grant `super_admin` all (MATRIX). `AppReleasePolicy` mirrors the others
  (`ViewAny`, `Create` = upload, `Update` = publish/archive/notes/min version, `Delete` = draft only). Re-run RoleSeeder.

## 18f.4 Routes / controller / view

`Route::controller(Admin\AppReleaseController::class)` in the `password.fresh`+`2fa` group:
- `GET app-releases` → `index` (live card + download link + QR, min-version form, phones-by-version bars,
  releases table with All/Drafts/Archived tabs via `?status=`)
- `POST app-releases` → `store` (multipart `apk`, `notes`) → inspect → draft
- `PUT app-releases/{release}` → `update` (notes)
- `POST app-releases/{release}/publish` → `publish` (optional `force` = also set min version to this code)
- `POST app-releases/{release}/archive` → `archive` (not the live one)
- `DELETE app-releases/{release}` → `destroy` (drafts only; deletes the file)
- `PUT app-releases/min-version` → `minVersion`
- `GET app-releases/{release}/download` → private file download (test a draft on a phone)

Phase 2: `POST releases` on the api domain (`ReleaseUploadController`, token middleware, no Sanctum),
`POST app-releases/token` → rotate; `.github/workflows/android-release.yml` from the `plan.html` sketch
(tag `android-v*` → build + sign from secrets → unit tests → `curl -F apk=@... -H "Authorization: Bearer $TOKEN"`).

View `admin/app-releases/index.blade.php` from `app-releases.html`. QR: the demo's QR box; render with a tiny
inline SVG QR only if no package is needed — otherwise show the link + copy button and note it (user decides).
The CI card shows "Not connected" until phase 2 exists.

## 18f.5 Changes to earlier steps

- `EnsureAppVersion`, `Api\AuthController@me` → `AppVersion::min()`.
- 17 §17.8 "Every app release" steps 3 + 5 → "Upload in Admin → App releases, test the draft, Publish
  (tick Force update when the old app must stop)". Keep the `scp` path as the fallback note.
- 18e Settings: no App section there (it lives on this page).

## 18f.6 Tests — `AppReleaseTest`

Fixture APKs are built in the test (no binaries in Git): a helper writes a ZIP with a hand-made AXML manifest and
a fake v2 signing block (fixed cert bytes), so package / code / cert can be varied.
- `ApkInspector` reads package, code, name, cert hash; rejects a non-ZIP, missing manifest, unsigned APK.
- Upload: 200 + draft row + file stored; wrong package / not-higher code / different cert → error, no row.
- Publish: becomes live, old live → archived, public `app/tracker.apk` equals the release file; `force` sets min version.
- Rollback: publishing an archived release works.
- Min version: saved to settings; `EnsureAppVersion` returns 426 below it; value above any released code rejected.
- Delete: draft only; live/archived → 403/422.
- Phones by version groups `device_state.app_version`.
- Access: super_admin 200; others 403; private download needs auth.
- (Phase 2) CI upload: valid token → draft, bad token → 401, rotated token invalidates the old one.

## 18f.7 Done when

- [ ] Page looks like the demo (user checks); manual upload → draft → publish → staff link serves the new APK
- [ ] Wrong package / old code / different key refused with a clear message
- [ ] Force update via the page; 426 works without editing `.env`
- [ ] 17 §17.8 updated; `php artisan test` green
