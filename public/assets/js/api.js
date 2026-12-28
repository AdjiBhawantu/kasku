/**
 * ApiError membawa status HTTP, error.code, dan error.fields dari backend KasKu.
 */
export class ApiError extends Error {
  constructor(message, { status = 500, code = 'ERROR', fields = {} } = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.code = code;
    this.fields = fields;
  }
}

let bootCache = null;

export function getBoot() {
  if (bootCache) return bootCache;
  const el = document.getElementById('kasku-boot');
  if (!el) return { basePath: '', csrfToken: '', wallets: [], categories: [] };
  try {
    bootCache = JSON.parse(el.textContent || '{}');
  } catch {
    bootCache = { basePath: '', csrfToken: '', wallets: [], categories: [] };
  }
  return bootCache;
}

export function apiUrl(path) {
  const base = (getBoot().basePath || '').replace(/\/+$/, '');
  const clean = path.startsWith('/') ? path : '/' + path;
  return base + clean;
}

function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') || '' : getBoot().csrfToken || '';
}

/**
 * Wrapper fetch dengan CSRF token & X-HTTP-Method-Override untuk kompatibilitas InfinityFree.
 */
export async function apiRequest(path, { method = 'GET', body = null } = {}) {
  const upper = method.toUpperCase();
  const isOverride = upper === 'PUT' || upper === 'DELETE' || upper === 'PATCH';
  const fetchMethod = isOverride ? 'POST' : upper;

  const headers = {
    'Accept': 'application/json',
  };

  if (fetchMethod !== 'GET' && fetchMethod !== 'HEAD') {
    headers['X-CSRF-Token'] = getCsrfToken();
  }
  if (isOverride) {
    headers['X-HTTP-Method-Override'] = upper;
  }
  if (body !== null) {
    headers['Content-Type'] = 'application/json';
  }

  const res = await fetch(apiUrl(path), {
    method: fetchMethod,
    headers,
    credentials: 'same-origin',
    body: body !== null ? JSON.stringify(body) : undefined,
  });

  if (res.status === 401) {
    window.location.href = apiUrl('/login');
    throw new ApiError('Sesi berakhir. Mengalihkan ke halaman login...', { status: 401, code: 'UNAUTHENTICATED' });
  }

  let payload = null;
  try {
    payload = await res.json();
  } catch {
    throw new ApiError('Respons server tidak valid.', { status: res.status, code: 'INVALID_RESPONSE' });
  }

  if (!res.ok || !payload || payload.success === false) {
    const err = payload?.error || {};
    throw new ApiError(err.message || 'Terjadi kesalahan pada server.', {
      status: res.status,
      code: err.code || 'ERROR',
      fields: err.fields || {},
    });
  }

  return payload.data;
}
