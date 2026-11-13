import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';

const BACKEND_ORIGIN = 'https://api.kinyamupira.com';
const HOP_BY_HOP_HEADERS = new Set([
  'connection',
  'keep-alive',
  'proxy-authenticate',
  'proxy-authorization',
  'te',
  'trailer',
  'transfer-encoding',
  'upgrade',
  'host',
]);

export const config = {
  api: {
    bodyParser: false,
  },
};

function getBackendPath(pathname) {
  if (pathname === '/api') return '/api';
  if (pathname === '/api/media') return '/media';
  if (pathname.startsWith('/api/media/')) return pathname.slice('/api'.length);
  if (pathname.startsWith('/api/')) return pathname;
  return null;
}

function copyRequestHeaders(source) {
  const headers = new Headers();

  for (const [name, value] of Object.entries(source)) {
    if (value === undefined || HOP_BY_HOP_HEADERS.has(name)) continue;
    headers.set(name, Array.isArray(value) ? value.join(', ') : value);
  }

  return headers;
}

function sendUnavailable(res) {
  if (res.destroyed) return;
  if (res.headersSent) {
    res.destroy();
    return;
  }

  res.statusCode = 502;
  res.setHeader('content-type', 'application/json; charset=utf-8');
  res.end(JSON.stringify({ error: { message: 'The API service is temporarily unavailable.' } }));
}

export default async function handler(req, res) {
  const requestUrl = new URL(req.url || '/', 'https://vercel.local');
  const backendPath = getBackendPath(requestUrl.pathname);

  if (!backendPath) {
    res.statusCode = 404;
    res.setHeader('content-type', 'application/json; charset=utf-8');
    res.end(JSON.stringify({ error: { message: 'No API route matches this request.' } }));
    return;
  }

  const backendUrl = new URL(`${backendPath}${requestUrl.search}`, BACKEND_ORIGIN);
  const init = {
    method: req.method,
    headers: copyRequestHeaders(req.headers),
    redirect: 'manual',
  };

  if (req.method !== 'GET' && req.method !== 'HEAD') {
    init.body = req;
    init.duplex = 'half';
  }

  try {
    const upstream = await fetch(backendUrl, init);
    res.statusCode = upstream.status;

    for (const [name, value] of upstream.headers) {
      if (HOP_BY_HOP_HEADERS.has(name) || name === 'content-length' || name === 'set-cookie') continue;
      res.setHeader(name, value);
    }

    const setCookies = upstream.headers.getSetCookie?.();
    if (setCookies?.length) {
      res.setHeader('set-cookie', setCookies);
    } else {
      const setCookie = upstream.headers.get('set-cookie');
      if (setCookie) res.setHeader('set-cookie', setCookie);
    }

    if (!upstream.body) {
      res.end();
      return;
    }

    await pipeline(Readable.fromWeb(upstream.body), res);
  } catch (error) {
    console.error('Vercel API proxy request failed:', error);
    sendUnavailable(res);
  }
}
