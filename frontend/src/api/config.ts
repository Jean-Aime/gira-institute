/**
 * Deployment roots for the PHP backend.
 *
 * The defaults match a domain-root deployment: the built SPA sits at / and the
 * PHP application lives beside it in /backend (API under /backend/api).
 * Development works with the same paths — the Vite dev server proxies
 * /backend to http://localhost/gira-institute (see vite.config.ts).
 *
 * A subdirectory deployment (app under /gira-institute/) sets both env vars
 * at build time:
 *
 *   VITE_BASE=/gira-institute VITE_BACKEND_BASE=/gira-institute npm run build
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
export const BACKEND_ROOT = resolveBase(import.meta.env.VITE_BACKEND_BASE, '/backend')

/** Root of the JSON API, e.g. `/backend/api`. */
export const API_ROOT = resolveBase(import.meta.env.VITE_API_BASE, `${BACKEND_ROOT}/api`)
