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
- Served by XAMPP Apache at `http://localhost/gira-institute/backend/`
- Database: MariaDB `gira_elearning` via XAMPP MySQL

### Frontend (React + Vite)
- Dev server: `http://localhost:5173`
- Proxies `/gira-institute/backend/api/` to Apache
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
