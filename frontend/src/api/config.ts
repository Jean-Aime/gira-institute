/**
 * Deployment roots for the PHP backend.
 *
 * The defaults match the development layout: XAMPP aliases /gira-institute/ to
 * the backend/ directory, and the Vite dev server proxies /gira-institute/backend
 * to it (see vite.config.ts).
 *
 * Production builds can point somewhere else without touching any page:
 *
 *   VITE_BACKEND_BASE=https://gira.example.com/backend npm run build
 *
 * Setting VITE_BACKEND_BASE alone moves both roots; set VITE_API_BASE as well
 * only when the JSON API lives on a different host from the uploaded files.
 * Both values must not end with a slash.
 */

function resolveBase(value: unknown, fallback: string): string {
  return typeof value === 'string' && value.trim() !== ''
    ? value.trim().replace(/\/+$/, '')
    : fallback
}

/** Uploaded files, certificates and other non-JSON backend routes. */
export const BACKEND_ROOT = resolveBase(import.meta.env.VITE_BACKEND_BASE, '/gira-institute/backend')

/** Root of the JSON API, e.g. `/gira-institute/backend/api`. */
export const API_ROOT = resolveBase(import.meta.env.VITE_API_BASE, `${BACKEND_ROOT}/api`)
