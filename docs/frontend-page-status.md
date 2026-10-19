# GIRA — Page completion status

_Audited 2026-10-19 against `frontend/src` at `911b99d` (working tree clean)._
_Method: static audit of every route, page, API module and PHP endpoint, plus `php -l` over the backend API tree. Runtime evidence is limited to the passes listed in §6._

**Definition used here.** A page is *finished* when it is routed, every endpoint it calls exists and handles the HTTP methods it sends, its primary actions (create/edit/delete/submit/pay) complete against real tables, and it holds no placeholder UI. *Finished, read-only* means the page intentionally has no mutations. *Unfinished* means a user can reach the page but cannot complete the job it advertises, or the page/route does not exist at all.

## Headline

| Area | Routes | Finished | Unfinished |
|---|---|---|---|
| Public site | 19 | 19 (2 have dead footer links outside the page itself) | — |
| Student portal | 14 | 13 | `/checkout/products` completes an order nobody can see afterwards (U1) |
| Admin portal | 22 | 22 | product-order fulfilment has no page (U1) |
| Manager portal | 7 | 7 | — |
| **Total** | **62 (+ `*` NotFound)** | **61** | **1 flow gap + 3 feature gaps** |

Cross-checks that passed:

- **65 distinct API endpoints** referenced from `frontend/src` — every one resolves to an existing file under `backend/api/`.
- **Method coverage** — 66 `fetch` calls checked; the method each page sends (`GET/POST/PUT/DELETE`) is handled by the target PHP file. No mismatches.
- **Dead internal links** — 0 `Link`/`navigate()` targets without a route.
- **Orphan pages** — 0 files under `src/pages` are unreferenced.
- **PHP syntax** — `php -l` over `backend/api`, `backend/includes`, `backend/config`: 81 files, 0 failures.

## 1. Public site — 19/19 finished

| Route | Page | Data | Notes |
|---|---|---|---|
| `/` | `public/HomePage` | `api/public/home.php` | banners, hero videos, services, courses |
| `/about` | `public/AboutPage` | `api/public/about.php` | team grid is data-driven (`team_members`) |
| `/focus-areas` | `public/FocusAreasPage` | `api/public/about.php` | |
| `/contact` | `public/ContactPage` | `api/public/contact.php` | writes `contact_messages` |
| `/services` | `public/ServicesPage` | `api/public/services.php` | |
| `/services/:id` | `public/ServiceCategoryPage` | `api/public/service-category.php` | |
| `/services/detail/:id` | `public/ServiceDetailPage` | `api/public/service-detail.php` | request CTA → `api/submit-request.php` |
| `/request-service` | `public/ServiceRequestPage` | `api/public/services.php`, `api/submit-request.php` | full form + pay CTA |
| `/support`, `/technical-support` | `public/SupportPage` | `api/public/support.php` | one component, `variant` prop |
| `/products` | `public/ProductsPage` | `api/public/products.php` | cart → `/checkout/products` |
| `/publications`, `/publications/:id` | `Publications*` | `api/public/publications.php`, `publication-detail.php` | |
| `/courses`, `/courses/:id` | `CoursesPage`, `CourseDetailPage` | `api/courses/*` | |
| `/search` | `public/SearchPage` | `api/public/search.php` | `services` query is wrapped in `try/catch`; uses `services.name`, not the drifted `title` |
| `/privacy-policy` | `public/PrivacyPolicyPage` | static | content is real and complete |
| `/login`, `/register` | `LoginPage`, `RegisterPage` | `api/auth/*` | see S1 |
| `/service-pay/:id` | `student/ServicePayPage` | `api/student/service-pay.php` | ownership-checked |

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
| `/orders` | `StudentOrdersPage` | `api/student/orders.php` | finished for **course** orders; omits product orders (U1) |
| `/invoice/:id` | `student/StudentInvoicePage` | `api/student/invoice.php` | finished (course orders) |
| `/checkout/:id` | `CheckoutPage` | `api/courses/enroll.php` | finished except card method (U2) |
| `/checkout/products` | `ProductCheckoutPage` | `api/product-checkout.php` | **unfinished downstream** (U1) |
| `/learn/:courseId` | `CoursePlayerPage` | `api/student/course-player.php`, `quiz.php` | finished (sections, quizzes server-scored) |
| `/service-pay/:id` | `ServicePayPage` | `api/student/service-pay.php` | finished except card method (U2) |

## 3. Admin portal — 22/22 pages finished

Dashboard, orders, courses, course builder, students, categories, analytics, settings, publications, team, banners, services, messages, service-requests, managers, enrollments, products, videos, resources, zoom, service-payments, chat.

Notable:

- **`/admin/services`** does full CRUD in-app (`api/admin/services.php`), so `admin/service-add.php` / `service-edit.php` are rollback-only.
- **`/admin/courses/:id`** carries chapters, lessons and the quiz editor (`api/admin/course-content.php`, `quizzes.php`).
- **`/admin/service-payments`** is read-only by design, but the status column is hardcoded to "Completed" for every row while the query returns all statuses (`AdminServicePaymentsPage.tsx`). Latent today — every inserted payment is `completed` — but it will mislabel a `pending`/`failed` row the moment one exists.
- **Product orders** have no admin page at all: see U1.

## 4. Manager portal — 7/7 finished

Dashboard, orders, students, enrollments, analytics, chat, settings. Students/orders are read-scoped; settings reuses `api/admin/settings.php` for the profile/password actions.

## 5. Unfinished

### U1 — Product orders are a dead end (highest impact)

`/products` → `/checkout/products` → `api/product-checkout.php` writes `product_orders` + `order_items` and decrements stock. After that, **nothing in the React app reads those tables**:

- `api/student/orders.php` queries only `orders` (course purchases), so the buyer never sees the product order or an invoice.
- No `/admin/product-orders` page or `api/admin/*` endpoint exists. `grep -rn product_orders backend` returns exactly three files: `admin/product-orders.php` (legacy UI, unlinked from React), `api/product-checkout.php` (write), `checkout.php` (legacy write).
- Fulfilment therefore depends on someone opening the legacy PHP screen manually; the admin sidebar has no path to it.

Minimum close: `api/admin/product-orders.php` (list + status/payment update, mirroring `api/admin/orders.php`) and a React page under `/admin/product-orders`; plus a product-orders section on `/orders` and `/invoice/:id` (or a note that product invoices are issued manually).

### U2 — Card payments are advertised but not implemented

`components/paymentMethods.ts` lists **Credit / Debit Card** for all three checkout flows (`/checkout/:id`, `/checkout/products`, `/service-pay/:id`), and selecting it renders "Online card payment is coming soon." No gateway, no redirect, no credentials. Mobile Money and Bank Transfer are instructions + WhatsApp confirmation, which is the real (manual) payment process.

Either wire a provider or drop the card option until one exists — right now a shopper can select a method that cannot complete.

### U3 — Terms and Cookies pages missing

`PublicLayout` footer renders `<a href="#">Terms</a>` and `<a href="#">Cookies</a>` next to a working `/privacy-policy` link. No `/terms` or `/cookies` route or page exists. Public legal surface is incomplete.

### U4 — "Team information coming soon" on `/about`

Not a code gap: the grid renders `team_members` from `api/public/about.php`, and `is_future` members intentionally render as "Coming Soon" cards. The empty-state string only appears when no active members are published — fill it from `/admin/team`.

### U5 — Security items that gate launch (not page completeness)

Verified in this audit, still open:

- **No CSRF or origin check** on `api/auth/login.php`, `api/auth/register.php`, `api/courses/enroll.php`, `api/product-checkout.php`, `backend/checkout.php`, `api/submit-request.php`. SameSite=Lax cookies mitigate in modern browsers; that is not a substitute for a token or an origin check.
- **Legacy `logout.php`** (root and `backend/`) call only `session_destroy()`; only `api/auth/logout.php` does `session_unset()` + `session_destroy()`.
- **`checkPermission()`** in `includes/session.php` still grants managers every permission; the newer JSON APIs use `hasPermission()` from `includes/manager_permissions.php`.

## 6. How this was verified / limitations

Verified in this pass: route/link/orphan graph, endpoint existence for 65 endpoints, HTTP-method coverage for 66 calls, `php -l` on 81 backend files, and the two source facts cited in U1/U2/U3/U5.

Carried over from earlier passes at this commit: `tsc -b` + `vite build` exit 0; live CORS matrix (allowed/denied/preflight); SPA fallback from a scratch docroot; a browser run against MySQL showing the homepage service categories with live counts and no failed requests.

Not done: a fresh per-route browser sweep of all 62 routes (auth-gated portals need live sessions), and any check against a deployed production host.
