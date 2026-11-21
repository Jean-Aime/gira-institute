# GIRA Institute — Institutional Digital Platform

Global Institute of Research & Advisory (GIRA Institute) is a full institutional platform: public website, professional training catalogue, Learning Management System, research and advisory service requests, institutional store, student portal, manager portal, and administrator portal.

This repository contains the **React 18 + TypeScript + Vite** frontend and the **PHP 8 + PDO + MySQL/MariaDB** backend. The documented architecture is preserved: React handles presentation, PHP owns authentication, authorization, validation, business logic, persistence and document generation, and MySQL is the authoritative database.

> The platform does not use Supabase, Firebase, Appwrite, a Node.js backend, or Next.js. A legacy `supabase/` directory may remain in the working copy; it is unused by the application and can be deleted.

---

## 1. Repository layout

```
backend/
  config/config.php          Environment loading and constants
  public/index.php           API front controller (all routes)
  public/router.php          Router for `php -S`
  src/Core/                  Database, Auth, CSRF, Router, Upload, Settings, Notify, Audit…
  src/Controllers/           Auth, Site, Catalog, Student, Order, Admin, Chat, CourseBuilder…
  database/migrations/       Ordered, additive SQL migrations
  database/migrate.php       Migration runner (records schema_migrations)
  database/seed.php          Idempotent demo accounts
  storage/                   Runtime uploads and logs (created automatically)
src/
  components/                Design system, layouts, tables, charts, resource CRUD
  contexts/                  Auth, Cart, Site settings
  lib/                       API client, hooks, formatting
  pages/public/              Public website and catalog
  pages/student/             Learning, commerce, profile
  pages/admin/               Administration modules and course builder
  pages/manager/             Operational portal
  types.ts                   Shared TypeScript contracts
public/                      Logo, manifest, service worker
```

---

## 2. Local setup (XAMPP on Windows)

Requirements: PHP 8.1+ with PDO MySQL, MySQL/MariaDB, Node 18+.

```bash
# 1. Dependencies
npm install

# 2. Backend configuration
copy backend\.env.example backend\.env
# edit DB_HOST / DB_NAME / DB_USER / DB_PASS

# 3. Apply additive migrations to the existing gira_elearning database
C:\xampp\php\php.exe backend\database\migrate.php

# 4. Optional demo accounts (never modifies existing accounts)
C:\xampp\php\php.exe backend\database\seed.php

# 5. API (terminal 1)
C:\xampp\php\php.exe -S 127.0.0.1:8081 -t backend/public backend/public/router.php

# 6. Frontend (terminal 2)
npm run dev
```

Vite proxies `/api`, `/media` and `/uploads` to `http://127.0.0.1:8081`. Open the Vite URL shown in the terminal.

Demo accounts (only created by `seed.php`, password `GiraDemo#2026`):

| Role | Email |
| --- | --- |
| Administrator | `demo.admin@gira.test` |
| Manager | `demo.manager@gira.test` |
| Student | `demo.student@gira.test` |

The pre-existing administrator `admin@gira.com` is not modified and its password is not known to the project.

---

## 3. Environment variables

`backend/.env` (never commit it):

| Variable | Purpose |
| --- | --- |
| `APP_ENV` | `development` enables detailed API errors; production hides them |
| `APP_URL` | Public origin, used for links |
| `APP_TIMEZONE` | Default `Africa/Kigali` |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection |
| `SESSION_NAME`, `SESSION_LIFETIME`, `SESSION_SECURE` | PHP session cookie settings |
| `UPLOAD_MAX_MB` | Upload size ceiling |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `SMTP_FROM_NAME` | Account verification, password-reset, order/service staff alerts, and Zoom class invitations |

Set `SESSION_SECURE=true` and `APP_ENV=production` on HTTPS deployments.
Email verification and password recovery require a working SMTP account; registration is disabled when SMTP is not configured. Staff email alerts are sent to active administrator accounts, and Zoom invitations are emailed to enrolled students; in-app notifications remain available if email delivery is unavailable.

---

## 4. Architecture and API conventions

- All JSON endpoints live under `/api`. Success responses are `{ "data": ... }`; errors are `{ "error": { "message": "...", "fields": {...} } }` with appropriate HTTP status codes.
- Authentication is a PHP session. Non-GET requests require the session-bound CSRF token in `X-CSRF-Token`.
- New student registrations require a one-time email verification code before sign-in. Forgot-password requests send a separate one-time reset code; both expire after 15 minutes and are rate-limited.
- The frontend API client fetches `/api/csrf`, retries once on a stale-token 403, and never trusts client-side prices, statuses, ownership or permissions.
- Money is stored and recalculated in PHP. Course price and product price/stock are re-read inside the checkout transaction.
- Roles are `student`, `manager`, `admin` (matching the existing database). Managers receive permissions from `managers.permissions`; administrators bypass permission checks.
- The UI hides navigation by permission, but the backend independently enforces every permission and ownership rule.

### Payment model

Mobile Money and Bank Transfer only. No card gateway is integrated or simulated.

1. Student creates a course order or product order, or records a service payment.
2. PHP validates the item and computes the amount.
3. A pending order/payment is created with an institutional reference.
4. Payment instructions are returned and shown in the portal.
5. Staff confirm payment in the administrator portal.
6. Course payment confirmation activates the enrollment and grants learning access; product orders keep payment, processing, shipping and delivery states distinct; service payments update fulfillment separately.

Payment and fulfillment statuses are deliberately separate.

---

## 5. Route inventory

**Public:** `/`, `/about`, `/focus-areas`, `/services`, `/services/:categorySlug` (category), `/services/:categorySlug/:serviceSlug` (service detail), `/request-service`, `/support`, `/technical-support`, `/courses`, `/courses/:id`, `/products`, `/publications`, `/publications/:id`, `/search`, `/contact`, `/get-started`, `/login`, `/register`, `/privacy-policy`, `/terms`, `/cookies`, `/verify/:number`. Legacy numeric service links redirect to the readable address.

**Student:** `/dashboard`, `/my-courses`, `/learn/:course`, `/checkout/:course`, `/checkout/products`, `/my-services`, `/service-pay/:service`, `/resources`, `/zoom-classes`, `/chat`, `/profile`, `/certificates`, `/orders`, `/pay/:courseOrService`, `/invoice/:courseOrService`. Legacy numeric payment and invoice links remain accepted.

**Administrator:** `/admin`, `/admin/orders`, `/admin/courses`, `/admin/courses/:course`, `/admin/students`, `/admin/categories`, `/admin/service-categories`, `/admin/services`, `/admin/products`, `/admin/publications`, `/admin/banners`, `/admin/team`, `/admin/videos`, `/admin/resources`, `/admin/zoom`, `/admin/analytics`, `/admin/settings`, `/admin/messages`, `/admin/service-requests`, `/admin/service-payments`, `/admin/product-orders`, `/admin/managers`, `/admin/enrollments`, `/admin/chat`.

**Manager:** `/manager`, `/manager/orders`, `/manager/students`, `/manager/enrollments`, `/manager/analytics`, `/manager/chat`, `/manager/settings`.

Unknown routes render the institutional 404 page. Sign-in redirects administrators to `/admin`, managers to `/manager`, and students to `/dashboard`.

---

## 6. Security controls

- PDO prepared statements throughout; identifiers are whitelisted before interpolation.
- `password_hash` / `password_verify` for credentials; passwords are never returned by an API.
- Session regeneration on login, configurable lifetime, HttpOnly/SameSite cookies, secure cookies in production. PHP's session garbage-collection lifetime is aligned with `SESSION_LIFETIME`, and a `401` on any non-auth request clears the stale client session and returns the user to sign-in with a `next` path.
- CSRF validation for every non-GET request, including logout.
- Backend authorization plus ownership checks on invoices, enrollments, service requests, resources, chats and learning content.
- Rate limiting on login, registration, contact, support and other sensitive public endpoints.
- Uploads are MIME- and extension-validated, size-limited, renamed randomly, stored outside the web root, and downloaded through an authorizing endpoint. Executable types are rejected.
- Audit records for administrative changes, payment confirmations, content changes and learning events.
- Error display disabled when `APP_ENV=production`; PHP errors go to `backend/storage/logs/php-error.log`.
- Private API responses are session-scoped; the service worker never caches `/api` or `/media`.

---

## 7. Database

The existing `gira_elearning` schema is preserved. Migrations are additive and recorded in `schema_migrations`:

| Migration | Purpose |
| --- | --- |
| `001_platform_settings` | Institutional settings key/value store |
| `002_support_tickets` | Support tickets and staff replies |
| `003_audit_and_uploads` | Activity logs and uploaded-file registry |
| `004_course_featured` | Featured-course flag |
| `005_quiz_course_lessons` | Links quizzes to modern `course_lessons`; legacy `lesson_id` nullable |
| `006_section_progress_lessons` | Allows `lesson` in `user_section_progress.section_type` |

Modern curriculum tables: `course_chapters`, `course_lessons`, `course_subheaders`. Legacy `chapters` / `lessons` remain readable. Learner progress for modern lessons is stored in `user_section_progress` with `section_type = 'lesson'`; legacy progress remains in `user_progress`.

Never edit an applied migration. Add a new numbered migration and run `migrate.php`.

### Known data condition

The existing database contains courses whose `category_id` values have no matching rows in `categories` (that table is empty), while `service_categories` contains 10 records. Course and service categories can be created in the administrator portal, but the missing course-category names were not invented. Course category assignment should be reviewed with the institution's official taxonomy.

---

## 8. Verification performed

| Check | Result |
| --- | --- |
| `npm run typecheck` | Pass |
| `npm run build` | Pass (Vite production bundle) |
| PHP syntax lint (30 files) | Pass, 0 failures |
| Public bootstrap, courses, services, products, publications, search | 200 with real records |
| Session login for admin, manager, student | 200 |
| Guest access to student API | 401 |
| Student access to staff API | 403 |
| Manager access to administrator-only manager API | 403 |
| Cross-student invoice access | 404 |
| Course enrollment order created | 201, pending, no access |
| Staff payment confirmation | 200, enrollment activated, access granted |
| Learning: chapter + lesson completion | 50% then 100%, certificate issued |
| Certificate public verification | 200 with holder/course |
| Invoice rendering | 200, correct reference |
| Product order with stock deduction | 201 |
| Staff product-order status update | 200 |
| Admin dashboard, resources, courses, builder, analytics | 200 with database data |
| Browser sign-in and admin routing | Verified |

The verification created demo records in the local database (one course order, one service request, one product order, one enrollment, one certificate, one chapter and lesson on course 31). They are development data, not seeded institutional records.

---

## 9. Deployment checklist

For the split frontend-on-Vercel + backend-on-Namecheap deployment, follow [`DEPLOYMENT.md`](DEPLOYMENT.md). A Vercel Node.js function proxies `/api` and `/media` to the backend so authentication cookies stay first-party.

1. Build the SPA: `npm run build`. Serve `dist/` as the site root with SPA fallback to `index.html`.
2. Deploy `backend/` outside the public document root where possible; expose only `backend/public` (or route `/api` and `/media` to `backend/public/index.php`).
3. Create `backend/.env` with production credentials; set `APP_ENV=production`, `SESSION_SECURE=true`, and the real `APP_URL`.
4. Run `php backend/database/migrate.php` with a database user limited to the application schema.
5. Ensure `backend/storage/uploads` and `backend/storage/logs` are writable by PHP and not directly browsable.
6. Configure the Vercel proxy function to forward `/api` and `/media` to the PHP API so session cookies remain same-origin.
7. Add HTTPS, HSTS, and a strict Content-Security-Policy at the web server.
8. Configure SMTP for account verification and password-reset codes. In-app notifications work independently of SMTP.
9. Schedule backups of the database and `backend/storage/uploads`; test restoration.
10. Keep `backend/.env`, uploads, logs, `node_modules` and `dist` out of version control (see `.gitignore`).

Example Nginx location blocks:

```nginx
root /var/www/gira/dist;
location / { try_files $uri $uri/ /index.html; }
location /api/ { fastcgi_pass unix:/run/php/php8.2-fpm.sock; include fastcgi_params; fastcgi_param SCRIPT_FILENAME /var/www/gira/backend/public/index.php; }
location /media/ { fastcgi_pass unix:/run/php/php8.2-fpm.sock; include fastcgi_params; fastcgi_param SCRIPT_FILENAME /var/www/gira/backend/public/index.php; }
```

---

## 10. Current limitations

- Payments are confirmed manually by staff; there is no automated gateway, webhook or card processing.
- Document import supports text-based PDF and DOCX files with dependency-free PHP extraction (no Composer packages). Scanned PDFs and password-protected files are rejected with an explicit message; OCR is not configured.
- An imported structure is a proposal. Chapters are only created after an administrator reviews and confirms the structure.
- Account verification and password reset use one-time email codes; both require SMTP configuration. In-app notifications are implemented independently.
- Website analytics records page views and search events in `site_analytics`; optional external analytics is not enabled.
- The legacy `supabase/` folder is unused. It could not be moved automatically because a file in it was locked; delete it once no process holds it.
- Legacy `uploads/...` records are normalized to `/media/public/...`. Public media is served from `backend/storage/uploads/public`; sixteen recovered banner, team, course and publication images were restored from the institute's archived public site and repository history. One banner and three course covers remain unavailable and still use the monogram fallback. Three oversized recovered images were re-encoded for delivery while retaining their legacy filenames.
- Course category names are missing in the source data (see §7).
- Manager UI actions are permission-filtered in navigation; the backend remains the authority for every operation.

---

## 11. Document import, learning sequence and progress

### Database

`backend/database/migrations/2026_11_10_007_learning_platform.sql` adds, additively:

- `courses.publish_status`, `content_version`, `published_at` and learning summary fields.
- `course_chapters.learning_objectives`, `is_published`, `source_document_id`, `display_order`.
- `course_lessons.is_required`, `is_published`, `learning_objectives`, `display_order`.
- `quizzes.course_id`, `chapter_id`, `course_lesson_id`, `kind` (`chapter|final`), `requirement` (`optional|chapter|gate|course`), `display_order`, `instructions`, randomisation and result visibility.
- `course_documents` (staged imports), `course_resources`, `user_chapter_progress`; resume and activity fields on `enrollments`.
- `backend/database/migrations/2026_11_10_008_quiz_timing.sql` adds `user_quiz_sessions`, which records when each timed attempt started and when it was submitted.
- `backend/database/migrations/2026_11_10_009_document_storage.sql` adds `course_documents.storage_path`, which points at a staged proposal kept as a private JSON file.

### Import workflow

1. `POST /api/admin/courses/{id}/documents` stores the original privately and extracts text (PDF via a pure-PHP content-stream reader, DOCX via a pure-PHP ZIP reader plus heading styles). PDFs typeset with subset (`Identity-H`) fonts are decoded through their embedded `ToUnicode` maps; without that step their glyph codes read as unusable text even though the page looks correct in a viewer.
2. The detected structure is staged in `course_documents` with warnings. Nothing is visible to students. The proposal is written to `storage/uploads/imports/course-document-{id}.json` and only its path is stored in `course_documents.storage_path`; `extracted_json` is read only for rows staged before that change. A large document produces a multi-megabyte proposal, and one such `longtext` write can exceed MariaDB's `max_allowed_packet` (1 MB on a default XAMPP install), which failed the upload with "Got a packet bigger than 'max_allowed_packet' bytes".
3. A document that labels its own chapters (`Chapter`, `Unit`, `Module`, `Part`, `Section`) is followed at that level: numbered subsections and all-caps lines inside a labelled chapter become lessons, table-of-contents lines are ignored, and repeated empty headings are dropped. A course guide that numbers its chapters as `Lesson 1`, `Lesson 2` is followed at that level when no higher label appears, its contents list is skipped, headings that carry no body text are left out, and cover pages, course purpose and learning outcomes become a leading `Course information` chapter. Documents without such labels keep their heading structure.
4. The review panel edits the proposal before anything is created: rename and reorder chapters, add or remove chapters and sections, split one section into two, merge a section into the next, and edit any extracted text. `PATCH /api/admin/documents/{id}` saves those edits to the staged document; `POST /api/admin/documents/{id}/import` creates chapters and lessons in one transaction.
5. A chapter without subheadings becomes a chapter with one reading lesson so students have a completable activity.
6. `import_mode=whole` builds a complete course; `chapter` appends to the existing course. `replace_existing` is refused once students have progress, so history is never destroyed.
7. Originals stay under the `course` bucket with no student relationship; only staff routes can download or replace them.

### Progress rules

`ProgressService` is the single authority. Required activities are published lessons with `is_required = 1` plus published quizzes whose requirement is `chapter`, `gate` or `course`. Optional activities never block completion. A quiz counts only when passed. `gate` quizzes lock later chapters until passed. Chapters complete when their required lessons and chapter-required quizzes are satisfied. A course completes at 100% of required activities with every required chapter complete; the certificate is issued only then. Short-answer responses that do not match an accepted answer create a `pending_review` attempt and do not count as passed until reviewed.

### Assessment delivery

A timed assessment is started with `POST /api/me/quizzes/{id}/start`. The server stores `started_at` and `expires_at` in `user_quiz_sessions`; reopening the assessment resumes the same session, and a submission after expiry is rejected with `409` even if the browser timer was stopped or altered. Submissions to a timed assessment without an open session are also rejected. Starting an assessment whose previous session expired closes that session and returns a fresh one, so the student can continue immediately. The learning page warns during the final 30 seconds and submits the answers automatically at the deadline; unanswered questions are scored as incorrect. When randomisation is enabled, question and answer order is derived from a per-student, per-attempt seed, so it stays stable while a student works and changes on a retake.

Pending short-answer attempts appear in the builder's **Students & analytics** tab, where a manager or administrator can award marks and add feedback per question, add overall feedback and recalculate progress. Students see those comments through **View feedback** on the assessment. Submitting for review and completing the review both create in-app notifications: the student is notified when their answers are received and when they are marked, and administrators plus managers holding `manage_courses` are notified of the queue and the completed marking.

### Main APIs

- Staff: `GET /api/admin/courses/{id}/builder`, `documents`, `students`, `analytics`; chapter/lesson ordering; `POST /api/admin/chapters/{id}/quizzes`, `POST /api/admin/courses/{id}/quizzes`, `PUT/DELETE /api/admin/quizzes/{id}`, `POST /api/admin/quiz-attempts/{id}/review`.
- Staff marking queue: `GET /api/admin/courses/{id}/quiz-attempts` lists submissions awaiting manual marking, including the student answer and accepted answers. `POST /api/admin/quiz-attempts/{id}/review` accepts `scores`, per-question `question_feedback` and overall `feedback`. All builder, import and monitoring routes require the stored `manage_courses` permission; `analytics` additionally requires `view_analytics`.
- Students: `GET /api/me/courses/{id}`, `/progress`; `POST /api/me/lessons/{id}/complete`; `GET /api/me/quizzes/{id}` and `/attempts`; `POST /api/me/quizzes/{id}/start`; `POST /api/me/quizzes/{id}/attempts` (server-side scoring, attempt limits, gate checks and time-limit enforcement).

### Dependencies

None beyond the existing stack. The `zip` extension is not required; extraction uses `gzinflate`. Scanned/image-only PDFs need OCR, which is not included.

---

## 12. Scripts

| Command | Purpose |
| --- | --- |
| `npm run dev` | Vite development server |
| `npm run build` | Typecheck and production build |
| `npm run typecheck` | TypeScript only |
| `npm run api` | PHP development API on port 8081 (requires `php` on PATH) |
| `npm run db:migrate` | Apply pending migrations |
