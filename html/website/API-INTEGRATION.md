# Website — backend integration still required

The pages are static HTML. Every form validates, shows loading / success / error states and blocks double
submits, but **nothing is sent until a backend exists**. Until then the site runs in *prototype mode*:
success panels say "Prototype mode — nothing was sent" and the warranty checker says the lookup is not connected.
No booking reference, warranty record or OTP is ever made up.

## Go live

Set the API base before `scripts/chrome.js` on each page (or in a shared config script):

```html
<script>window.HAZRA_API_BASE = 'https://api.hazraelectricalbike.com';</script>
```

All calls go through `Hazra.send()` / `Hazra.get()` in `scripts/chrome.js`. Errors: return JSON
`{ "message": "...", "errors": { "field": ["..."] } }` with 422 for validation, 429 for rate limits,
409 for a taken slot, 404 for "not found". Form posts are `multipart/form-data` (files included);
the others are JSON.

| Endpoint | Used by | Body | Success response |
| --- | --- | --- | --- |
| `POST /api/otp/send` | registration, extended warranty, warranty check | `{ mobile }` | `200 {}` |
| `POST /api/otp/verify` | same | `{ mobile, code }` | `200 {}` (4xx if wrong/expired) |
| `POST /api/service-requests` | service-support.html | name, mobile, model, vin, category, centre, issue, attachment?, consent | `{ reference }` |
| `POST /api/callbacks` | service-support.html | name, mobile, topic, when, consent | `{}` |
| `POST /api/warranty/registrations` | warranty-registration.html | name, email, mobile, otp, address, pin, model, reg_no?, vin, motor_no, controller_no?, battery_type, battery_voltage?, battery_serial?, charger_serial?, purchase_date, dealer, dealer_other?, invoice (≤500 KB), terms | `{ reference, status: "pending" }` |
| `POST /api/warranty/extended` | extended-warranty.html | plan (basic\|premium), name, email, mobile, otp, model, vin, motor_no, controller_no, terms | `{ reference, payment_url? }` |
| `POST /api/warranty/lookup` | warranty-policy.html#check | `{ by: "vin"\|"reg", id, mobile, otp }` | see below |
| `POST /api/contact` | contact.html | name, email, mobile, department, subject, message, consent | `{}` |
| `POST /api/enquiries` | ev-details.html | model_id, variant (gr\|li\|""), name, mobile, city, pin?, interest (price\|finance\|exchange\|dealer), consent | `{}` |
| `POST /api/leads` | lead popup (all pages, once per session; built in `scripts/chrome.js`) | name, mobile, city, interest (buy\|test_ride\|dealership\|service), consent, source=popup | `{}` |
| `POST /api/dealer-enquiries` | become-a-dealer.html | name, mobile, email, state, city, pin, property, format (showroom\|sub_dealer\|service_point\|not_sure), business, area?, experience?, investment (lt10\|10-25\|25-50\|gt50), message?, consent | `{}` |
| `POST /api/contest-entries` | contest.html | contest, name, mobile, email, city, post_url, handle, owner?, story?, terms | `{}` |
| `POST /api/app-link` | app-download-page.html | mobile | `{}` (send the store link by SMS) |
| `POST /api/applications` | career.html | position (job id or `general`), name, mobile, email, city, experience, notice, profile_url?, resume (PDF/DOC ≤2 MB), note?, consent | `{}` |
| `POST /api/newsletter` | footer, blog.html | `{ email, source }` | `{}` |
| `GET /api/showrooms?pin=&lat=&lng=&type=` | test-ride.html, service-support.html | — | `[{ id, name, type: "showroom"\|"service", address, pin, phone, lat, lng, hours, schedule?, distance_km? }]` |
| `GET /api/showrooms/{id}/slots?date=YYYY-MM-DD` | test-ride.html step 4 | — | `{ slots: [{ time: "10:00", available: true }] }` |
| `POST /api/test-rides` | test-ride.html | showroom_id, model_id, date, time, name, mobile, email, city, pin, contact_via, message?, consent, search_pin | `{ reference, status: "requested"\|"confirmed" }` |

Every multipart form also sends `page` (file name of the page).

### Warranty lookup response

```json
{
  "status": "active | expired | pending | not_registered | not_found",
  "vehicle": { "model": "Matic S1", "vin": "…", "reg_no": "…", "dealer": "…" },
  "purchase_date": "2026-01-10", "warranty_start": "2026-01-10", "warranty_end": "2027-01-09",
  "components": [ { "name": "Motor", "status": "active", "ends": "2028-01-09" } ],
  "extended": { "status": "active | eligible | none | expired", "plan": "Premium", "ends": "…", "window_ends": "…" }
}
```

Remaining coverage is computed in the browser from `ends`. To review the result layouts without a backend,
open `warranty-policy.html?preview=active` (also `expired`, `pending`, `not_registered`, `not_found`) —
it is labelled *DESIGN PREVIEW — sample data*.

## Content that lives in page scripts (CMS-ready, sample content — confirm before launch)

Contests: `CONTESTS` in `scripts/pages/contest.js` (status is computed from dates in IST). Jobs: `JOBS` in `scripts/pages/career.js`.
App store links: set the real store URL as `href` and add `data-href` to each `.ap-store` button in `app-download-page.html` (until then they show "coming soon").

## Content that lives in `scripts/data.js` (CMS-ready)

`HZ.MODELS`, `HZ.SHOWROOMS`, `HZ.WARRANTY`, `HZ.NEWS`, `HZ.POSTS` — same field names a CMS/API should return.
News and blog detail pages read `?slug=`. Swap the arrays for `GET /api/news`, `/api/posts` when ready.

## Content Hazra still has to supply (shown as dashed "PLACEHOLDER" boxes)

- Free service schedule per model; roadside-assistance programme terms.
- Transportation/repair responsibility; legal review of the "draft" policy sections; policy PDFs.
- Our Story: verified milestone years, team photos/names, facility details, sustainability figures.
- Full text for several news items and two blog posts; Privacy Policy and Terms text.
- Opening hours for every showroom except the Ghaziabad flagship; exact coordinates for the Bardhaman head office.
- Social media URLs (footer icons point to `#`).

## Data conflicts to resolve

- **Head office address**: contact page says Bardhaman (713103); the flagship showroom page says Sahibabad, Ghaziabad (201010). Both are shown, labelled.
- **Warranty length**: the homepage says "up to 5 years"; the published terms add up to 4 years max (1 standard + 1 free + 2 paid) on chassis/motor/controller and 3 years on lithium batteries.
- **Dealer list** (`dealer-locator.html`) and model prices/ranges (`scripts/models.js`) are marked as prototype figures in the source.

## Shared nav / footer

Edit `partials/nav.html` or `partials/footer.html`, then run `python3 tools/stamp-chrome.py`. It rewrites every page
that has `<!-- SITE:NAV -->` / `<!-- SITE:FOOT -->` markers. Styles: `styles/site.css` (design system lifted from
`index.html`) + `styles/components/site-chrome.css` (dropdowns, extended footer). Behaviour: `scripts/chrome.js`
(every page) + `scripts/site.js` (pages built on site.css).
