import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { useLocation } from 'react-router-dom';
import { CONTENT_UPDATED_EVENT, CONTENT_UPDATED_KEY, api } from '../lib/api';
import type { SiteBootstrap } from '../types';

interface SiteValue {
  site: SiteBootstrap | null;
  loading: boolean;
  error: string | null;
  reload: () => void;
}

const SiteContext = createContext<SiteValue | null>(null);

export function SiteProvider({ children }: { children: ReactNode }) {
  const { pathname } = useLocation();
  const [site, setSite] = useState<SiteBootstrap | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [version, setVersion] = useState(0);
  const loaded = useRef(false);

  // The bootstrap payload carries institutional settings, banners, team members
  // and featured catalogue entries. Refetch it on navigation and after a staff
  // write so public pages always reflect what administrators just saved; the
  // previously loaded payload stays visible while the refresh is in flight.
  useEffect(() => {
    let active = true;
    if (!loaded.current) setLoading(true);
    api
      .get<SiteBootstrap>('/site')
      .then((result) => {
        if (active) {
          setSite(result);
          setError(null);
        }
      })
      .catch(() => {
        if (active) setError('The institute information could not be loaded.');
      })
      .finally(() => {
        if (active) {
          loaded.current = true;
          setLoading(false);
        }
      });
    return () => {
      active = false;
    };
  }, [version, pathname]);

  useEffect(() => {
    const refresh = () => setVersion((v) => v + 1);
    const onVisibility = () => {
      if (document.visibilityState === 'visible') refresh();
    };
    const onStorage = (event: StorageEvent) => {
      if (event.key === CONTENT_UPDATED_KEY) refresh();
    };
    window.addEventListener(CONTENT_UPDATED_EVENT, refresh);
    window.addEventListener('focus', refresh);
    window.addEventListener('storage', onStorage);
    document.addEventListener('visibilitychange', onVisibility);
    return () => {
      window.removeEventListener(CONTENT_UPDATED_EVENT, refresh);
      window.removeEventListener('focus', refresh);
      window.removeEventListener('storage', onStorage);
      document.removeEventListener('visibilitychange', onVisibility);
    };
  }, []);

  const reload = useCallback(() => setVersion((v) => v + 1), []);
  const value = useMemo(() => ({ site, loading, error, reload }), [site, loading, error, reload]);

  return <SiteContext.Provider value={value}>{children}</SiteContext.Provider>;
}

export function useSite(): SiteValue {
  const context = useContext(SiteContext);
  if (!context) throw new Error('useSite must be used inside SiteProvider');
  return context;
}

export function useSettings() {
  const { site } = useSite();
  return site?.settings ?? {};
}
