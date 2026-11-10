import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { ApiError, api, setCsrfToken } from '../lib/api';
import type { User } from '../types';

interface AuthValue {
  user: User | null;
  loading: boolean;
  login: (email: string, password: string) => Promise<User>;
  register: (fullName: string, email: string, password: string, confirmation: string) => Promise<User>;
  logout: () => Promise<void>;
  refresh: () => Promise<void>;
  can: (permission: string) => boolean;
  homePath: string;
  sessionExpired: boolean;
}

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);
  const [sessionExpired, setSessionExpired] = useState(false);

  useEffect(() => {
    let active = true;
    api
      .get<{ user: User | null; csrf_token: string }>('/auth/me')
      .then((result) => {
        if (!active) return;
        setCsrfToken(result.csrf_token);
        setUser(result.user);
      })
      .catch(() => {
        if (active) setUser(null);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  // A request that returns 401 clears the stale user, which sends protected
  // routes back to sign-in with an explanation.
  useEffect(() => {
    const expire = () => {
      setCsrfToken(null);
      setUser(null);
      setSessionExpired(true);
    };
    window.addEventListener('gira:auth-expired', expire);
    return () => window.removeEventListener('gira:auth-expired', expire);
  }, []);

  // Check the session when the user returns to the tab, so an upload is not
  // the first request to discover that the session has expired.
  useEffect(() => {
    if (!user) return;
    const check = () => {
      if (document.visibilityState !== 'visible') return;
      api
        .get<{ user: User | null; csrf_token: string }>('/auth/me')
        .then((result) => {
          setCsrfToken(result.csrf_token);
          if (!result.user) {
            setUser(null);
            setSessionExpired(true);
          }
        })
        .catch((err) => {
          if (err instanceof ApiError && err.status === 401) {
            setUser(null);
            setSessionExpired(true);
          }
        });
    };
    window.addEventListener('focus', check);
    document.addEventListener('visibilitychange', check);
    return () => {
      window.removeEventListener('focus', check);
      document.removeEventListener('visibilitychange', check);
    };
  }, [user]);

  const login = useCallback(async (email: string, password: string) => {
    const result = await api.post<{ user: User; csrf_token: string }>('/auth/login', { email, password });
    setCsrfToken(result.csrf_token);
    setSessionExpired(false);
    setUser(result.user);
    return result.user;
  }, []);

  const register = useCallback(async (fullName: string, email: string, password: string, confirmation: string) => {
    const result = await api.post<{ user: User; csrf_token: string }>('/auth/register', {
      full_name: fullName,
      email,
      password,
      password_confirmation: confirmation,
    });
    setCsrfToken(result.csrf_token);
    setSessionExpired(false);
    setUser(result.user);
    return result.user;
  }, []);

  const logout = useCallback(async () => {
    try {
      await api.post('/auth/logout');
    } catch (err) {
      if (!(err instanceof ApiError) || err.status !== 401) throw err;
    }
    setCsrfToken(null);
    setSessionExpired(false);
    setUser(null);
  }, []);

  const refresh = useCallback(async () => {
    const result = await api.get<{ user: User | null; csrf_token: string }>('/auth/me');
    setCsrfToken(result.csrf_token);
    setSessionExpired(false);
    setUser(result.user);
  }, []);

  const can = useCallback(
    (permission: string) => {
      if (!user) return false;
      return user.role === 'admin' || user.permissions.includes(permission);
    },
    [user],
  );

  const value = useMemo<AuthValue>(
    () => ({
      user,
      loading,
      login,
      register,
      logout,
      refresh,
      can,
      homePath: user?.role === 'admin' ? '/admin' : user?.role === 'manager' ? '/manager' : '/dashboard',
      sessionExpired,
    }),
    [user, loading, login, register, logout, refresh, can, sessionExpired],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthValue {
  const context = useContext(AuthContext);
  if (!context) throw new Error('useAuth must be used inside AuthProvider');
  return context;
}
