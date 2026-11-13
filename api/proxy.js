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
  if (pathname === '/api' || pathname.startsWith('/api/')) return pathname;
  if (pathname === '/media' || pathname.startsWith('/media/')) return pathname;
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
  const query = new URLSearchParams(requestUrl.search);
  const proxyPaths = query.getAll('__proxy_path');
  const backendPath = getBackendPath(proxyPaths[0]);

  if (!backendPath) {
    res.statusCode = 404;
    res.setHeader('content-type', 'application/json; charset=utf-8');
    res.end(JSON.stringify({ error: { message: 'No API route matches this request.' } }));
    return;
  }

  query.delete('__proxy_path');
  proxyPaths.slice(1).forEach((value) => query.append('__proxy_path', value));
  const backendUrl = new URL(backendPath, BACKEND_ORIGIN);
  backendUrl.search = query.toString();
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
