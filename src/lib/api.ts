/** Thin client for the PHP JSON API. Same-origin, session cookie, CSRF header. */

const PREFIX = '/api';

/** Fired after a staff write so any open page can refetch public content. */
export const CONTENT_UPDATED_EVENT = 'gira:content-updated';
/** localStorage marker used to notify the same site open in another tab. */
export const CONTENT_UPDATED_KEY = 'gira:content-updated-at';

export class ApiError extends Error {
  status: number;
  fields: Record<string, string>;

  constructor(message: string, status = 500, fields: Record<string, string> = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

let csrfToken: string | null = null;
let csrfRequest: Promise<string> | null = null;

export function setCsrfToken(token: string | null): void {
  csrfToken = token;
}

async function fetchCsrf(): Promise<string> {
  if (csrfToken) return csrfToken;
  if (!csrfRequest) {
    csrfRequest = fetch(`${PREFIX}/csrf`, { credentials: 'include' })
      .then(async (res) => {
        const payload = await res.json();
        const token = payload?.data?.token as string | undefined;
        if (!token) throw new ApiError('Could not establish a secure session.', res.status);
        csrfToken = token;
        return token;
      })
      .finally(() => {
        csrfRequest = null;
      });
  }
  return csrfRequest;
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

async function request<T>(method: Method, path: string, body?: unknown, retry = true): Promise<T> {
  const url = path.startsWith('http') || path.startsWith('/api') ? path : `${PREFIX}${path}`;
  const headers: Record<string, string> = {};
  let payload: BodyInit | undefined;

  if (body instanceof FormData) {
    payload = body;
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }
  if (method !== 'GET') {
    headers['X-CSRF-Token'] = await fetchCsrf();
  }

  const response = await fetch(url, { method, headers, body: payload, credentials: 'include', cache: 'no-store' });
  const text = await response.text();
  let json: any = null;
  try {
    json = text ? JSON.parse(text) : null;
  } catch {
    throw new ApiError('The server returned an unreadable response.', response.status);
  }

  if (!response.ok) {
    // A 401 means the PHP session is gone (expired or cleaned up). Tell the
    // app so it can return to sign-in instead of showing a raw API error on
    // whatever action the user attempted, such as a file upload.
    if (response.status === 401 && !path.startsWith('/auth/')) {
      window.dispatchEvent(new Event('gira:auth-expired'));
    }
    const message: string = json?.error?.message ?? 'The request could not be completed.';
    // A stale CSRF token surfaces as 403; refresh it once and retry.
    if (response.status === 403 && retry && /security token|csrf/i.test(message)) {
      csrfToken = null;
      return request<T>(method, path, body, false);
    }
    throw new ApiError(message, response.status, json?.error?.fields ?? {});
  }

  // Staff writes change the public catalogue and institutional settings. Tell
  // the site shell so public pages refresh instead of showing cached content.
  if (method !== 'GET' && /^\/(admin|manager)\//.test(path)) {
    window.dispatchEvent(new Event(CONTENT_UPDATED_EVENT));
    try {
      // The storage event reaches other tabs of this site; localStorage can be
      // unavailable in privacy modes, which must not break the write itself.
      window.localStorage.setItem(CONTENT_UPDATED_KEY, String(Date.now()));
    } catch {
      /* ignore unavailable storage */
    }
  }

  return (json?.data ?? json) as T;
}

export const api = {
  get: <T>(path: string) => request<T>('GET', path),
  post: <T>(path: string, body?: unknown) => request<T>('POST', path, body),
  put: <T>(path: string, body?: unknown) => request<T>('PUT', path, body),
  patch: <T>(path: string, body?: unknown) => request<T>('PATCH', path, body),
  del: <T>(path: string, body?: unknown) => request<T>('DELETE', path, body),
};

export function queryString(params: Record<string, string | number | null | undefined>): string {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') search.set(key, String(value));
  });
  const text = search.toString();
  return text ? `?${text}` : '';
}

/** Upload a file to the staff upload endpoint and return its public URL (when public). */
export async function uploadFile(
  file: File,
  bucket: 'public' | 'course' | 'service' | 'order' | 'resource' = 'public',
  relatedId?: number,
): Promise<{ id: number; path: string; name: string; url: string | null }> {
  const form = new FormData();
  form.append('file', file);
  form.append('bucket', bucket);
  if (relatedId) form.append('related_id', String(relatedId));
  const result = await api.post<{ file: { id: number; path: string; name: string }; url: string | null }>('/admin/uploads', form);
  return { ...result.file, url: result.url };
}

/** Resolve a stored asset path. Missing legacy files are handled by AssetImage. */
export function assetUrl(path: string | null | undefined): string | null {
  if (!path) return null;
  const value = String(path).trim();
  if (!value) return null;
  if (/^(https?:)?\/\//i.test(value) || /^(data|blob):/i.test(value)) return value;

  // Legacy records store public files as uploads/banners/... or ../uploads/...
  // Those paths reached the old PHP site directly; in this platform they are
  // served from the public storage bucket through the /media endpoint.
  const clean = value.replace(/\\/g, '/').replace(/^(\.\.\/)+/, '').replace(/^\.?\//, '');
  if (clean.startsWith('uploads/')) return `/media/public/${clean}`;
  if (clean.startsWith('public/')) return `/media/${clean}`;
  return `/${clean}`;
}
