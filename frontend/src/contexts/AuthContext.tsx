import { createContext, useContext, useEffect, useState } from 'react'
import type { ReactNode } from 'react'
import type { User } from '@/types/User'
import { apiMe, apiLogout } from '@/api/auth'
import { AUTH_EXPIRED_EVENT } from '@/api/client'
import { identifyUser, resetAnalytics } from '@/utils/analytics'

interface AuthContextValue {
  user: User | null
  loading: boolean
  setUser: (user: User | null) => void
  logout: () => Promise<void>
}

const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser]       = useState<User | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    apiMe()
      .then(setUser)
      .finally(() => setLoading(false))
  }, [])

  // Any API 401 (expired session, revoked account) clears the user here; the
  // route guards then send the visitor back to /login automatically.
  useEffect(() => {
    const onAuthExpired = () => setUser(null)
    window.addEventListener(AUTH_EXPIRED_EVENT, onAuthExpired)
    return () => window.removeEventListener(AUTH_EXPIRED_EVENT, onAuthExpired)
  }, [])

  // Analytics identity follows the session: a signed-in account is identified
  // once (PostHog funnels and retention then work per person), and a logout or
  // expired session drops the identity again.
  useEffect(() => {
    if (user) identifyUser({ id: user.id, email: user.email, role: user.role })
    else resetAnalytics()
  }, [user])

  const logout = async () => {
    await apiLogout()
    setUser(null)
  }

  return (
    <AuthContext.Provider value={{ user, loading, setUser, logout }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider')
  return ctx
}
