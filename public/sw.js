const CACHE_NAME = 'sma-almumin-v5-20261212a';
const STATIC_ASSETS = [
  '/assets/css/app.css?v=20261212k',
  '/assets/css/site.css?v=20261211c',
  '/assets/js/app.js?v=20261211b',
  '/assets/js/site.js?v=20261212a',
  '/manifest.json',
  '/offline.html'
];

// Install: cache aset publik. Satu aset yang hilang tidak boleh menggagalkan
// seluruh instalasi service worker.
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(async (cache) => {
      await Promise.all(
        STATIC_ASSETS.map((asset) => cache.add(asset).catch(() => undefined))
      );
    })
  );
  self.skipWaiting();
});

// Activate: hapus cache versi lama.
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((names) =>
      Promise.all(
        names.filter((name) => name !== CACHE_NAME).map((name) => caches.delete(name))
      )
    )
  );
  self.clients.claim();
});

function isStaticAsset(url) {
  return url.origin === location.origin && (
    url.pathname.startsWith('/assets/') ||
    url.pathname === '/manifest.json' ||
    url.pathname === '/offline.html'
  );
}

self.addEventListener('fetch', (event) => {
  const request = event.request;

  // Hanya GET same-origin yang ditangani.
  if (request.method !== 'GET') return;
  const url = new URL(request.url);
  if (url.origin !== location.origin) return;

  // Area terautentikasi dan API tidak pernah boleh masuk Cache Storage:
  // perangkat sekolah dipakai bergantian, sedangkan cache bersifat per-origin
  // (bukan per-sesi/per-user).
  if (
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/student/') ||
    url.pathname.startsWith('/admin/') ||
    url.pathname.startsWith('/login') ||
    url.pathname.startsWith('/logout') ||
    url.pathname.startsWith('/media/avatar/')
  ) {
    return;
  }

  // Navigasi: network-first, fallback halaman offline. Respons HTML tidak
  // disimpan agar konten dinamis tidak tersaji dari cache.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match('/offline.html'))
    );
    return;
  }

  // Aset publik: cache-first, lalu isi cache dari jaringan.
  if (isStaticAsset(url)) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) return cached;
        return fetch(request).then((response) => {
          if (response.ok) {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          }
          return response;
        });
      })
    );
  }
});
