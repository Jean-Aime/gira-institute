# Deploying GIRA Institute

This project has two parts:

- **Frontend:** React 18 + TypeScript + Vite, built to `dist/`.
- **Backend:** PHP 8 + MySQL.

The entire site can run on Namecheap, or the frontend can run on Vercel while Namecheap hosts the backend.

---

## Entire site on Namecheap

This layout serves the frontend and API from the same HTTPS origin. It keeps the existing `/api` and `/media` client paths and avoids cross-origin session and CSRF issues.

### Hosting layout

Keep the PHP source and `.env` outside the public web root. The `backend` directory must be a sibling of `public_html`:

```text
/home/CPANEL_USER/
  backend/                 # PHP source, storage, database, and private .env
  public_html/              # contents of dist/
    index.html
    .htaccess
    api/index.php            # included from dist/
    media/index.php          # included from dist/
```

The API and media gateway files and Apache rewrite rules are in `public/`; Vite copies them into `dist/` during the build. The gateway expects the backend at `/home/CPANEL_USER/backend`.

### Deployment steps

1. In cPanel, select PHP **8.1 or newer**, enable SSL/AutoSSL, and create the MySQL database and user.
2. Back up the current database and uploads. Upload the **contents** of the repository's `backend/` directory to `/home/CPANEL_USER/backend/`, not under `public_html`. Preserve `backend/storage/uploads/`.
3. Create `/home/CPANEL_USER/backend/.env` using the variables in `backend/.env.example`. Set the production database credentials, `APP_ENV=production`, `SESSION_SECURE=true`, and `APP_URL` to the exact public website origin, for example `https://yourdomain.com` with no trailing slash. Never put `.env` in `public_html` or commit it.
4. Configure SMTP in that server-side `.env`. Use cPanel's **Secure SSL/TLS Settings** for the mailbox: the outgoing server is `SMTP_HOST`, port `465` uses `SMTP_ENCRYPTION=ssl`, and the complete mailbox address is both `SMTP_USER` and `SMTP_FROM`. Set `SMTP_PASS` to the mailbox password. Alternatively, use the exact SMTP settings cPanel lists for the account.
5. Import the full existing database if this is a new database; migrations do not create the institution's base schema. After backing up, inspect and apply migrations from the private backend directory:

   ```sh
   cd ~/backend
   php database/migrate.php --status
   php database/migrate.php
   ```

   If `--status` lists older migrations you do not expect, pause and verify the database migration history before applying them.

6. Build the frontend with `npm run build`. Upload the **contents** of `dist/` into `public_html/` so `index.html` is directly inside the document root. Do not upload the `dist` directory as an extra nested folder, and do not overwrite existing live files without a backup.
7. Make `backend/storage/` writable by PHP (`755` or `775`, not `777`). Keep the backend source and `.env` outside the public document root.
8. Test before changing DNS: `https://yourdomain.com/api/site` should return JSON, direct frontend routes such as `/contact` should load, and a test signup and password reset should receive email codes. Change the domain's website DNS only after these checks pass.

### Namecheap test URLs

```text
https://yourdomain.com/
https://yourdomain.com/contact
https://yourdomain.com/api/site
https://yourdomain.com/media/public/uploads/products/693a6079ae29e.webp
```

Use the paths under `/api` and `/media` on the same origin; the supplied gateways route them to the private PHP application. The Apache rules also allow React Router URLs to load directly and permit the Google Maps contact-page embed plus the allowlisted YouTube and Vimeo video embeds.

---

## Alternative: Vercel frontend + Namecheap backend

## 1. Backend on Namecheap

### 1.1 Create the API subdomain

In Namecheap cPanel:

1. Set the account's PHP version to **PHP 8.1 or newer**.
2. Open **Domains → Subdomains**.
3. Create `api` under your domain, for example `api.yourdomain.com`.
4. Use the document root that cPanel creates, normally `public_html/api`.

### 1.2 Upload the backend

Upload the repository's `backend/` directory into the subdomain document root:

```text
public_html/api/
  backend/
    config/
    src/
    public/
    storage/
    database/
    .env
```

The product images must be present at:

```text
public_html/api/backend/storage/uploads/public/uploads/products/
```

### 1.3 Create the API and media gateways

The backend's `public/` directory must not be the public document root in this layout. Create two small gateway folders.

`public_html/api/api/index.php`:

```php
<?php
require __DIR__ . '/../backend/public/index.php';
```

`public_html/api/api/.htaccess`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [L]
```

`public_html/api/media/index.php`:

```php
<?php
require __DIR__ . '/../backend/public/index.php';
```

`public_html/api/media/.htaccess`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [L]
```

Protect the backend directory from direct browser access.

`public_html/api/backend/.htaccess`:

```apache
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Order deny,allow
  Deny from all
</IfModule>
```

The gateway PHP files can include the backend from disk; visitors cannot request it directly.

> Alternative: if cPanel lets you set the subdomain document root to
> `.../backend/public`, do that instead. The included
> `backend/public/.htaccess` already sends API and media requests to
> `index.php`, and the backend files stay outside the web root. In that
> setup, the subdomain root itself is the API: `/api/site` and
> `/media/...` work directly without the two gateway folders.

### 1.4 Create the database

Create a MySQL database and user in cPanel, then import the **full** `gira_elearning` database exported from your local XAMPP/phpMyAdmin.

Do not import only `backend/database/migrations/`. Those migrations are additive and assume the base schema already exists.

For a client preview, use a sanitized copy of the database:

- remove or replace real student records and payments;
- change demo account passwords;
- keep only the content needed for the preview.

### 1.5 Create `backend/.env`

```env
APP_ENV=production
APP_URL=https://your-project.vercel.app
APP_TIMEZONE=Africa/Kigali

DB_HOST=localhost
DB_PORT=3306
DB_NAME=your_database
DB_USER=your_database_user
DB_PASS=your_database_password

SESSION_NAME=gira_session
SESSION_LIFETIME=7200
SESSION_SECURE=true

UPLOAD_MAX_MB=10

SMTP_HOST=mail.yourdomain.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USER=your-mailbox@yourdomain.com
SMTP_PASS=your-mailbox-password
SMTP_FROM=your-mailbox@yourdomain.com
SMTP_FROM_NAME=GLOBAL Institute
```

Important:

- `APP_URL` must be the **exact Vercel production URL**, with no trailing slash. It is used by the CSRF origin check.
- Namecheap normally uses `localhost` for `DB_HOST`.
- `SESSION_SECURE=true` requires HTTPS. Enable AutoSSL for the subdomain first.
- Create a mailbox in Namecheap/cPanel, then use the values shown under **Set Up Mail Client**. Use `tls` with port `587`, or `ssl` with port `465`; the sender address should be the mailbox or an authorized sender.
- SMTP is required for account registration verification and password-reset codes. When configured, it also sends staff alerts for course enrollments, service requests and product orders, and Zoom invitations to enrolled students. Staff order alerts go to active administrator account emails; in-app notices remain available if email delivery fails. Do not commit the mailbox password.
- Never commit `backend/.env`.

### 1.6 Make storage writable

Make `backend/storage/` writable by PHP (`755` or `775` in most cPanel setups). The app creates `storage/logs` and upload directories automatically.

### 1.7 Enable SSL and test the backend

In cPanel, run **SSL/TLS Status → AutoSSL** for `api.yourdomain.com`.

After uploading a new release, apply the additive authentication-code migration using the same production database configuration:

```text
php backend/database/migrate.php
```

Registration will not create accounts until SMTP is configured. Verification and reset codes expire after 15 minutes; requests and incorrect code attempts are rate-limited.

Test:

```text
https://api.yourdomain.com/api/site
https://api.yourdomain.com/api/auth/me
https://api.yourdomain.com/media/public/uploads/products/693a6079ae29e.webp
```

The API endpoints should return JSON. The media URL should return an image, not a 404 or PHP source.

---

## 2. Frontend on Vercel

### 2.1 Configure the backend proxy

The Vercel function in `api/proxy.js` forwards API and media requests to the Namecheap backend. If the backend hostname changes, update `BACKEND_ORIGIN` in that file. The rewrites in `vercel.json` route both request paths through the function.

No Vercel environment variable is required. The function forwards cookies, request origin, query strings, and response cookies so PHP sessions and CSRF checks continue to work.

### 2.2 Import the project in Vercel

1. Push this repository to GitHub.
2. In Vercel, choose **Add New → Project** and import the repository.
3. Framework preset: **Vite**.
4. Build command: `npm run build`.
5. Output directory: `dist`.
6. Deploy.

No frontend environment variables are required: the frontend calls `/api` and `/media` on its own Vercel origin, and the Vercel function proxies those paths.

### 2.3 Point the backend at the Vercel URL

After Vercel gives you the production URL, update the backend:

```env
APP_URL=https://your-project.vercel.app
```

Use the stable production domain, not a per-commit preview URL. If you later add a custom domain, update `APP_URL` to that exact domain and clear the old session cookie.

---

## 3. Verify the connection

Open:

```text
https://your-project.vercel.app/
https://your-project.vercel.app/products
https://your-project.vercel.app/api/site
```

Check:

1. The public site loads with content from the database.
2. Product photos appear in the store.
3. `/api/site` returns JSON, not a 404.
4. Sign in with a test student and open `/dashboard`.
5. Sign in as an administrator and open `/admin`.
6. Log out and sign in again; the session should persist.

Because Vercel proxies the API, you should **not** need CORS or a separate `VITE_API_URL`.

---

## 4. Troubleshooting

### Login returns 403 “origin is not permitted”

`APP_URL` does not match the browser origin. Set it to the exact Vercel URL, no trailing slash, then retry.

### Login succeeds but immediately returns to sign-in

- Confirm `SESSION_SECURE=true` and that the site is on HTTPS.
- Confirm the Vercel function handles `/api` and `/media`, not calls from the browser to a different domain.
- Clear the old `gira_session` cookie and retry.

### API returns 404 on Vercel

- Check `BACKEND_ORIGIN` in `api/proxy.js`.
- Confirm `https://api.yourdomain.com/api/site` works directly.
- Redeploy Vercel after editing the proxy function or `vercel.json`.

### Product images are missing

Upload `backend/storage/uploads/public/uploads/products/`. The files are tracked in Git, but a partial deployment that omits `backend/storage` will not contain them.

### Large uploads fail

Vercel proxy/body limits can affect large admin uploads. For a 10 MB course document, test the upload through the Vercel URL. If it fails, lower `UPLOAD_MAX_MB` or upload through the backend domain directly.

---

## 5. Free preview alternative

If you do not want to pay for Namecheap yet, the same backend can run on a free PHP/MySQL host such as InfinityFree. Use the same gateway layout and database import, and set `APP_URL` to the free Vercel URL. Free hosting is suitable for a client preview only, not production.
