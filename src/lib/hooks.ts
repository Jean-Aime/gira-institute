import { useCallback, useEffect, useRef, useState } from 'react';
import { ApiError, api } from './api';

interface ApiState<T> {
  data: T | null;
  loading: boolean;
  error: string | null;
  reload: () => void;
  setData: (value: T | null) => void;
}

/** Fetch a GET endpoint and keep it in component state. Pass null to skip. */
export function useApi<T>(path: string | null, deps: unknown[] = []): ApiState<T> {
  const [data, setData] = useState<T | null>(null);
  const [loading, setLoading] = useState(Boolean(path));
  const [error, setError] = useState<string | null>(null);
  const [version, setVersion] = useState(0);
  const mounted = useRef(true);

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  useEffect(() => {
    if (!path) {
      setLoading(false);
      return;
    }
    setLoading(true);
    setError(null);
    api
      .get<T>(path)
      .then((result) => {
        if (mounted.current) setData(result);
      })
      .catch((err: unknown) => {
        if (mounted.current) setError(err instanceof ApiError ? err.message : 'Unable to load this data.');
      })
      .finally(() => {
        if (mounted.current) setLoading(false);
      });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [path, version, ...deps]);

  const reload = useCallback(() => setVersion((v) => v + 1), []);
  return { data, loading, error, reload, setData };
}

interface ActionState {
  pending: boolean;
  error: string | null;
  fields: Record<string, string>;
}

/** Run a mutating call with pending/error state and optional success handler. */
export function useAction() {
  const [state, setState] = useState<ActionState>({ pending: false, error: null, fields: {} });

  const run = useCallback(async <T,>(fn: () => Promise<T>, onSuccess?: (result: T) => void): Promise<T | null> => {
    setState({ pending: true, error: null, fields: {} });
    try {
      const result = await fn();
      setState({ pending: false, error: null, fields: {} });
      onSuccess?.(result);
      return result;
    } catch (err) {
      const apiError = err instanceof ApiError ? err : null;
      setState({
        pending: false,
        error: apiError?.message ?? 'The action could not be completed.',
        fields: apiError?.fields ?? {},
      });
      return null;
    }
  }, []);

  return { ...state, run, clearError: () => setState({ pending: false, error: null, fields: {} }) };
}

export function useDebounced<T>(value: T, delay = 350): T {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const timer = window.setTimeout(() => setDebounced(value), delay);
    return () => window.clearTimeout(timer);
  }, [value, delay]);
  return debounced;
}

export function usePageTitle(title: string): void {
  useEffect(() => {
    document.title = `${title} | GLOBAL Institute`;
  }, [title]);
}
