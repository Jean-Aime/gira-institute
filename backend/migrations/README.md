# Database migrations

Numbered files apply **once per environment, in order**, against the
`gira_elearning` database:

```bash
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

Runtime `CREATE TABLE IF NOT EXISTS` still exists in some legacy endpoints.
New code must not add any: schema changes belong here as numbered migrations.
