# GIRA — Page completion status

_Audited 2026-10-19 against `frontend/src` at `911b99d` (working tree clean)._
_Method: static audit of every route, page, API module and PHP endpoint, plus `php -l` over the backend API tree. Runtime evidence is limited to the passes listed in §6._

**Definition used here.** A page is *finished* when it is routed, every endpoint it calls exists and handles the HTTP methods it sends, its primary actions (create/edit/delete/submit/pay) complete against real tables, and it holds no placeholder UI. *Finished, read-only* means the page intentionally has no mutations. *Unfinished* means a user can reach the page but cannot complete the job it advertises, or the page/route does not exist at all.

## Headline

| Area | Routes | Finished | Unfinished |
|---|---|---|---|
| Public site | 21 | 21 | — |
| Student portal | 14 | 14 | — (U1 closed) |
| Admin portal | 23 | 23 | — (U1 closed; `/admin/product-orders` added) |
| Manager portal | 7 | 7 | — |
| **Total** | **65 (+ `*` NotFound)** | **65** | **0 feature gaps (U1–U3 closed)** |

> **Update, 2026-10-19 — U3 and U5 closed.** `/terms` and `/cookies` are real routes with content that matches how the site actually behaves, and the footer links point at them. On the security side: a shared same-origin guard now protects the six endpoints that had no CSRF check, both legacy `logout.php` copies clear the session and its cookie, and `checkPermission()` no longer grants managers every module. See §5.

> **Update, 2026-10-19 — U2 closed.** The Credit / Debit Card option is gone from all three checkout flows; only Mobile Money and Bank Transfer (both manual, WhatsApp-confirmed) are offered, and the three order APIs reject any other method. See §5.

> **Update, 2026-10-19 — U1 closed.** Product orders are now first class: `api/admin/product-orders.php` (list/filter/summary + fulfilment, payment, shipping and notes updates), `/admin/product-orders` in the admin sidebar, product purchases merged into the student order feed, and product invoices at `/invoice/:id?type=product`. Verified against a live MySQL instance with seeded orders; see §6.

> **Update, 2026-10-21 — Stage 9/10 (independent-audit fixes).** The 2026-10-20 audit
> (`docs/react-migration-audit-2026-10-20.md`) found four launch blockers plus a
> stack of security and deployment issues. All are now closed in code:
>
> - **B3 schema drift.** `orders.order_number` did not exist (`invoice_number`
>   does). Fixed in `api/courses/enroll.php` (insert), `api/manager/dashboard.php`,
>   `api/manager/orders.php` and `api/student/notifications.php` (reads, via
>   `COALESCE(invoice_number, CONCAT('ORD-', LPAD(id,6,'0')))`); the notification
>   seeding also stopped writing a fake `id` of 0 and is parameterized and
>   try/catch-wrapped. `api/search.php` no longer selects the drifted
>   `services.title`. Course checkout now inserts `enrollments.status='pending'`
>   (gated until a manager confirms payment); the enum member is added by
>   `backend/migrations/002_*`.
> - **B4 upload hardening.** All five admin uploads route through the new shared
>   `includes/upload.php` (extension allowlist, never-executable blocklist, 25 MB
>   cap, `getimagesize` for images, random names). `backend/uploads/.htaccess`
>   refuses PHP execution and directory listings.
> - **H2 JSON guards.** New `apiRequireLogin()` / `apiRequireRole()` answer
>   401/403 as JSON; all 13 API endpoints that used the redirecting page guards
>   were converted. `api/preview-api.php` (course content) now requires login +
>   enrolment — it previously served paid content to anyone.
> - **H3 CSRF.** The origin guard now runs automatically inside `cors()` for
>   every POST/PUT/PATCH/DELETE across the API, not just five endpoints.
> - **H4/H6 session & brute force.** Cookie params are centralized in
>   `includes/session.php` (path `/`, `secure` auto-detected); login/register
>   reuse it. Login is throttled (8 failures/15 min per email+IP,
>   `includes/login-throttle.php` + migration 003, graceful if the table is
>   missing), the password floor is 8 characters, and legacy hashes are
>   rehashed on login.
> - **B1/B2/B5 deployment contract.** Vite `base` is configurable
>   (`VITE_BASE`), the API default is now `/backend` (domain-root profile) with
>   `/gira-institute` for the subdirectory profile via `VITE_BACKEND_BASE`;
>   the dev proxy uses the same `/backend` paths; PWA `start_url`/`scope` follow
>   `base` and the API runtime cache was removed (per-user data must never be
>   cached by URL). The shipped `dist/.htaccess` now repeats the maintenance
>   script denials, denies `.sql`/`error_log`, disables directory listings,
>   routes bare `/admin` (and `/student`, `/manager`) to the SPA ahead of the
>   legacy `admin/` directory, and puts `index.html` first in `DirectoryIndex`.
>   The favicon is the bundled SVG via `%BASE_URL%`.
> - **Frontend resilience.** A global fetch guard adds same-origin
>   `credentials: 'include'` and turns any 401 (outside login/register) into a
>   logout → redirect-to-login; an `ErrorBoundary` replaces white-screen
>   crashes; `usePageMeta` gives every public/portal route a real `<title>` and
>   description (index.html gained static meta/OG as a baseline);
>   `/admin/service-payments` now renders the actual status instead of a
>   hardcoded "Completed"; shared `utils/format.ts` (RWF/date) is used by the
>   order feed.
>
> Verification for this update: `php -l` over `backend/api` + `includes` +
> `config` (69 files, 0 failures); `tsc -p` for both TS projects (0 errors);
> `vite build` (exit 0, 65 precache entries); built shell inspected (no
> hardcoded `/gira-institute` asset paths). Not exercised at runtime: the
> throttled-429 path and the cross-origin 403 path need a live Apache + MySQL.

Cross-checks that passed:

- **65 distinct API endpoints** referenced from `frontend/src` — every one resolves to an existing file under `backend/api/`.
- **Method coverage** — 66 `fetch` calls checked; the method each page sends (`GET/POST/PUT/DELETE`) is handled by the target PHP file. No mismatches.
- **Dead internal links** — 0 `Link`/`navigate()` targets without a route.
- **Orphan pages** — 0 files under `src/pages` are unreferenced.
- **PHP syntax** — `php -l` over `backend/api`, `backend/includes`, `backend/config`: 81 files, 0 failures.

## 1. Public site — 21/21 finished

| Route | Page | Data | Notes |
|---|---|---|---|
| `/` | `public/HomePage` | `api/public/home.php` | banners, hero videos, services, courses |
| `/about` | `public/AboutPage` | `api/public/about.php` | team grid is data-driven (`team_members`) |
| `/focus-areas` | `public/FocusAreasPage` | static `AREAS` array | authored content, no admin editor (by design) |
| `/contact` | `public/ContactPage` | `api/public/contact.php` | writes `contact_messages` |
| `/services` | `public/ServicesPage` | `api/public/services.php` | |
| `/services/:id` | `public/ServiceCategoryPage` | `api/public/service-category.php` | |
| `/services/detail/:id` | `public/ServiceDetailPage` | `api/public/service-detail.php` | request CTA → `api/submit-request.php` |
| `/request-service` | `public/ServiceRequestPage` | `api/public/services.php`, `api/submit-request.php` | full form + pay CTA |
| `/support`, `/technical-support` | `public/SupportPage` | `api/public/support.php` | one component, `variant` prop |
| `/products` | `public/ProductsPage` | `api/public/products.php` | cart → `/checkout/products` |
| `/publications`, `/publications/:id` | `Publications*` | `api/public/publications.php`, `publication-detail.php` | |
| `/courses`, `/courses/:id` | `CoursesPage`, `CourseDetailPage` | `api/courses/index.php`, `detail.php` | list via `hooks/useCourses` |
| `/search` | `public/SearchPage` | `api/public/search.php` | `services` query is wrapped in `try/catch`; uses `services.name`, not the drifted `title` |
| `/privacy-policy` | `public/PrivacyPolicyPage` | static | content is real and complete |
| `/terms` | `public/TermsPage` | static | U3 — terms match the real flows (manual Mobile Money / Bank Transfer, 30-day course refund, Rwanda law) |
| `/cookies` | `public/CookiesPage` | static | U3 — lists the actual `PHPSESSID` cookie, the `gira_cart` entry and the offline cache; states that no analytics/ad cookies exist |
| `/login`, `/register` | `LoginPage`, `RegisterPage` | `api/auth/*` | see U5 |

## 2. Student portal — 13/14 finished

| Route | Page | Endpoint(s) | Status |
|---|---|---|---|
| `/dashboard` | `DashboardPage` | `api/student/dashboard.php` | finished |
| `/my-courses` | `MyCoursesPage` | `api/student/my-courses.php` | finished |
| `/my-services` | `student/MyServicesPage` | `api/student/my-services.php` | finished (pay CTA) |
| `/resources` | `student/StudentResourcesPage` | `api/student/resources.php` | finished (share + download, approval state) |
| `/zoom-classes` | `student/StudentZoomClassesPage` | `api/student/zoom-classes.php` | finished (accept/decline/join) |
| `/chat` | `student/StudentChatPage` | `api/student/chat.php` | finished (4s poll, send) |
| `/profile` | `ProfilePage` | `api/student/profile.php` | finished |
| `/certificates` | `CertificatesPage` | `api/student/certificates.php` + view/download PHP renderers | finished (hybrid by design) |
| `/orders` | `StudentOrdersPage` | `api/student/orders.php` | finished — unified feed of course **and** product purchases |
| `/invoice/:id` | `student/StudentInvoicePage` | `api/student/invoice.php` | finished — course and `?type=product` store invoices |
| `/checkout/:id` | `CheckoutPage` | `api/courses/enroll.php` | finished — Mobile Money / Bank Transfer only (U2 closed) |
| `/checkout/products` | `ProductCheckoutPage` | `api/product-checkout.php` | finished — success screen links to the invoice and order history |
| `/learn/:courseId` | `CoursePlayerPage` | `api/student/course-player.php`, `quiz.php` | finished (sections, quizzes server-scored) |
| `/service-pay/:id` | `ServicePayPage` | `api/student/service-pay.php` | finished — Mobile Money / Bank Transfer only (U2 closed) |

## 3. Admin portal — 22/22 pages finished

Dashboard, orders, courses, course builder, students, categories, analytics, settings, publications, team, banners, services, messages, service-requests, managers, enrollments, products, videos, resources, zoom, service-payments, chat.

Notable:

- **`/admin/services`** does full CRUD in-app (`api/admin/services.php`), so `admin/service-add.php` / `service-edit.php` are rollback-only.
- **`/admin/courses/:id`** carries chapters, lessons and the quiz editor (`api/admin/course-content.php`, `quizzes.php`).
- **`/admin/service-payments`** is read-only by design, but the status column is hardcoded to "Completed" for every row while the query returns all statuses (`AdminServicePaymentsPage.tsx`). Latent today — every inserted payment is `completed` — but it will mislabel a `pending`/`failed` row the moment one exists.
- **`/admin/product-orders`** lists store purchases with line items, KPI summary, search/filters, and updates fulfilment status, payment status, shipping address and internal notes (advancing a paid `pending` order to `processing` and notifying the buyer).

## 4. Manager portal — 7/7 finished

Dashboard, orders, students, enrollments, analytics, chat, settings. Students/orders are read-scoped; settings reuses `api/admin/settings.php` for the profile/password actions.

## 5. Unfinished

### U1 — Product orders are a dead end — **CLOSED 2026-10-19**

Closed by:

- **`backend/api/admin/product-orders.php`** — paginated list (search across order number, customer and product name; fulfilment and payment filters), per-order line items, KPI summary, and `POST` updates for `status`, `payment_status`, `shipping_address` and `notes`. Marking a pending order paid advances it to `processing` and notifies the buyer.
- **`/admin/product-orders`** — `AdminProductOrdersPage` in the dark admin design, linked from the sidebar under Products, with a detail/update modal showing line items and shipping data.
- **`api/student/orders.php`** — one paginated feed (`UNION ALL` of `orders` + `product_orders`) with `kind`, line items, fulfilment status and per-type summary counts.
- **`api/student/invoice.php`** — `?type=product` returns store invoices with line items, shipping address and fulfilment stage; cross-user access returns 404.
- **`/orders` and `/invoice/:id`** render both purchase types; `/checkout/products` success screen links straight to the new invoice.

Discovered while wiring this up (fixed): the live `orders` table has **no `order_number`** column — it uses `invoice_number`. `api/student/orders.php`, `api/student/invoice.php` and the notification block in `api/admin/orders.php` all selected `o.order_number` and would fail on this schema. They now use `COALESCE(invoice_number, CONCAT('ORD-', LPAD(id, 6, '0')))`.

Also discovered: older installs store notifications as `title/message/related_id/related_type` (with `type` as an ENUM) rather than the canonical `title/body/link`. `includes/notify.php` now writes to whichever shape exists, and both order endpoints use it.

### U2 — Card payments are advertised but not implemented — **CLOSED 2026-10-19**

No gateway was available, so the card option was removed rather than left selectable. Mobile Money and Bank Transfer are instructions + WhatsApp confirmation, which is the real (manual) payment process, and they are now the only methods offered.

Closed by:

- **`components/paymentMethods.ts`** — card entry deleted; the file now states that a card option must not be re-added until a gateway can complete the payment.
- **`/checkout/:id`** — `CheckoutPage` no longer keeps its own copy of the method list (it had already drifted to the key `credit_card`, which no backend accepts); it imports the shared `PAYMENT_METHODS`, so one list now drives course and product checkout.
- **`/checkout/products`** — `ProductCheckoutPage` inherits the shared list; the now-dead `method === 'card'` submit guard is removed.
- **`/service-pay/:id`** — the misleading "Card / Online — secure online payment" entry is gone (it recorded an `online` payment and left verification to staff, exactly like the other two methods).
- **APIs** — `api/courses/enroll.php`, `api/product-checkout.php` and `api/student/service-pay.php` accept only `mobile_money` and `bank_transfer`; anything else returns 400 instead of being stored. `product-checkout.php` previously coerced an unknown method to `mobile_money` silently.

Not changed: the legacy PHP screens `backend/checkout.php` and `backend/service-payment.php` still show a card radio ("Visa, Mastercard accepted") with a "still under development" note. They are pre-SPA pages, linked only from other legacy PHP pages, not from the React app. Remove them when the legacy tree is retired.

### U3 — Terms and Cookies pages missing — **CLOSED 2026-10-19**

`PublicLayout` footer rendered `<a href="#">Terms</a>` and `<a href="#">Cookies</a>` next to a working `/privacy-policy` link. Closed by:

- **`pages/public/TermsPage.tsx`** and **`pages/public/CookiesPage.tsx`** — same hero + section layout as `PrivacyPolicyPage`, authored against how the site really behaves rather than boilerplate: the terms describe the manual Mobile Money / Bank Transfer payment flow (card payments are not offered), the 30-day course refund advertised at checkout, stock reservation, certificate non-transferability and Rwandan law; the cookies page names the only two things the site stores (`PHPSESSID`, HttpOnly + SameSite=Lax, and the `gira_cart` local-storage cart) plus the offline app cache, and states there are no analytics or advertising cookies — which is true: the project loads no tracking scripts.
- **Routes** — `/terms` and `/cookies` added under `PublicLayout` in `App.tsx`; footer links replaced with real `Link`s.

### U4 — "Team information coming soon" on `/about` — **not a code gap (confirmed 2026-10-19)**

Not a code gap: the grid renders `team_members` from `api/public/about.php`, and `is_future` members intentionally render as "Coming Soon" cards. The empty-state string only appears when no active members are published — fill it from `/admin/team`.

Confirmed against the live endpoint in this pass: `api/public/about.php` returns 4 team members, all `is_future: false`, so `/about` shows a populated grid today and the empty state is not reachable with current data.

### U5 — Security items that gate launch — **CLOSED 2026-10-19**

All three items are fixed:

- **CSRF / origin check — `backend/includes/origin-guard.php` (new).** A request is trusted when it carries no `Origin` at all, when the `Origin` is in `GIRA_ALLOWED_ORIGINS` (the Vite dev server locally), or when its host and port match the request's own `HTTP_HOST` — with `X-Forwarded-Proto` / `X-Forwarded-Port` honoured so a TLS-terminating proxy is not mistaken for a foreign site. Anything else gets 403 before the handler touches the database. It is wired into the six endpoints the audit named: `api/auth/login.php`, `api/auth/register.php`, `api/courses/enroll.php`, `api/product-checkout.php`, `api/submit-request.php` and legacy `backend/checkout.php`. This is a server-side check on top of the SameSite=Lax cookies, not a replacement for them.
- **Legacy `logout.php`** (root and `backend/`) now clear `$_SESSION`, delete the session cookie and then destroy the session; `api/auth/logout.php` additionally deletes the cookie.
- **`checkPermission()`** in `includes/session.php` delegates to `hasPermission()` for managers instead of returning `true` for every module. It has no callers in the tree — every legacy admin screen already used `requirePermission()`/`hasPermission()` — so this closes the documented over-grant without changing any reachable behaviour.

Open by choice: these are origin checks, not per-session CSRF tokens. Tokens would also cover clients that strip `Origin`; they require a hidden field or header on every mutating form, so the origin check is the proportionate first fix for this codebase.

## 6. How this was verified / limitations

Verified in the original audit: route/link/orphan graph, endpoint existence for 65 endpoints, HTTP-method coverage for 66 calls, `php -l` on 81 backend files, and the source facts cited in U2/U3/U5.

Verified for U2 (2026-10-19):

- `grep` for `Credit / Debit Card`, `Visa`, `Mastercard`, `card payment` and `credit_card` across `frontend/src` returns nothing; the surviving `online` hits are course/service *delivery modes*, not payment methods. A grep of the production build (`dist/assets`) also finds no card copy.
- `tsc -b` + `vite build` exit 0 (twice: before and after the admin label tweak).
- `php -l` clean on the three changed endpoints.
- Served the backend with PHP's built-in server and posted a card method to each endpoint: all three respond `401` unauthenticated, i.e. they load and run without a fatal before the method check.

Not exercised at the time: the new `400` rejection path. It sits behind `isLoggedIn()` and needed a live MySQL session, which was not running in that pass.

Exercised later, during the U5 pass (MySQL up, PHP's built-in server, a forged session cookie): `payment_method=credit_card` → 400 on `enroll.php`, `card` → 400 on `product-checkout.php`, `online` → 400 on `service-pay.php`, and a valid `mobile_money` enrolment reached the database and returned `404 Course not found` — i.e. the guard passes legitimate traffic.

Verified for U3 and U5 (2026-10-19):

- `tsc -b` + `vite build` exit 0; precache entries 63 → 65 (the two new pages). `php -l` clean on all 11 touched/new PHP files.
- **Guard unit pass** — 15 cases against `gira_origin_is_trusted()`: no-`Origin` allowed, foreign and lookalike hosts rejected, `GIRA_ALLOWED_ORIGINS` allowed, same host accepted with and without an explicit port, different port rejected, scheme downgrade rejected, `X-Forwarded-Proto`/`X-Forwarded-Port` honoured, IPv6 loopback accepted.
- **Guard over HTTP** — with a session cookie: `Origin: https://evil.example` → 403 on `login.php`, `register.php`, `checkout.php`, `enroll.php`, `product-checkout.php` and `submit-request.php`; no `Origin`, an allowlisted dev `Origin`, and the request's own `Origin` all pass (422 / 401 / 404 beyond the guard).
- **Real browser origin** — from the running dev server at `http://localhost:5177` through the Vite proxy, `POST /api/auth/login.php` returns `401 Invalid email or password`, not 403, so the legitimate flow is not blocked; `enroll.php` and `product-checkout.php` return 401 unauthenticated.
- **Logout** — `GET /logout.php` answers 302 with `Set-Cookie: PHPSESSID=deleted; expires=Thu, 01 Jan 1970 …`.
- **Pages** — `/terms` and `/cookies` render in the browser with the correct headings, the footer's Privacy/Terms/Cookies links navigate between routes, and the only console errors are the expected `me.php` 401s for a signed-out visitor.

Not verified: `checkPermission()`'s new path against a live manager row (the function has no callers, so nothing exercises it); and any check against a deployed production host, where `GIRA_ALLOWED_ORIGINS` should be set to the real site origin.

Verified for the U1 migration against a live MySQL database (3 product orders, 5 line items, 35 users):

- `GET api/admin/product-orders.php` — 200, correct pagination/summary, line items grouped per order; search and both filters exercised; manager 200, student 403.
- `POST api/admin/product-orders.php` — payment update on a real buyer wrote the notification and advanced `pending → processing`; invalid status 400, unknown order 404, revenue moved to the paid total. Test rows were restored afterwards.
- `GET api/student/orders.php` — unified feed returned 8 rows (6 course + 2 product) for one buyer and 1 product row for another; `status=paid|pending|unpaid` filters returned only matching rows.
- `GET api/student/invoice.php` — course and product invoices returned line items and totals; another student received 404 for both.
- `tsc -b && vite build` exit 0; `php -l` clean on every touched PHP file.

Carried over from earlier passes: live CORS matrix (allowed/denied/preflight); SPA fallback from a scratch docroot; a browser run against MySQL showing the homepage service categories with live counts and no failed requests.

Not done: a fresh per-route browser sweep of all 65 routes (auth-gated portals need live sessions), and any check against a deployed production host. The new admin page was exercised through its API, not clicked through in a browser.
