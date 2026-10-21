/**
 * Global fetch behaviour, installed once in main.tsx.
 *
 * Two guarantees for every call site (the ~130 fetch() calls spread across the
 * api modules and pages):
 *
 * 1. credentials: 'include' is added to same-origin requests that did not set
 *    credentials themselves, so no call silently drops the session cookie.
 * 2. A 401 response from anywhere except the login/register endpoints fires a
 *    `gira:auth-expired` event on window; AuthContext listens and clears the
 *    user, which sends the visitor back to /login through the existing route
 *    guards. An expired session can never leave a page stuck in a spinner or
 *    an "Unauthorized" card again.
 */

export const AUTH_EXPIRED_EVENT = 'gira:auth-expired'

/** Thrown by helpers that surface API errors; status is the HTTP code. */
export class ApiError extends Error {
  constructor(message: string, public readonly status: number) {
    super(message)
    this.name = 'ApiError'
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

export function installFetchAuthGuard(): void {
  const nativeFetch = window.fetch.bind(window)

  window.fetch = async (input: RequestInfo | URL, init?: RequestInit) => {
    // Same-origin calls must always carry the session cookie unless the caller
    // explicitly opted out. Cross-origin calls are left untouched.
    if (isSameOrigin(input) && !init?.credentials) {
      init = { ...(init ?? {}), credentials: 'include' }
    }

    const res = await nativeFetch(input, init)

    if (res.status === 401 && !isAuthEndpoint(input)) {
      window.dispatchEvent(new Event(AUTH_EXPIRED_EVENT))
    }
    return res
  }
}
