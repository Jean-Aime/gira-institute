/**
 * Global fetch behaviour, installed once in main.tsx.
 *
 * Guarantees for every call site (the ~130 fetch() calls spread across the api
 * modules and pages):
 *
 * 1. credentials: 'include' is added to same-origin requests that did not set
 *    credentials themselves, so no call silently drops the session cookie.
 * 2. Every same-origin POST/PUT/PATCH/DELETE carries the session's CSRF token
 *    as X-CSRF-Token. The token is fetched lazily from /auth/csrf.php before
 *    the first mutation, so no call site has to remember it.
 * 3. If the server rejects a token (session rotated by a login, or a stale
 *    tab), the request is retried once with a fresh token instead of failing.
 * 4. A 401 response from anywhere except the login/register endpoints fires a
 *    `gira:auth-expired` event on window; AuthContext listens and clears the
 *    user, which sends the visitor back to /login through the existing route
 *    guards. An expired session can never leave a page stuck in a spinner or
 *    an "Unauthorized" card again.
 */

import { API_ROOT } from './config'

export const AUTH_EXPIRED_EVENT = 'gira:auth-expired'

/** Header the API reads the synchronizer token from. */
const CSRF_HEADER = 'X-CSRF-Token'

/** Machine code the API returns when the token is missing or stale. */
const CSRF_ERROR_CODE = 'csrf_token_invalid'

const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE']

/** Thrown by helpers that surface API errors; status is the HTTP code. */
export class ApiError extends Error {
  constructor(message: string, public readonly status: number) {
    super(message)
    this.name = 'ApiError'
  }
}

/** The real fetch, captured before the wrapper replaces window.fetch. */
let nativeFetch: typeof fetch | null = null

function rawFetch(input: RequestInfo | URL, init?: RequestInit): Promise<Response> {
  return nativeFetch ? nativeFetch(input, init) : window.fetch(input, init)
}

let csrfToken: string | null = null
let csrfPending: Promise<string> | null = null

/** Store a token the server returned (login/register responses carry one). */
export function setCsrfToken(token: string | null): void {
  csrfToken = token || null
  csrfPending = null
}

/** Drop the cached token; the next mutation fetches a new one. */
export function resetCsrfToken(): void {
  csrfToken = null
  csrfPending = null
}

/**
 * The token for this session, fetched once and shared by concurrent callers.
 * Uses rawFetch so it cannot recurse through the wrapper.
 */
export async function ensureCsrfToken(force = false): Promise<string> {
  if (!force && csrfToken) return csrfToken
  if (!force && csrfPending) return csrfPending

  csrfPending = (async () => {
    const res = await rawFetch(`${API_ROOT}/auth/csrf.php`, {
      method: 'GET',
      credentials: 'include',
      cache: 'no-store',
    })
    if (!res.ok) {
      throw new ApiError(`Could not obtain a CSRF token (${res.status})`, res.status)
    }
    const data = await res.json()
    if (!data?.token || typeof data.token !== 'string') {
      throw new ApiError('The CSRF token endpoint returned no token', res.status)
    }
    csrfToken = data.token
    return data.token as string
  })()

  try {
    return await csrfPending
  } finally {
    csrfPending = null
  }
}

function urlOf(input: RequestInfo | URL): string {
  if (typeof input === 'string') return input
  if (input instanceof URL) return input.href
  return input.url
}

function isSameOrigin(input: RequestInfo | URL): boolean {
  const url = urlOf(input)
  return url.startsWith('/') || url.startsWith(window.location.origin)
}

/** Skip the logout signal for the endpoints where a 401 is a normal answer. */
function isAuthEndpoint(input: RequestInfo | URL): boolean {
  return /\/auth\/(login|register)\.php/.test(urlOf(input))
}

function withCsrfHeader(options: RequestInit, input: RequestInfo | URL, token: string): RequestInit {
  const headers = new Headers(
    options.headers ?? (input instanceof Request ? input.headers : undefined),
  )
  headers.set(CSRF_HEADER, token)
  return { ...options, headers }
}

async function isCsrfRejection(res: Response): Promise<boolean> {
  if (res.status !== 403) return false
  try {
    const body = await res.clone().json()
    return body?.code === CSRF_ERROR_CODE
  } catch {
    return false
  }
}

export function installFetchAuthGuard(): void {
  if (nativeFetch) return // already installed (StrictMode, HMR)
  nativeFetch = window.fetch.bind(window)

  window.fetch = async (input: RequestInfo | URL, init?: RequestInit) => {
    let options: RequestInit = { ...(init ?? {}) }
    const sameOrigin = isSameOrigin(input)
    const method = (options.method ?? (input instanceof Request ? input.method : 'GET')).toUpperCase()
    const mutating = MUTATING_METHODS.includes(method)

    // Same-origin calls must always carry the session cookie unless the caller
    // explicitly opted out. Cross-origin calls are left untouched.
    if (sameOrigin && !options.credentials) {
      options = { ...options, credentials: 'include' }
    }

    let hasToken = false
    if (sameOrigin && mutating) {
      try {
        options = withCsrfHeader(options, input, await ensureCsrfToken())
        hasToken = true
      } catch {
        // The server will answer 403; surfacing its error is more useful than
        // throwing from inside the fetch shim.
      }
    }

    let res = await rawFetch(input, options)

    if (hasToken && (await isCsrfRejection(res))) {
      resetCsrfToken()
      try {
        const token = await ensureCsrfToken(true)
        res = await rawFetch(input, withCsrfHeader(options, input, token))
      } catch {
        // Keep the original 403 so the caller sees the real failure.
      }
    }

    if (res.status === 401 && !isAuthEndpoint(input)) {
      window.dispatchEvent(new Event(AUTH_EXPIRED_EVENT))
    }
    return res
  }
}
