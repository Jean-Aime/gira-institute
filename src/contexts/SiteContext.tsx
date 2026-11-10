import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { api } from '../lib/api';
import type { SiteBootstrap } from '../types';

interface SiteValue {
  site: SiteBootstrap | null;
  loading: boolean;
  error: string | null;
  reload: () => void;
}

const SiteContext = createContext<SiteValue | null>(null);

export function SiteProvider({ children }: { children: ReactNode }) {
  const [site, setSite] = useState<SiteBootstrap | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [version, setVersion] = useState(0);

  useEffect(() => {
    let active = true;
    setLoading(true);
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
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [version]);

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
