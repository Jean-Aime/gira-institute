# GIRA Institute — PHP → React migration: independent audit

_Date: 2026-10-20. Scope: whole repository (`backend/`, `frontend/`, deployment config), read-only. No code was changed._
_Method: source reading, schema cross-checks against the SQL dumps, `tsc -b` + `vite build`, Apache config inspection. Runtime MySQL/Apache were not running, so runtime claims below are derived from code and schema, not from live requests._

---

## 1. Verdict

The migration is **much further along than a greenfield effort**: 65 React routes across public/student/admin/manager, a typed API layer, a real design system, a PWA build, and a largely REST-shaped PHP API. `tsc -b` and `vite build` both pass (65 precache entries, ~837 KiB).

It is **not launch-ready**. Four classes of problem remain:

1. **The production build cannot be deployed to the intended URL** without changing build configuration (Vite `base`, API root, favicon, PWA scope).
2. **Deploying `dist/` into the PHP root destroys the security hardening** that currently protects maintenance scripts, and enables directory listings.
3. **The `orders` schema drifted under the code**: several endpoints (including course checkout) still write/read a column that does not exist.
4. **The migration left two source trees** (`/` and `/backend/`) that have already drifted, with no documented deploy target for each.

Fix those four and the app is genuinely close.

## 1b. Resolution log (2026-10-21)

All four blockers and most high/medium items are now fixed and committed
(`324cd55` Stage 9 backend, `bc5c6fb` legacy SQL move, `b003f55` Stage 10
frontend). Full details in `docs/frontend-page-status.md` (§ update
2026-10-21). Summary:

| Finding | Status |
|---|---|
| B3 `orders.order_number` drift (checkout, manager, notifications) | ✅ fixed — `invoice_number` everywhere, notification seeding rebuilt |
| B4 upload extension allowlists | ✅ fixed — shared `includes/upload.php` + `uploads/.htaccess` |
| B2 `dist/.htaccess` loses hardening | ✅ fixed — denials, `-Indexes`, `.sql`/`error_log` denied, shipped file now a superset of the PHP one |
| B1 build base / API root / favicon / PWA scope | ✅ fixed — `VITE_BASE`, `/backend` default, `%BASE_URL%` favicon, scope follows base, API runtime cache removed |
| B5 `/admin` vs legacy directory | ✅ fixed — bare `/admin`, `/student`, `/manager` route to the SPA before the file/dir check |
| H1 two trees drift | ✅ critical auth fixes synced to root tree; tree policy documented (still recommend deleting root after confirming production layout) |
| H2 redirect-style guards in JSON API | ✅ fixed — `apiRequireLogin()`/`apiRequireRole()`, 13 endpoints converted; SPA also handles 401 globally |
| H3 CSRF | ✅ fixed — origin guard for every unsafe `cors()` request, plus session-bound tokens on every mutating `api/` endpoint and the legacy auth/checkout/payment/contact/request pages |
| H4 session cookie params | ✅ fixed — centralized, `path /`, `secure` auto |
| H5 schema sprawl | ✅ organized — numbered `backend/migrations/`, legacy SQL quarantined, README written; runtime DDL remains only in legacy endpoints |
| H6 login abuse | ✅ fixed — throttle (migration 003), password floor 8, hash rehash on login |
| M1 SEO | ✅ fixed — per-route titles/descriptions via `usePageMeta` + static meta/OG baseline |
| M3 error handling | ✅ improved — global fetch guard (credentials + 401→logout), `ErrorBoundary` |
| M5 duplicated formatting | ✅ started — `utils/format.ts` adopted in the order feed |
| M8 hardcoded "Completed" status | ✅ fixed — real status badges |
| M6 `api/search.php` drift | ✅ fixed |
| M9 PWA dev-only API caching | ✅ fixed — removed entirely (per-user data must not be cached) |
| M2 fonts (Fraunces/Inter not loaded) | ⚠ open by choice — self-host the WOFF2 files or switch tokens; no third-party requests until then |
| M4 a11y (dialogs, focus, skip links) | ⚠ open — needs a dedicated pass |
| M10 tests/CI/ESLint | ⚠ open — recommended next |

Still open for the user (same as §10): which tree is production, the exact
deployment URL, and whether the production DB already has `orders.order_number`.
Runtime verification of the new 403/429 paths needs a live Apache + MySQL.

---

## 2. Current architecture (as it actually is)

```
Browser
  │
  ├── /frontend (Vite dev :5177) ──proxy /gira-institute/backend──┐
  │      React 18 + TS + Router + Tailwind + PWA                  │
  │                                                               ▼
  └── Apache Alias  /gira-institute  →  C:\xampp\htdocs\gira-institute\backend
                                            │
                                            ├── *.php            legacy pages (still served)
                                            ├── api/**.php       70 JSON endpoints  ← React talks here
                                            ├── admin/ student/ manager/   legacy portals
                                            ├── uploads/         127 files, web-served
                                            └── vendor/          Composer
                       C:\xampp\htdocs\gira-institute\  ← second, near-identical PHP tree
```

Two facts matter a lot and are easy to miss:

- **`/` and `/backend/` are copies of the same app.** 41 root PHP pages = 41 `backend/` PHP pages; `admin`/`student`/`ajax`/`classes`/`manager`/`uploads` are 1:1. Only `api/` differs (root has 7 legacy endpoints, `backend/api` has 70), plus `includes/notify.php` and `includes/origin-guard.php` (backend only).
- **The Apache alias serves `backend/`**, so the root tree is not reachable over HTTP locally. Production error logs inside the repo reference `/home/elohrhaw/gira-institute.com/...` for both trees, which suggests the deployed tree historically was the root layout. **Which tree is production is an open question, not a documented decision.**

Git history supports this: `backend/index.php` first appears in commit `78291c7` ("Step 25"), while root `index.php` has not changed since the initial commit. The docs call `backend/` canonical; the repository layout says the opposite. Until that is resolved, every future PHP fix has two possible homes.

**Drift already exists:** `backend/login.php` has `session_regenerate_id(true)` after a successful login; root `login.php` does not. So the "rollback copy" is now less secure than the working copy — a rollback would reintroduce session fixation.

---

## 3. What is genuinely good

Worth stating plainly, because it shapes the recommendation — this codebase does not need a rewrite:

- **Routing**: all 65 routes lazy-loaded, per-area manual chunks, `NotFound`, protected/admin/manager route guards.
- **Type safety**: strict TS, `noUnusedLocals`, zero `as any` / `@ts-ignore` in `src`.
- **Server-side money**: checkout totals recomputed from DB prices, not trusted from the client; stock decremented inside a transaction.
- **SQL hygiene**: every query sampled uses prepared statements; no interpolated `$_GET`/`$_POST` found in `backend/api`.
- **Auth basics**: `password_hash`/`password_verify`, session id regenerated on login/register, ownership checks on invoices/enrolments, same-origin guard on the five riskiest endpoints.
- **Design system**: coherent editorial palette and typography scale in `tailwind.config.js`; consistent admin dark theme and public editorial theme.
- **Delivery**: PWA with versioned precache, `Cache-Control: no-cache` on `index.html`, security headers in `.htaccess`.

---

## 4. Blockers (fix before any cutover)

### B1 — The production build is not deployable to `/gira-institute/`

**Evidence**

- `vite.config.ts` sets **no `base`**, so the emitted HTML hardcodes `/assets/...`. Verified in the build: `dist/index.html` → `<script src="/assets/index-znRffRcm.js">`, `<link rel="stylesheet" href="/assets/...">`.
- `frontend/index.html:5` hardcodes the favicon as `/gira-institute/backend/assets/images/logo.png`.
- `frontend/src/api/config.ts:24` defaults `BACKEND_ROOT` to `/gira-institute/backend` — a path that only exists **behind the Vite dev proxy** (`vite.config.ts:49-53` rewrites `/gira-institute/backend` → `/gira-institute`). In any real deployment the API is at `/gira-institute/api/...` (alias root) or `/backend/api/...` (domain root), never both.
- PWA `manifest.start_url` is `/` and `scope` defaults to `/`, so under a subdirectory the installed app opens the wrong URL.

**Consequence** — a plain `npm run build` copied to `htdocs/gira-institute/` serves `index.html` with a 404 for every JS/CSS asset and a 404 for every API call. `VITE_BACKEND_BASE` fixes only the API half; `base` and the favicon need building too.

**Decision required** — pick one deployment profile and encode it:
- (a) app at the alias root, API at `/gira-institute/api` → `base: '/gira-institute/'`, `VITE_BACKEND_BASE=/gira-institute`, favicon via `import.meta.env.BASE_URL`;
- (b) app at domain root, PHP in `/backend/` → `base: '/'`, `VITE_BACKEND_BASE=/backend`.

### B2 — Deploying `dist/` overwrites `backend/.htaccess` and removes the hardening

`frontend/public/.htaccess` is shipped into `dist/` and, per its own header comment, **replaces** the document root's `.htaccess` when you copy `dist/*` over it. It repeats the security headers but **not**:

- the `<FilesMatch>` deny rule (`backend/.htaccess:33-35`) that currently returns 403 for `check-admin.php`, `fix-*.php`, `setup-*.php`, `test-*.php`, `preview-course.php`, `update-manager-permissions.php` — **13 such scripts still exist** in `backend/`;
- `Options -Indexes`. The alias sets `Options Indexes FollowSymLinks Includes ExecCGI` (`httpd-vhosts.conf`), and no `.htaccess` turns it off, so `/gira-institute/uploads/` and `/gira-institute/vendor/` are **browsable directories**.

Two of those scripts are not harmless: `check-admin.php` prints the admin row including a password-hash prefix and tests a hardcoded password; `fix-admin-auth.php` rewrites admin PHP files.

Also exposed and currently downloadable under the alias: five `error_log` files (~212 KB total) that contain absolute production paths and SQL errors (`backend/api/error_log`, `backend/admin/error_log`, `backend/student/error_log`, …).

**Consequence** — after a naive deploy, re-running the old pre-launch security review would fail all over again, on a production host.

### B3 — Schema drift: `orders.order_number` does not exist

The `orders` table in **both** dumps has `invoice_number` and **no `order_number`** (unique key is on `invoice_number`). The project's own audit doc records this exact finding — but the fix was applied only to read paths, not to the main write path.

| File | Line | Operation | Effect |
|---|---|---|---|
| `backend/api/courses/enroll.php` | 72 | `INSERT INTO orders (… order_number)` | `SQLSTATE[42S22]` → caught → **HTTP 500 "Failed to process enrollment"**. Course checkout fails. |
| `backend/api/manager/dashboard.php` | 33 | `SELECT o.order_number …` | **Manager dashboard 500** (single query, no fallback). |
| `backend/api/manager/orders.php` | 35, 45, 117 | `SELECT o.order_number …` | **Manager orders 500**; the notification body also reads `$order['order_number']`. |
| `backend/api/student/notifications.php` | 39, 50 | `o.order_number` | **Notifications API 500**. The client hook swallows it (`.catch(() => {})`), so the bell silently stays empty forever. |
| `backend/api/admin/orders.php`, `api/student/orders.php`, `api/student/invoice.php` | — | `COALESCE(invoice_number, …)` | Correct — proves the intended pattern. |

This is the highest-value bug in the repo: it breaks the revenue path and two portals, and it is invisible in a build because it only appears against a real schema.

While in `notifications.php`: line 37 seeds `CONCAT('o', o.id) + 0` into an `INT` primary key. MySQL coerces `'o12'` to `0`, so every seed row collides with `id = 0` and `INSERT IGNORE` drops all but the first. That seeding logic cannot work even after the column is fixed.

### B4 — Upload endpoints trust the client's file extension

- `backend/api/admin/banners.php:52-55` and `backend/api/admin/publications.php:45-48` take `pathinfo($_FILES[...]['name'], PATHINFO_EXTENSION)` with **no allowlist**, write to `uploads/…`, and store the path.
- `backend/api/admin/courses.php:36-37` *does* have an allowlist (`jpg,jpeg,png,webp,gif`) — so the pattern exists, it just was not applied consistently.
- `/uploads/` is web-served, has no `.htaccess`, and `Options Indexes` is on.
- There is no `is_uploaded_file`, size cap, or MIME/`getimagesize` check anywhere in that family.

**Consequence** — an authenticated admin (or a compromised admin session) can upload `banner_….php` and execute it. Given that admin CRUD endpoints have no origin guard (see H3), that is one CSRF away from remote code execution.

### B5 — React `/admin` collides with the legacy `backend/admin/` directory

`App.tsx:134` routes `/admin` to `AdminDashboardPage`. If `dist/` is deployed at the alias root, then `/gira-institute/admin` resolves to the **existing directory** `backend/admin/`, which wins over `index.html` (`RewriteCond %{REQUEST_FILENAME} -d` → `-`), and `DirectoryIndex index.php index.html` serves the **legacy PHP admin dashboard** instead of React.

`/student` and `/manager` are safe only because those directories have no `index.php`. `/admin` is exactly the entry point every admin bookmarks.

---

## 5. High severity

### H1 — Two trees, no deploy contract, already drifted
Root and `backend/` are 1:1 mirrors with three divergences (`api/`, `includes/`, `login.php`). Every PHP change must be made twice or it silently rots. Recommend: declare `backend/` the only tree, delete the root PHP pages (they are unreachable behind the alias anyway), and keep rollback in git + a tagged release, not a parallel live copy.

### H2 — JSON endpoints use HTML page guards
`checkAdmin()`, `checkAdminOrManager()` and `checkLogin()` (`includes/session.php:9-73`) answer with `header('Location: …')`, not JSON 401/403. Used by `admin/quizzes.php`, `admin/videos.php`, `admin/service-payments.php`, `manager/analytics.php`, `manager/enrollments.php` and others.

For a `fetch()` from React this means: 302 → relative target resolved **inside `api/admin/`** (e.g. `/gira-institute/api/admin/login.php`, which does not exist) → 404 HTML body. The frontend then either throws `SyntaxError` on `res.json()` or, where `res.ok` is checked, shows "Unauthorized" with **no way back to the login screen**. Session expiry is the most common everyday failure; it should be a clean 401 + redirect, globally.

### H3 — No CSRF tokens; origin guard only on 5 of 70 endpoints — **RESOLVED 2026-10-29**

Originally: `reject_untrusted_origin()` covered only `login.php`, `register.php`, `enroll.php`, `product-checkout.php`, `submit-request.php` (+ legacy `checkout.php`), and the ~40 admin/manager mutations relied solely on `SameSite=Lax` — no protection against a same-site sibling-subdomain attacker.

**Fix.** `backend/includes/csrf.php` adds a session-bound synchronizer token (64 hex, created per session, `hash_equals` compared). It is enforced twice: inside `cors()` for every unsafe method, and in `includes/session.php` for any script under `/api/`, so endpoints that never call `cors()` are still covered and new ones are covered by default. The token travels as `X-CSRF-Token` (SPA and the legacy bridge) or `_csrf`/`csrf_token` (server-rendered forms). `api/auth/csrf.php` issues it; login and registration rotate it; logout destroys the session and clears the cookie. The SPA adds it in one fetch interceptor and retries once when a rotation made the cached token stale. Legacy auth, checkout, payment, contact, service-request and profile pages render the field; `assets/js/csrf.js` bridges the legacy pages' existing fetch/XHR calls and POST forms.

**Closed 2026-10-29 — legacy screens included.** The `backend/admin/*.php` screens and their root mirrors are no longer cookie-only. Each mutating file calls `gira_csrf_require()` after its session include and loads the token bridge before `</head>`, so the inline scripts that post to themselves now send the token; the three JSON-only handlers enforce it as a header. The guard also rejects a foreign `Origin`, so the cookie alone is never the deciding check. The 18 screens that hand-rolled `hash_equals($_POST['csrf_token'])` were switched to the shared helper, which fixed forms that the bridge field had been silently breaking.

### H4 — Session cookie hardening is per-file and incomplete
- `session.php:2-5` sets only `httponly` + `samesite`; **no `secure`**, no explicit `path`/`lifetime`.
- `api/auth/login.php:6` and `register.php:6` each repeat their own `session_set_cookie_params` before `session_start()`, so the policy is defined in three places and can drift.
- No idle/absolute timeout, no periodic regeneration, no "logout everywhere".

### H5 — Schema is managed by request handlers and ad-hoc SQL files
`CREATE TABLE IF NOT EXISTS` runs inside **15 endpoints** (`contact-messages`, `resources`, `service-payments`, `banners`, `team`, `videos`, `notify`, …). Alongside that there are **9 loose SQL files** at the repo root plus `backend/migrations/` with two files, none of them ordered or recorded as applied. Consequences:
- DB user needs DDL rights at runtime;
- a table created by an endpoint silently wins over the real schema (and does not migrate an existing one — the reason `notify.php` needs a two-schema branch);
- **no reproducible way to stand up a fresh environment.** `enrollments.service_id/order_id/enrollment_type` come from `migrations/001_…`, which must be applied by hand; without it, three code paths break.

### H6 — Login and public forms have no abuse controls
No rate limit, lockout, or delay on `/auth/login.php`; minimum password length 6 (`register.php:45`); no `password_needs_rehash`; `/api/public/contact.php` writes to the DB with no honeypot or throttle (spam vector). `contact_messages` is also created by that public endpoint at request time.

---

## 6. Medium severity

| # | Issue | Evidence |
|---|---|---|
| M1 | **SEO regression.** Every legacy PHP page had its own `<title>` and meta description; the SPA has one static `<title>GIRA Institute</title>`, no description, no Open Graph, no per-route head management, no prerender. Public marketing pages are the ones that need this. | 28 PHP pages with meta tags vs `frontend/index.html` |
| M2 | **Declared fonts are never loaded.** `tailwind.config.js` names `Fraunces` and `Inter`; there is no `@font-face`, no `<link>` to Google Fonts, no local font files. Every page silently falls back to Georgia/system-ui, so the "editorial" design is not what ships. | grep for `fonts.googleapis`/`@font-face` → nothing |
| M3 | **Inconsistent network error handling.** 132 `fetch` calls, 74 `res.ok` checks, no shared client, no `AbortController`, no error boundary, silent `.catch(() => {})` in polling hooks. A 500 becomes "Unauthorized" or an empty card. | `api/admin.ts:62-65`, `hooks/useNotifications.ts:15` |
| M4 | **Accessibility gaps.** 2 `aria-label`s in 92 files, 0 `role="dialog"`, 0 `sr-only`, no skip link, no focus trap in modals, `aria-expanded` absent on the mobile nav. | grep counts |
| M5 | **Duplicated formatting.** RWF/date formatting is inlined in 7+ page files; there is no `utils/` or `lib/` layer. `api/admin.ts` is 729 lines and mixes types + 40 calls. | `src/` has no `utils`/`lib` |
| M6 | **`/api/search.php` still broken** (`services.title`, column is `name`) and still reachable, logging a fatal on every call. The new `api/public/search.php` is correct but silently swallows service-query failures. | `api/search.php:20` |
| M7 | **DB charset mismatch.** DSN has no charset and the connection runs `set names utf8` (3-byte) against `utf8mb4` tables. `Database::getConnection()` swallows PDO exceptions and returns `null`, which many endpoints do not check. | `config/database.php:12-18` |
| M8 | **`/admin/service-payments` hardcodes "Completed"** for every row while the query returns all statuses — mislabels any `pending`/`failed` payment. | `AdminServicePaymentsPage.tsx:95` |
| M9 | **PWA API caching rule only matches the dev origin** (`localhost/gira-institute/backend/api/`), so production gets no rule at all. Harmless today, misleading tomorrow. | `vite.config.ts:29` |
| M10 | **No engineering safety net**: no ESLint/Prettier config, no tests, no CI, no `.env` example. With 18k lines of React and a 70-endpoint PHP API, regressions are found by hand. | — |

---

## 7. Recommended plan (no code yet)

Ordered so each phase unblocks the next. Nothing here is a rewrite.

**Phase 0 — decisions (needs you)**
1. Deployment profile: app at alias root (`/gira-institute/`) or domain root with `/backend/`?
2. Which tree is production, and may the root PHP pages be deleted?
3. Is organic search / social sharing a requirement? (Decides whether M1 is "nice" or "must" and whether prerender/SSR is in scope.)
4. Are legacy PHP URLs to be 301-redirected to React routes, or kept alive during a transition?

**Phase 1 — deployment contract (B1, B2, B5, H1)**
- Set `base`, `VITE_BACKEND_BASE`, `VITE_API_BASE`, favicon via `BASE_URL`, PWA `start_url`/`scope`.
- Merge the utility-script deny list and `Options -Indexes` into the shipped `.htaccess` (or better: serve the SPA from its own directory so `dist/.htaccess` never replaces the PHP one).
- Add `uploads/.htaccess` denying PHP execution; deny `*error_log`; add `Options -Indexes`.
- Resolve `/admin` collision (separate SPA root, or remove/rename the legacy directory at cutover).
- Delete or archive the duplicate root tree; make `backend/` the single source.

**Phase 2 — data correctness (B3, H5)**
- Fix `orders.order_number` in `enroll.php`, `manager/dashboard.php`, `manager/orders.php`, `notifications.php` using the `invoice_number` pattern already proven elsewhere; fix the `CONCAT('o', id)` seed key.
- Produce one ordered migration baseline (`schema.sql` + numbered migrations) and remove runtime DDL from endpoints.
- Reconcile dumps (`gira_elearning (33).sql`, `…phase1.sql`, 9 loose SQL files) into that baseline.
- Exercise: register → enrol → order → invoice → manager dashboard → notification, against a real MySQL.

**Phase 3 — security (B4, H2, H3, H4, H6)**
- Filename extension allowlist + MIME/size checks on every upload; no PHP execution under `uploads/`.
- Make page guards return JSON 401/403 for API requests (or replace with `requireRoleJson()`), and add a global 401 → `/login?next=…` handler in the SPA.
- ~~Decide CSRF strategy~~ **DONE 2026-10-29** — both: the origin guard stays, and a session-bound token header now protects every mutating `api/` endpoint plus the legacy auth/checkout/payment/contact/request pages. Remaining: legacy `backend/admin/*.php` screens (see H3).
- Centralise cookie params (`secure` on when HTTPS, path `/`, lifetime), add idle timeout.
- Rate-limit login/register/contact; raise the password floor.

**Phase 4 — product & UX parity (M1–M5, M8)**
- Per-route title/meta (a tiny `useHead` hook or a pre-render step at build time for public pages).
- Load the two fonts (self-hosted, `font-display: swap`) or change the token names to what actually renders.
- Introduce a shared `apiClient` (single place for base URL, JSON, 401, abort) and a `utils/format.ts` for money/date.
- Error boundary + consistent loading/empty/error states; real dialog semantics and focus management.
- Fix the service-payments status label.

**Phase 5 — cutover**
- Smoke-test the 65 routes with three real accounts (student/manager/admin) on the production host.
- 301 legacy URLs (`/courses.php`, `/course/12`, …) to React equivalents if Phase 0 says so.
- Retire legacy portals; keep the certificate view/download/verify PHP renderers (documented as intentional hybrid).
- Tag a release so rollback is `git checkout <tag>` + copy, not "keep two trees".

---

## 8. Numbers (measured, not estimated)

| Metric | Value |
|---|---|
| React routes | 65 + `*` |
| React source | 92 files, 18,160 lines |
| PHP (backend tree, excl. vendor) | 341 files, 57,025 lines |
| JSON endpoints | 70 |
| `fetch` calls in `src` | 132 (74 `res.ok` checks) |
| Largest page | `HomePage.tsx` 599 lines; `AdminCourseBuilderPage.tsx` 560 |
| Largest API module | `admin.ts` 729 lines |
| Build | `tsc -b` 0 errors, `vite build` 0 errors, 65 precache entries, ~837 KiB |
| Root↔backend drift | 3 areas (`api/`, `includes/`, `login.php`) |

---

## 9. Verification log

Run in this audit:

- `npx tsc -b` → exit 0.
- `npx vite build` → exit 0, 65 precache entries.
- Inspected emitted `dist/index.html` (absolute `/assets` paths confirmed).
- Compared all 41 root PHP pages and 9 directories against `backend/` by SHA-256.
- Parsed `CREATE TABLE` from `gira_elearning (33).sql` and `gira_elearning_backup_phase1.sql`; cross-checked `orders`, `users`, `enrollments`, `services` columns against aliased SQL references in PHP.
- Read Apache `httpd-vhosts.conf` (alias + `Options Indexes` + `AllowOverride All`) and `DirectoryIndex` order.
- Counted upload/extension handling, origin-guard adoption, GET/`$_REQUEST` mutations, `aria-*`, fonts, error handling.

Not verified (no running stack): live request behaviour, MySQL data, the 65-route browser sweep, and whether the production database actually contains `orders.order_number` — if it does, B3 is a deployment-ordering risk rather than a live outage, and the dumps need regenerating.

---

## 10. Open questions

1. Which tree is deployed in production today — `/` or `/backend/`?
2. Target URL for the SPA: `https://…/` or `https://…/gira-institute/`?
3. Does the production DB have `orders.order_number`? (Determines whether B3 is live or latent.)
4. SEO/social sharing: required for public pages?
5. Should legacy URLs 301 to React, or stay reachable during a transition?
6. May the root-level PHP tree be deleted, keeping rollback in git only?
