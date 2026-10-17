# GIRA Institute — Frontend Migration Inventory

_Last verified: 2026-10-15 (repository scan of `main` @ `826d429`)._
_Canonical application: `backend/`. Root-level PHP files are the retained pre-migration copy (rollback path) and mirror `backend/` 1:1; classifications below apply to both copies unless noted._

Status legend: **MIGRATED** · **PARTIAL** · **NOT MIGRATED** · **BACKEND ONLY** · **UTILITY** · **SECURITY REVIEW**

---

## 1. Executive summary

| Area | React routes | Status |
|---|---|---|
| Public site | 16 routes (home, about, focus-areas, contact, services, service category/detail, products, publications + detail, privacy, search, courses + detail, login, register) | **MIGRATED** — missing: standalone support forms, rich service-request form, product purchase |
| Student portal | 12 routes (dashboard, my-courses, my-services, resources, zoom, chat, profile, certificates, orders, checkout, invoice, course player) | **MIGRATED** — missing: service payment, order cancel, quizzes in player |
| Admin portal | 22 routes | **MIGRATED** — missing: quiz authoring |
| Manager portal | 7 routes (incl. Settings, Step 50) | **MIGRATED** |

**7 user-facing workflows remain unmigrated or partial** (detailed in §4). All backend APIs, AJAX endpoints, and utility scripts stay PHP by design.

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
| `service-detail.php` | Service detail + request CTA | `/services/detail/:id` (submits `api/submit-request.php`) | MIGRATED (rich form fields partial — §4.3) |
| `publications.php` + `publication-detail.php` | Publications | `/publications`, `/publications/:id` | MIGRATED |
| `products.php` | Product catalog (legacy had add-to-cart → `checkout.php`) | `/products` → cart → `/checkout/products` (`api/product-checkout.php`) | MIGRATED (§4.4 closed) |
| `courses.php` + `course-detail.php` | Catalog + detail | `/courses`, `/courses/:id` | MIGRATED |
| `search.php` / `api/search.php` | Site search | `/search` (`api/public/search.php`) | MIGRATED — ⚠ legacy `api/search.php` errors in production log (`services.title` drift; §7) |
| `privacy-policy.php` | Privacy | `/privacy-policy` | MIGRATED |
| `login.php` / `register.php` / `logout.php` | Auth | `/login`, `/register`, `api/auth/*` | MIGRATED (legacy kept; `logout.php` weak invalidation — §7) |
| `student-support.php` | Public student support ticket form (POST) | — | **NOT MIGRATED** (§4.1) |
| `technical-support.php` | Public technical support form (POST) | — | **NOT MIGRATED** (§4.2) |
| `request-service.php` / `service-request.php` | Standalone service request form (title, description, requirements, urgency, budget, deadline) | — | **PARTIAL** — API accepts all fields; only title+description exposed via ServiceDetailPage (§4.3) |
| `service-payment.php` | Pay a service request (updates `service_requests.payment_status`, inserts `service_payments`) | — | **NOT MIGRATED** (§4.5) |
| `checkout.php` | Course + service + product order creation | `/checkout/:id` (course only) | **PARTIAL** — server trusts client `total_amount`, runs `ALTER TABLE` per request (§7); products/services not reachable from React (§4.4) |
| `course-access.php` | Enrolled-access gate redirector | superseded by `/learn/:courseId` + enrollment status | LEGACY — keep PHP |
| `preview-course.php` | 1-byte stub | — | DEAD FILE |
| `track.php`, `track-analytics.php`, `setup-analytics.php`, `setup-site-analytics.php` | Analytics pixel + one-time setup | internal | UTILITY / BACKEND ONLY |

## 3. Student portal (`backend/student/`)

| Legacy PHP | Purpose | React route | Status |
|---|---|---|---|
| `dashboard.php` / `dashboard-pro.php` | Student dashboard | `/dashboard` | MIGRATED |
| `my-courses.php` / `-pro`, `course.php`/`course-pro`/`course-viewer`/`course-reader`/`pdf-course`/`simple-course`/`structured-course`/`course-learning-auto`/`course-learning-advanced` | Course learning variants (two progress schemas, §6) | `/learn/:courseId` (`CoursePlayerPage` → `api/student/course-player.php`, `user_section_progress`) | MIGRATED (player); legacy variants remain for rollback — **do not delete** without approved schema consolidation |
| `my-services.php` / `-pro` | My service requests | `/my-services` | MIGRATED — **no pay action** (§4.5) |
| `orders.php` / `-pro`, `cancel-order.php` | Orders + cancel | `/orders` | **PARTIAL** — cancel not migrated (§4.6) |
| `invoice.php` | Order invoice | `/invoice/:id` | MIGRATED |
| `certificates.php` / `-pro`, `certificate-view/download/verify.php` | Certificates (Step 29 rewrite) | `/certificates`; view/download/verify remain PHP (session-auth, cert-number URLs) | MIGRATED (hybrid approved — PHP files are document renderers, keep) |
| `profile.php` / `-pro` | Profile | `/profile` | MIGRATED |
| `chat.php` | Student chat | `/chat` | MIGRATED |
| `resources.php`, `service-resources.php`, `share-resource.php`, `shared-resources.php`, `view-resource.php` | Course/service resources | `/resources` (`api/student/resources.php`) | MIGRATED (share/view helpers stay PHP) |
| `zoom-classes.php` | Zoom classes | `/zoom-classes` | MIGRATED |
| `get-lesson-content.php` | Lesson content (old `user_lesson_progress` schema) | — | LEGACY (§6) |

## 4. Confirmed migration gaps (work queue)

### 4.1 Student Support form — **NOT MIGRATED**
- Legacy: `student-support.php` — public form (name, email, subject?, message) POSTed to itself; stores ticket / emails.
- Needs: new JSON API `backend/api/public/support.php` + React page(s) at `/support` and `/technical-support` (shared form component, `type` field), footer links in `PublicLayout`.
- Verify: email sending via `includes/email.php` (PHPMailer), admin visibility of tickets (check table + admin surface).

### 4.2 Technical Support form — **NOT MIGRATED**
- Same shape as §4.1; combined into the same API/page pair with a support type.

### 4.3 Rich standalone Service Request — **PARTIAL**
- API `backend/api/submit-request.php` already accepts `service_id, title, description, requirements, urgency, budget_range, deadline`.
- React only exposes title+description from ServiceDetailPage. Add `/request-service` page with the full form (service picker via `api/public/services.php`), reusing the same endpoint.

### 4.4 Product purchase — **MIGRATED** ✅
- `ProductsPage` cart → `/checkout/products` (`ProductCheckoutPage`) → `api/product-checkout.php`.
- API mirrors `api/courses/enroll.php`: session auth, server-side total recompute from DB prices, transactional stock decrement (never oversells), inserts `product_orders` + `order_items`.
- Cart persists in `localStorage['gira_cart']`; cleared on successful order. Payment instructions + WhatsApp confirmation reuse `components/paymentMethods.ts` (shared with course checkout).
- Legacy `checkout.php` product branch remains for rollback; note it still runs its own (fixed) server-side recompute.

### 4.5 Service request payment — **NOT MIGRATED**
- Legacy `service-payment.php`: SELECT service_request + service price → POST payment_method → `UPDATE service_requests SET payment_status='paid'` + `INSERT INTO service_payments`.
- Needs: JSON API `backend/api/student/service-pay.php` (ownership-checked) + "Pay" action on `/my-services` for unpaid requests.

### 4.6 Order cancel — **NOT MIGRATED**
- Legacy `student/cancel-order.php` cancels own pending order.
- Needs: small API + cancel button on `/orders` (pending orders only, ownership-checked).

### 4.7 Quizzes — **NOT MIGRATED** (largest gap)
- Tables: `quiz_questions` (quiz_id, question, options, correct_answer), `quiz_results` (user_id, quiz_id, score, total_questions); a `quizzes` table keys `quiz_id`.
- Legacy take-flow: `ajax/submit_quiz.php` (scores server-side, saves result). Legacy authoring: hidden section in `admin/index.php` ("Manage Quizzes" — links are inert `#`).
- React: zero quiz support in `AdminCourseBuilderPage`, `api/admin/course-content.php`, `CoursePlayerPage`, `api/student/course-player.php`.
- Needs: quiz CRUD API (admin), builder UI section, quiz take/submit in CoursePlayerPage via new `api/student/quiz.php` (keep server-side scoring — never trust client scores). **No schema change required** — reuse existing tables.

## 5. Admin & manager portals

All 22 admin and 7 manager React routes map to legacy `admin/` + `manager/` pages (dashboard, orders, courses + builder, students, categories, analytics, settings, publications, team, banners, services, messages, service-requests, managers, enrollments, products, videos, resources, zoom, service-payments, chat; manager: dashboard, orders, students, enrollments, analytics, chat, settings). Classification of remaining admin PHP:

- **BACKEND ONLY** (keep): `api/admin/*` (22 JSON endpoints), `get-course-students.php`, `get-lesson-content.php`, `course-completion-handler.php`, `share-admin-resource.php`, `share-document.php`, `share-resources.php` (privileged share endpoints — see §7 review list).
- **LEGACY UI, superseded** (keep for rollback; do not link): `dashboard`, `orders`, `courses`, `course-add/edit`, `course-builder*`, `course-content*`, `course-progress-dashboard`, `students`, `enrollments`, `analytics`, `site-analytics`, `settings`, `publications`, `team`, `banners`, `services`, `service-add/edit`, `contact-messages`, `service-requests`, `service-payments`, `managers`, `products`, `product-orders`, `videos`, `resources`, `manage-resources`, `zoom-scheduler`, `chat`, `categories`, `index`, `login`, `includes/sidebar`.
- **UTILITY**: `check-permissions.php`, `debug.php`, `simple-content-extractor.php`.
- Quizzes: **NOT MIGRATED** admin authoring (§4.7).

## 6. Course-progress schemas (documented, unchanged)

- `user_section_progress` + `course_subheaders` — **active path** (React player via `api/student/course-player.php`; also legacy `course-learning.php`, `course-learning-pro.php`, certificates/my-courses "-pro" pages).
- `user_lesson_progress` + `user_chapter_progress` — legacy path (`student/course-learning-advanced.php`, `student/get-lesson-content.php`).
- **Decision: no merge without a separately approved migration plan.** React uses only the section-progress path.

## 7. Security review queue (verification from context-recovery audit)

| Severity | Finding | Location | Plan |
|---|---|---|---|
| CRITICAL | Unauthenticated admin reset scripts w/ hardcoded creds | `create-admin.php`, `reset-admin.php` (root + backend) | Delete after approval; scan production |
| HIGH | Checkout trusts client `total_amount` | `backend/checkout.php:110,180,213` | Server-side recompute from DB (Stage 6) |
| HIGH | `ALTER TABLE` executed per checkout request | `backend/checkout.php:17` | Replace with documented migration file + guarded check (needs approval to run DDL) |
| HIGH | No CSRF on login/register/checkout | `login.php`, `register.php`, `checkout.php` | Token issue + verify workstream |
| MEDIUM | CORS origin hardcoded `localhost:5177` | 43 files under `backend/api/` | Central config (dev origins only; production same-origin) |
| MEDIUM | `checkPermission()` grants managers all permissions | `includes/session.php` | Wire to `manager_permissions.php` |
| MEDIUM | `logout.php` incomplete invalidation | `logout.php` | Clear `$_SESSION`, expire cookie |
| LOW | `/gira/` hardcoded redirect | `api/submit-request.php:95` | Fix path |
| LOW | Production `services.title` schema drift | `api/search.php` (prod error_log) | Verify prod schema |
| REVIEW | Resource share endpoints | `share-*.php` family | Confirm authz before React exposure |

## 8. Utilities / scripts (must not become routes)

`test-*.php` (6), `setup-*.php` (2), `fix-*.php` (2), `update-manager-permissions.php`, `check-admin.php`, `track*.php`, `admin/check-permissions.php`, `admin/debug.php`, `admin/simple-content-extractor.php`, `classes/*.php`, `config/*.php`, `includes/*` (incl. `pdf-extractor.php`, `pdf-parser.php`, `document-processor.php`), `backend/migrations/`. **SECURITY REVIEW**: `create-admin.php`, `reset-admin.php`.

## 9. Route map (legacy URL → React route)

Legacy pretty URLs preserved by `.htaccess` (`/course/:id`, `/publication/:id`, `/service/:id`) remain functional. React canonical routes: see §2–§5. No SPA fallback is configured in Apache; the React app is served by the Vite dev server (5177) in development and by built `dist/` on production hosting. Old PHP URLs stay reachable until each replacement is verified and the cutover strategy is approved.

## 10. Staged plan (execution)

- **Stage 2** — Design-system foundation: audit tokens/components, reduced-motion + focus-visible, shared form primitives.
- **Stage 3** — Public gaps: Support + Technical Support pages + API; standalone Service Request page.
- **Stage 4** — Student gaps: service payment API + pay action; order cancel; (quiz player after authoring).
- **Stage 5** — Admin gaps: quiz authoring in course builder + API.
- **Stage 6** — Checkout integrity: server-side totals, ALTER TABLE → migration file, `/gira/` path fix.
- **Stage 7** — QA: `tsc`, `vite build`, routing/refresh checks, visual verification per page category, inventory update.

Progress: this document is the source of truth; update status cells as stages complete.
