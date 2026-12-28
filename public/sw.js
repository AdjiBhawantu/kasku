/* KasKu Service Worker — Hanya cache aset statis (NFR-PRV-01)
 * Tidak pernah menyimpan cache halaman HTML atau response /api/* yang berisi data keuangan.
 */
const CACHE_NAME = 'kasku-static-v1';

const STATIC_ASSETS = [
  'assets/css/tokens.css',
  'assets/css/base.css',
  'assets/css/layout.css',
  'assets/css/components.css',
  'assets/vendor/icons.js',
  'assets/icons/icon.svg',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => undefined)
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Jangan pernah cache API, halaman HTML, atau ekspor CSV (NFR-PRV-01)
  if (
    url.pathname.includes('/api/') ||
    url.pathname.includes('/export/') ||
    req.mode === 'navigate'
  ) {
    return;
  }

  // Hanya cache aset statis di bawah /assets/
  if (!url.pathname.includes('/assets/')) return;

  event.respondWith(
    caches.match(req).then((cached) => {
      if (cached) return cached;
      return fetch(req).then((res) => {
        if (res && res.status === 200 && res.type === 'basic') {
          const clone = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, clone)).catch(() => undefined);
        }
        return res;
      });
    })
  );
});
