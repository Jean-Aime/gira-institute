# Database migrations

`000_baseline.sql` is the canonical structure: 52 tables, generated from this
checkout's `gira_elearning` on 2026-10-29. A new environment starts with the
baseline, then applies the numbered files after it in order. Baseline and
migrations together are the contract `backend/tools/schema-check.php` enforces.

```bash
mysql gira_elearning < backend/migrations/000_baseline.sql   # new environment only
mysql gira_elearning < backend/migrations/001_checkout_enrollment_columns.sql
mysql gira_elearning < backend/migrations/002_enrollments_pending_status.sql
mysql gira_elearning < backend/migrations/003_login_attempts.sql
mysql gira_elearning < backend/migrations/004_product_orders.sql
mysql gira_elearning < backend/migrations/005_create_site_analytics_table.sql
mysql gira_elearning < backend/migrations/006_create_notifications.sql
```

| File | What it does |
|---|---|
| `001_checkout_enrollment_columns.sql` | Adds `service_id`, `order_id`, `enrollment_type` to `enrollments` (used by legacy checkout and service requests). |
| `002_enrollments_pending_status.sql` | Adds `pending` to `enrollments.status` so the React checkout can insert a gated enrolment that a manager later flips to `active`. |
| `003_login_attempts.sql` | Creates `login_attempts` for the brute-force throttle in `includes/login-throttle.php` (gracefully optional). |
| `004_product_orders.sql` | Creates `products`, `product_orders` and `order_items` for the store (no sample data). |
| `005_create_site_analytics_table.sql` | Creates `site_analytics` for the legacy tracking endpoints. |
| `006_create_notifications.sql` | Creates the canonical `notifications` table (`type/title/body/link`). Older installs may still use the legacy `title/message/related_*` shape — `includes/notify.php` writes to whichever columns exist. |
| `007_schema_drift_repairs.sql` | Brings a legacy install up to what the API expects: adds `notifications.body`/`link`, widens `notifications.type` from the four-value ENUM to `VARCHAR(50)` (the API emits `welcome`, `order_approved`, `enrollment_active`), adds `zoom_class_students.status`, and re-states the `enrollments.status` `pending` member from 002. |
| `008_quizzes_lesson_fk.sql` | Repoints `quizzes.lesson_id` from the legacy `lessons` table to `course_lessons`, which is what `api/admin/quizzes.php` writes and `api/student/quiz.php` joins. Idempotent. |

## Verifying an environment

```bash
php backend/tools/schema-check.php        # structural + every API SQL statement
php backend/tools/schema-check.php --all  # + informational legacy-page findings
```

The tool compares the live database against the baseline and every numbered
migration, then asks MySQL to parse each literal SQL statement in `backend/api`
with `EXPLAIN`. A column the code names but the database lacks is reported as
drift and exits non-zero — that is the failure mode that made the profile,
notification and resource screens fatal in earlier releases.

The smoke test proves the endpoints that use this schema actually answer:

```bash
php backend/tools/smoke-test.php --seed --base=http://127.0.0.1:8099 --deep
php backend/tools/smoke-test.php --clean                 # remove the test accounts
```

Both tools are CLI-only and denied over HTTP (`backend/tools/.htaccess`).

## `legacy/`

Historical SQL kept for reference. **Do not apply blindly** — several of these
overlap and one (`fix_orders_table.sql`) contains sample data:

- `cart_checkout_system.sql` — creates `shopping_cart`, `product_orders`, `order_items`.
- `setup_products.sql` / `products_sql_queries.sql` — create `products` and insert **sample** products (only useful on an empty database).
- `fix_orders_table.sql` — drops and recreates `product_orders`/`order_items` and inserts sample orders. Destructive; do not run on a live database.

## Reference dumps

`gira_elearning (33).sql` and `gira_elearning_backup_phase1.sql` (repository
root) are full-database backups, not migrations. They document the schema this
code was written against. Known drift between the dumps and the code:

- `orders` has **`invoice_number`**, not `order_number`. All API code reads
  `COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0')))` and writes
  the reference into `invoice_number`.
- `enrollments` has no `updated_at`; use `completion_date` / `last_accessed` /
  `enrollment_date`.
- `services` uses `name` and `base_price` (not `title`/`price`).

## Policy

Runtime `CREATE TABLE IF NOT EXISTS` still exists in a few legacy endpoints
(e.g. `admin/share-admin-resource.php`). New code must not add any: schema
changes belong here as numbered migrations. When touching a legacy file, prefer
deleting its runtime DDL — `student/resources.php` declared a `shared_resources`
shape that never shipped and only avoided failing because the real table
already existed.
