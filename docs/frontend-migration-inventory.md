# GIRA Institute — Frontend Migration Inventory

_Last verified: 2026-10-19 (repository scan of `main`; §4 empty, Stage 6 integrity fixes applied, Stage 8 pre-launch blockers closed)._
_Canonical application: `backend/`. Root-level PHP files are the retained pre-migration copy (rollback path) and mirror `backend/` 1:1; classifications below apply to both copies unless noted._

Status legend: **MIGRATED** · **PARTIAL** · **NOT MIGRATED** · **BACKEND ONLY** · **UTILITY** · **SECURITY REVIEW**

---

## 1. Executive summary

| Area | React routes | Status |
|---|---|---|
| Public site | 19 routes (home, about, focus-areas, contact, services, service category/detail, request-service, products, publications + detail, privacy, search, support, technical-support, courses + detail, login, register) | **MIGRATED** |
| Student portal | 14 protected routes (dashboard, my-courses, my-services, resources, zoom, chat, profile, certificates, orders, course checkout, product checkout, invoice, service-pay, course player) | **MIGRATED** |
| Admin portal | 22 routes (services are now authored in-app — no link-outs to legacy PHP screens) | **MIGRATED** |
| Manager portal | 7 routes (incl. Settings, Step 50) | **MIGRATED** |

**No user-facing workflow remains unmigrated.** Everything from the original queue (§4) is live in React; the admin service editor (Step 52) closed the last link-out to a legacy CRUD screen. What remains is the security-review queue in §7 (CSRF, CORS centralisation, admin reset scripts). All backend APIs, AJAX endpoints, and utility scripts stay PHP by design.

---

## 2. Public pages

| Legacy PHP (`backend/…`) | Purpose | React route | Status |
|---|---|---|---|
| `index.php` | Homepage | `/` (`public/HomePage`) | MIGRATED |
| `about.php` | About | `/about` | MIGRATED |
| `focus-areas.php` | Research focus areas | `/focus-areas` | MIGRATED |
| `contact.php` | Contact form → contact_messages | `/contact` (submits `submitContact` → `api/public/contact.php`) | MIGRATED |
| `services.php` | Service catalog | `/services` | MIGRATED |
| `service-category.php` | Services in a category | `/services/:id` | MIGRATED |
| `service-detail.php` | Service detail + request CTA | `/services/detail/:id` (submits `api/submit-request.php`) | MIGRATED |
| `request-service.php` / `service-request.php` | Standalone service request (title, description, requirements, urgency, budget, deadline) | `/request-service` (full form → `api/submit-request.php`) | MIGRATED (§4.3) |
| `student-support.php` | Public student support ticket form | `/support` (`SupportPage variant="student"` → `api/public/support.php`) | MIGRATED (§4.1) |
| `technical-support.php` | Public technical support form | `/technical-support` (same component/API, `type=technical`) | MIGRATED (§4.2) |
| `service-payment.php` | Pay a service request (updates `service_requests.payment_status`, inserts `service_payments`) | `/service-pay/:id` (`api/student/service-pay.php`) | MIGRATED (§4.5) |
| `publications.php` + `publication-detail.php` | Publications | `/publications`, `/publications/:id` | MIGRATED |
| `products.php` | Product catalog (legacy had add-to-cart → `checkout.php`) | `/products` → cart → `/checkout/products` (`api/product-checkout.php`) | MIGRATED (§4.4) |
| `courses.php` + `course-detail.php` | Catalog + detail | `/courses`, `/courses/:id` | MIGRATED |
| `search.php` / `api/search.php` | Site search | `/search` (`api/public/search.php`) | MIGRATED — ⚠ legacy `api/search.php` errors in production log (`services.title` drift; §7) |
| `privacy-policy.php` | Privacy | `/privacy-policy` | MIGRATED |
| `login.php` / `register.php` / `logout.php` | Auth | `/login`, `/register`, `api/auth/*` | MIGRATED (legacy kept; `logout.php` weak invalidation — §7) |
| `checkout.php` | Course + service + product order creation | `/checkout/:id` (course), `/checkout/products` (products), `/service-pay/:id` (service) | MIGRATED — every branch recomputes totals server-side; legacy page retained for rollback |
| `course-access.php` | Enrolled-access gate redirector | superseded by `/learn/:courseId` + enrollment status | LEGACY — keep PHP |
| `preview-course.php` | 1-byte stub | — | DEAD FILE |
| `track.php`, `track-analytics.php`, `setup-analytics.php`, `setup-site-analytics.php` | Analytics pixel + one-time setup | `api/public/track.php` (SPA beacon) → `/admin/analytics` Website traffic tab | MIGRATED — legacy writers stay internal |

## 3. Student portal (`backend/student/`)

| Legacy PHP | Purpose | React route | Status |
|---|---|---|---|
| `dashboard.php` / `dashboard-pro.php` | Student dashboard | `/dashboard` | MIGRATED |
| `my-courses.php` / `-pro`, `course.php`/`course-pro`/`course-viewer`/`course-reader`/`pdf-course`/`simple-course`/`structured-course`/`course-learning-auto`/`course-learning-advanced` | Course learning variants (two progress schemas, §6) | `/learn/:courseId` (`CoursePlayerPage` → `api/student/course-player.php`, `user_section_progress`, quizzes via `api/student/quiz.php`) | MIGRATED (player); legacy variants remain for rollback — **do not delete** without approved schema consolidation. `course-viewer.php` and `course-learning-advanced.php` are now retired redirects to `course-pro.php` (see §6) |
| `my-services.php` / `-pro` | My service requests | `/my-services` | MIGRATED — Pay action routes to `/service-pay/:id` (§4.5) |
| `orders.php` / `-pro`, `cancel-order.php` | Orders + cancel | `/orders` | MIGRATED — cancel button for pending orders (§4.6, JSON residue noted) |
| `invoice.php` | Order invoice | `/invoice/:id` | MIGRATED |
| `certificates.php` / `-pro`, `certificate-view/download/verify.php` | Certificates (Step 29 rewrite) | `/certificates`; view/download/verify remain PHP (session-auth, cert-number URLs) | MIGRATED (hybrid approved — PHP files are document renderers, keep) |
| `profile.php` / `-pro` | Profile | `/profile` | MIGRATED |
| `chat.php` | Student chat | `/chat` | MIGRATED |
| `resources.php`, `service-resources.php`, `share-resource.php`, `shared-resources.php`, `view-resource.php` | Course/service resources | `/resources` (`api/student/resources.php`) + per-request files on `/my-services` (`api/student/service-resources.php`) | MIGRATED — admin-delivered documents/videos/links and service deliverables |
| `zoom-classes.php` | Zoom classes | `/zoom-classes` | MIGRATED |
| `submit_quiz.php` (legacy `ajax/`) | Server-scored quiz submission | `/learn/:courseId` (`QuizPanel` → `api/student/quiz.php`) | MIGRATED (§4.7) |
| `get-lesson-content.php` | Lesson content (old `user_lesson_progress` schema) | — | LEGACY (§6) |

## 4. Migration gaps — all closed

The original work queue is empty. Each entry keeps its final state plus any deliberate PHP residue.

### 4.1 Student Support form — **MIGRATED** ✅
- Legacy `student-support.php` → `/support`; submits to `backend/api/public/support.php` with `type=student`.
- One `SupportPage` component serves both forms via a `variant` prop; links live in `PublicLayout` (footer + support menu).

### 4.2 Technical Support form — **MIGRATED** ✅
- Same page/API pair with `type=technical` → `/technical-support`.

### 4.3 Rich standalone Service Request — **MIGRATED** ✅
- `/request-service` (`ServiceRequestPage`) exposes the full form: service picker (`api/public/services.php`), title, description, requirements, urgency, budget range, deadline → `api/submit-request.php`.
- `api/submit-request.php` returns `service_request_id` and `order_id`, and its `redirect` now points at the React route `/service-pay/:id` (the hardcoded `/gira-institute/checkout.php` hop is gone). `ServiceDetailPage` navigates in-app instead of reloading, and the `/request-service` success state offers **Pay Now**.

### 4.4 Product purchase — **MIGRATED** ✅
- `ProductsPage` cart → `/checkout/products` (`ProductCheckoutPage`) → `api/product-checkout.php`.
- API mirrors `api/courses/enroll.php`: session auth, server-side total recompute from DB prices, transactional stock decrement (never oversells), inserts `product_orders` + `order_items`.
- Cart persists in `localStorage['gira_cart']`; cleared on successful order. Payment instructions + WhatsApp confirmation reuse `components/paymentMethods.ts` (shared with course checkout).
- Legacy `checkout.php` product branch remains for rollback; it also recomputes prices server-side.

### 4.5 Service request payment — **MIGRATED** ✅
- `api/student/service-pay.php` (ownership-checked, amount read from the service record, updates `service_requests.payment_status`, inserts `service_payments`) + `/service-pay/:id` (`ServicePayPage`); "Pay" action on `/my-services` for unpaid requests.

### 4.6 Order cancel — **MIGRATED** ✅ (JSON residue)
- `/orders` cancels pending orders only, with confirmation, calling `cancelOrder()` in `api/student.ts`.
- **Residue:** that helper still posts to the legacy JSON endpoint `backend/student/cancel-order.php` (session-authed, ownership-checked, returns JSON) rather than `backend/api/student/*`. Behaviour is correct; fold it into the API tree when that file is next touched.

### 4.7 Quizzes — **MIGRATED** ✅
- Tables (as in the live schema): `quizzes`, `quiz_questions`, `quiz_answers`, `user_quiz_attempts`. No schema change was required.
- Admin authoring: `api/admin/quizzes.php` (`save_quiz`, `save_questions`, `delete_quiz`) + `QuizEditor` inside `AdminCourseBuilderPage` — per-lesson quiz with title, passing score, max attempts, time limit, and questions whose answers are flagged correct.
- Student taking: `api/student/quiz.php` + `QuizPanel` in `CoursePlayerPage` — questions are served without correctness flags, scoring happens server-side, attempts are counted from `user_quiz_attempts`, and the pass/fail result comes back from the server.
- Legacy `admin/index.php` "Manage Quizzes" (inert `#` links) and `ajax/submit_quiz.php` are superseded.

## 5. Admin & manager portals

All 22 admin and 7 manager React routes map to legacy `admin/` + `manager/` pages (dashboard, orders, courses + builder, students, categories, analytics, settings, publications, team, banners, services, messages, service-requests, managers, enrollments, products, videos, resources, zoom, service-payments, chat; manager: dashboard, orders, students, enrollments, analytics, chat, settings). Classification of remaining admin PHP:

- **BACKEND ONLY** (keep): `api/admin/*` (25 JSON endpoints), `get-course-students.php`, `get-lesson-content.php`, `course-completion-handler.php`, `share-admin-resource.php`, `share-resources.php` (privileged share endpoints, superseded by `api/admin/resources.php` and `api/admin/service-resources.php`). `share-document.php` is retired: its `shared_documents` table does not exist and the file is corrupted.
- **LEGACY UI, superseded** (keep for rollback; do not link): `dashboard`, `orders`, `courses`, `course-add/edit`, `course-builder*`, `course-content*`, `course-progress-dashboard`, `students`, `enrollments`, `analytics`, `site-analytics`, `settings`, `publications`, `team`, `banners`, `services`, `service-add/edit`, `contact-messages`, `service-requests`, `service-payments`, `managers`, `products`, `product-orders`, `videos`, `resources`, `manage-resources`, `zoom-scheduler`, `chat`, `categories`, `index`, `login`, `includes/sidebar`.
- **UTILITY**: `check-permissions.php`, `debug.php`, `simple-content-extractor.php`.
- **Service authoring (Step 52)**: `AdminServicesPage` now creates and edits services in-app through `api/admin/services.php` (validated POST, single-record GET, permission `manage_services` for managers). `admin/service-add.php` / `admin/service-edit.php` stay as rollback only — nothing in React links to them.
- **Quiz authoring**: `QuizEditor` in `AdminCourseBuilderPage` (§4.7).

## 6. Course-progress schemas (documented, unchanged)

- `user_section_progress` + `course_subheaders` — **active path** (React player via `api/student/course-player.php`; also legacy `course-learning.php`, `course-learning-pro.php`, certificates/my-courses "-pro" pages).
- `user_lesson_progress` + `user_chapter_progress` + `user_module_progress` — **do not exist on any installed database**. The two screens written against them (`student/course-learning-advanced.php`, `student/course-viewer.php`, plus the `backend/student/` mirrors) fataled on every open and were linked from nowhere, so on 2026-10-29 they were **retired as redirects to `course-pro.php`** rather than given a third progress model. `student/course-learning-auto.php` followed for the same reason: its whole UI came from `api/content-api.php`, which served a module → unit → header model the schema never had. `student/get-lesson-content.php` now reads `user_section_progress` like every other reader.
- **Decision: no merge without a separately approved migration plan.** React uses only the section-progress path.

## 7. Security review queue (verification from context-recovery audit)

| Severity | Finding | Location | Plan |
|---|---|---|---|
| CRITICAL | Unauthenticated admin reset scripts w/ hardcoded creds | `create-admin.php`, `reset-admin.php` (root + backend) | **FIXED** — all four copies deleted; the remaining maintenance/`test-*`/`setup-*`/`fix_*` scripts are refused over HTTP by a `FilesMatch` deny in both `.htaccess` files (verified 403). ⚠ Production may still hold copies — check the deployed tree |
| HIGH | Checkout trusts client `total_amount` | `backend/checkout.php` | **FIXED** — all three branches recompute from DB prices; the posted total is ignored |
| HIGH | `ALTER TABLE` executed per checkout request | `backend/checkout.php` | **FIXED** — replaced by a `SHOW COLUMNS` guard + `backend/migrations/001_checkout_enrollment_columns.sql` |
| HIGH | No CSRF on login/register/checkout | `login.php`, `register.php`, `checkout.php` | **FIXED** — Stage 9 added the origin guard inside `cors()`; the 2026-10-29 pass added per-session synchronizer tokens on top. Every mutating `api/` endpoint is enforced in `cors()` and again by script path in `includes/session.php`; `api/auth/csrf.php` issues the token, login/register rotate it, logout destroys the session. The SPA attaches it in the fetch interceptor (with one retry on rotation); legacy auth/checkout/payment/contact/request pages render `_csrf` and load `assets/js/csrf.js` for their existing fetch/XHR calls. Every mutating legacy screen under `admin/` and `student/` (both trees) now calls `gira_csrf_require()` immediately after its session include and loads the token bridge before `</head>`, so their forms and fetch calls carry `_csrf` / `X-CSRF-Token`. The three header-less handlers (`course-completion-handler`, `share-admin-resource`, `simple-content-extractor`) enforce the header in JSON mode. A write from a foreign Origin is refused inside `gira_csrf_require()` as well, so no legacy screen relies on the cookie alone |
| MEDIUM | CORS origin hardcoded `localhost:5177` | 47 files under `backend/api/` | **FIXED** — all 49 API entry points call `cors()` from `backend/config/cors.php`; the allowlist comes from `GIRA_ALLOWED_ORIGINS` (comma-separated), defaulting to the two loopback dev origins. Unlisted origins get no `Access-Control-Allow-Origin`; credentials are only granted to listed origins; `cors()` answers preflight itself with 204 |
| HIGH | SPA unreachable on any host but the dev server | 54 hardcoded `/gira-institute/backend` literals across 45 frontend files; no SPA fallback | **FIXED** — `src/api/config.ts` holds `BACKEND_ROOT`/`API_ROOT` (default `/backend`, domain-root profile), overridable with `VITE_BASE`/`VITE_BACKEND_BASE` at build time; `frontend/public/.htaccess` ships into `dist/` with the deep-link fallback, the maintenance-script denials, `Options -Indexes`, and SPA-first routing for bare `/admin`, `/student`, `/manager` (§9) |
| MEDIUM | `checkPermission()` grants managers all permissions | `includes/session.php` | **PARTIAL** — new JSON APIs enforce `hasPermission()` from `includes/manager_permissions.php` (e.g. `api/admin/services.php` requires `manage_services`); legacy `checkPermission()` still permissive |
| MEDIUM | `logout.php` incomplete invalidation | `logout.php`, `backend/logout.php` | **FIXED (Stage 8)** — `api/auth/logout.php` does `session_unset()` + `session_destroy()` and deletes the cookie; both legacy copies clear the session and its cookie too |
| LOW | `/gira/` hardcoded redirect | `api/submit-request.php` | **FIXED** — returns the SPA route `/service-pay/:id` |
| LOW | Production `services.title` schema drift | `api/search.php` (prod error_log) | **FIXED (Stage 9)** — selects `name AS title` / `base_price AS price`, wrapped in try/catch |
| REVIEW | Resource share endpoints | `share-*.php` family | **CLOSED 2026-10-29** — React uses the new JSON APIs (`api/admin/resources.php`, `api/admin/service-resources.php`), which enforce `apiRequireRole(['admin'])`, validate the student/request relationship and store uploads through the shared allowlist helper. The legacy `share-*.php` screens remain rollback-only. |

## 8. Utilities / scripts (must not become routes)

`test-*.php` (6), `setup-*.php` (2), `fix-*.php` (2), `update-manager-permissions.php`, `check-admin.php`, `track*.php`, `admin/check-permissions.php`, `admin/debug.php`, `classes/*.php`, `config/*.php`, `includes/*` (incl. `pdf-extractor.php`, `pdf-parser.php`, `document-processor.php`), `backend/migrations/`.

**Retired 2026-10-29** (each answers 410 with a message; no SQL, no writes): `admin/simple-content-extractor.php` (uploaded straight into `course_units.module_id` / `course_headers.unit_id` / `course_modules.content`, none of which exist), `api/content-api.php` (the module → unit → header reader for the same model) and `api/mark-downloaded.php` (`shared_documents`). Both `api/` stubs and their `backend/` mirrors are byte-identical, and `backend/tools/schema-check.php` no longer needs an exemption list for them.

These must not become routes, and nothing in the React app links to them. A `<FilesMatch>` deny in both root and `backend/.htaccess` refuses the maintenance, debug and test scripts over HTTP (verified 403); they remain runnable from the CLI. **Removed:** `create-admin.php`, `reset-admin.php` (root + backend), which reset the admin password with no authentication.

## 9. Route map (legacy URL → React route) and deployment

Legacy pretty URLs preserved by `.htaccess` (`/course/:id`, `/publication/:id`, `/service/:id`) remain functional. React canonical routes: see §2–§5. Old PHP URLs stay reachable until each replacement is verified and the cutover strategy is approved.

### Deploying the built SPA

1. `npm run build` in `frontend/`. `dist/` contains `index.html`, hashed assets, the PWA `sw.js` and the `.htaccess` from `frontend/public/`.
2. Copy `dist/*` to the document root that serves the site. The shipped `.htaccess` rewrites every unmatched path to `index.html` (deep links such as `/admin/orders` or `/learn/12`), while real files, `sw.js`, and anything under `backend/` are served untouched. It sets no `RewriteBase`, so it works at a domain root or under `/gira-institute/`; it also repeats the security headers from the repository root `.htaccess`, so replacing that file during a copy does not drop them. Requires `mod_rewrite` and `AllowOverride All`.
3. Base URLs are build-time settings. Defaults are `/gira-institute/backend` (files, certificates) and `/gira-institute/backend/api` (JSON). To serve the API elsewhere:

   ```bash
   VITE_BACKEND_BASE=https://gira.example.com/backend npm run build
   VITE_API_BASE=https://api.gira.example.com npm run build   # only if the API is on its own host
   ```

4. Allow the SPA's origin on the API side with `GIRA_ALLOWED_ORIGINS` (set it in the vhost or the process environment, not in a tracked file). When it is set, the loopback dev origins are *not* implicitly allowed.
5. The React app and the PHP API on one origin need no CORS configuration at all — no `Origin` header is sent, so no CORS headers are returned.

Not yet done for cutover: no 301s from the legacy PHP URLs to their React equivalents, and the root `.htaccess` still rewrites `/course/:id` etc. to the PHP pages. Also, the served app must be tested after being placed *beside* the root-level PHP files: `index.php` would win over `index.html` on a default Apache `DirectoryIndex`.

## 10. Staged plan (execution)

- **Stage 2** — Design-system foundation: audit tokens/components, reduced-motion + focus-visible, shared form primitives.
- **Stage 3** — Public gaps: Support + Technical Support pages + API; standalone Service Request page. ✅ done
- **Stage 4** — Student gaps: service payment API + pay action; order cancel; quiz player. ✅ done
- **Stage 5** — Admin gaps: quiz authoring in course builder + API; in-app service authoring. ✅ done
- **Stage 6** — Checkout integrity: server-side totals ✅, `ALTER TABLE` → migration file ✅, `/gira/` path fix ✅.
- **Stage 7** — QA: `tsc`, `vite build`, routing/refresh checks, visual verification per page category, inventory update. Ongoing per change.
- **Stage 8** — Pre-launch blockers: admin reset scripts deleted + utility scripts denied ✅; central `cors()` allowlist ✅; SPA fallback `.htaccess` ✅; build-time base URLs ✅. Remaining: CSRF on login/register/checkout, legacy `logout.php` invalidation, production scan for the deleted scripts.

Progress: this document is the source of truth; update status cells as stages complete.
