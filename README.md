# GIRA Institute

Global Institute of Research & Advisory — E-Learning Platform

## Project Structure

```
gira-institute/
├── backend/      PHP application (Apache + XAMPP)
│   ├── admin/        Admin portal pages
│   ├── ajax/         AJAX endpoints
│   ├── api/          JSON API endpoints
│   ├── assets/       CSS, JS, images
│   ├── classes/      PHP model classes
│   ├── config/       Database and email config
│   ├── includes/     Shared PHP helpers
│   ├── manager/      Manager portal
│   ├── student/      Student portal pages
│   ├── uploads/      User-uploaded files
│   ├── vendor/       Composer dependencies
│   └── index.php     Entry point
│
└── frontend/     React + TypeScript + Tailwind CSS + Vite
    ├── public/       Static assets
    └── src/
        ├── api/          API client functions
        ├── components/   Reusable UI components
        ├── contexts/     React context providers
        ├── hooks/        Custom React hooks
        ├── pages/        Page-level components
        └── types/        TypeScript interfaces
```

## Local Development

### Backend (PHP)
- XAMPP Apache aliases `/gira-institute/` → `backend/`, so the app is served at `http://localhost/gira-institute/`
- Database: MariaDB `gira_elearning` via XAMPP MySQL
- Schema changes: apply `backend/migrations/*.sql` in numeric order (see `backend/migrations/README.md`)
- Verify the schema and every API query: `php backend/tools/schema-check.php`
- Exercise every admin/manager/student endpoint: `php backend/tools/smoke-test.php --seed --base=http://localhost/gira-institute --deep`, then `--clean`
- Author content from a PDF: Admin → Courses → a course → **Import PDF** (see `docs/pdf-course-import.md`)

### Frontend (React + Vite)
- Dev server: `http://localhost:5177`
- Proxies `/backend` → `http://localhost/gira-institute` (same API paths as a domain-root deployment)
- Build output: `frontend/dist/`

```bash
cd frontend
npm install
npm run dev
```

## Tech Stack
- Backend: PHP 8.2, MariaDB 10.4, Apache (XAMPP)
- Frontend: React 18, TypeScript, Tailwind CSS, Vite
- Auth: PHP sessions (shared via Vite proxy in dev)
