# Admin panel — HTML demo

Static mockups of the Filament admin panel (`admin.tracker.test`). Open `login.html` or `index.html` in a browser; no build step.

- Style: soft bento cards, sage green, pastel gradients (from the reference image the user chose, option B). This deliberately differs from `docs/design/` tokens (violet primary, no gradients).
- Motion: [motion.dev](https://motion.dev) loaded from jsDelivr as an ES module; falls back to the Web Animations API offline. `prefers-reduced-motion` turns animation off.
- Dark mode: toggle in the top bar (saved in `localStorage`).
- Map: static drawn SVG (no Google Maps / Leaflet). Markers glide every 8 s to show polling.
- Data: made up, in `assets/data.js` (catalogue = EV scooters, batteries, chargers, accessories, to match Step 16).
- Roles: user menu (top right) → **View the panel as** switches between the 5 roles. The menu, buttons and dashboard cards follow the matrix in `assets/admin.js` (`ROLES`, `PAGE_PERM`); pages a role can't open show a 403 card. Mark elements with `data-perm="product.c"` (any of `a.v|b.u`) or `data-role="hr|manager"`.
- Plan for the new pages and the doc changes they need: `plan.html`.

| Page | Plan step |
|---|---|
| login.html (sign in → 2FA → forced new password) | 07 |
| password-reset.html (request → email → new password → done / expired link) | 07 |
| profile.html (details, password, 2FA + recovery codes, devices, preferences, my access) | 07 |
| plan.html (role views, products, releases, settings; doc changes to confirm) | — |
| index.html (dashboard bento) | 14 / 15 |
| live-map.html | 14 |
| employees.html, employee-view.html | 07, 12 (phone status), 14 |
| staff.html, roles.html | 07 |
| attendance-daily.html, attendance-records.html, holidays.html | 11 |
| attendance-sheet.html (print / save as PDF, A4 landscape) | 15 |
| visits.html, visit-view.html, customers.html | 08, 15 |
| products.html (list/grid, bulk actions, categories), product-view.html, product-form.html (create/edit), products-import.html (bulk upload) | 03, 08, 16 |
| app-releases.html (GitHub Actions or manual APK, publish, force update, rollback) | 17 (new) |
| settings.html (tracking, attendance, alerts, data kept, privacy, email, security) | 04, 11, 12 (new) |
| alerts.html | 12 |
| reports-distance.html, reports-products.html | 15 |
| offline.html | 13 (PWA) |

Shared files: `assets/admin.css` (tokens + components), `assets/admin.js` (shell, sidebar, Motion wrapper, SVG charts, table, drawer, modal, toast), `assets/data.js`.
