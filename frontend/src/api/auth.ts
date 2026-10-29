import { API_ROOT } from './config'
import { resetCsrfToken, setCsrfToken } from './client'
import type { User } from '@/types/User'

const BASE = `${API_ROOT}/auth`

export async function apiLogin(email: string, password: string): Promise<User> {
  const res = await fetch(`${BASE}/login.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password }),
  })
  const data = await res.json()
  if (!data.success) throw new Error(data.message)
  // The server rotates the token on login; keep the cached one in step.
  if (typeof data.csrf_token === 'string') setCsrfToken(data.csrf_token)
  return data.user
}

export async function apiRegister(
  full_name: string,
  email: string,
  password: string,
  confirm_password: string,
): Promise<User> {
  const res = await fetch(`${BASE}/register.php`, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ full_name, email, password, confirm_password }),
  })
  const data = await res.json()
  if (!data.success) throw new Error(data.message)
  if (typeof data.csrf_token === 'string') setCsrfToken(data.csrf_token)
  return data.user
}

export async function apiMe(): Promise<User | null> {
  const res = await fetch(`${BASE}/me.php`, { credentials: 'include' })
  const data = await res.json()
  return data.user ?? null
}

export async function apiLogout(): Promise<void> {
  try {
    await fetch(`${BASE}/logout.php`, {
      method: 'POST',
      credentials: 'include',
    })
  } finally {
    // The session is gone either way; never reuse its token.
    resetCsrfToken()
  }
}
