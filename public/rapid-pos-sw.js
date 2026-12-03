// Bill&Bite Rapid Bill Offline POS Service Worker
// Scoped to /rapid-bill or /admin/rapid-bill so it never conflicts with /firebase-messaging-sw.js
const CACHE_NAME = 'bb-rapid-pos-v8';

const CACHEABLE_CDN_HOSTS = [
  'code.jquery.com',
  'cdnjs.cloudflare.com',
  'cdn.jsdelivr.net',
  'fonts.googleapis.com',
  'fonts.gstatic.com',
  'unpkg.com',
];

const STATIC_EXT_REGEX = /\.(css|js|png|svg|jpg|jpeg|webp|ico|woff|woff2|ttf|eot)$/i;

const CORE_LOCAL_ASSETS = [
  './js/jquery-3.6.0.min.js',
  './js/rapid-bill-offline.js?v=8',
  './admin_template/css/style.css',
  './admin_template/css/style-preset.css',
  './admin_template/css/order-terminal.css',
  './admin_template/fonts/fontawesome.css',
  './admin_template/fonts/tabler-icons.min.css',
  './admin_template/js/plugins/popper.min.js',
  './admin_template/js/plugins/simplebar.min.js',
  './admin_template/js/plugins/bootstrap.min.js',
  './admin_template/js/pcoded.js',
  './admin_template/js/plugins/feather.min.js',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      const scopeBase = (self.registration && self.registration.scope)
        ? self.registration.scope.replace(/\/$/, '')
        : new URL('./rapid-bill', self.location.href).href;

      const urlsToPrecache = CORE_LOCAL_ASSETS
        .map((relPath) => new URL(relPath, self.location.href).href)
        .concat([
          scopeBase,
          scopeBase + '/offline-invoice',
        ]);

      return Promise.all(
        urlsToPrecache.map((fullUrl) =>
          fetch(new Request(fullUrl, { credentials: 'same-origin' }))
            .then((res) => (res && res.status === 200 ? cache.put(fullUrl, res) : null))
            .catch(() => {})
        )
      );
    }).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((k) => k.startsWith('bb-rapid-pos-') && k !== CACHE_NAME)
          .map((k) => caches.delete(k))
      )
    ).then(() => self.clients.claim())
  );
});

// Warm-cache Rapid Bill HTML + its critical local & CDN assets on first online visit
self.addEventListener('message', (event) => {
  const data = event.data || {};
  if (data.type !== 'WARM_CACHE' || !Array.isArray(data.urls)) return;

  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) =>
      Promise.all(
        data.urls.map((rawUrl) => {
          try {
            const targetUrl = new URL(rawUrl, self.location.origin);
            const isSameOrigin = targetUrl.origin === self.location.origin;
            const isAllowedCdn = CACHEABLE_CDN_HOSTS.includes(targetUrl.hostname);
            if (!isSameOrigin && !isAllowedCdn) return Promise.resolve();

            const req = isSameOrigin
              ? new Request(targetUrl.href, { credentials: 'same-origin' })
              : new Request(targetUrl.href, { mode: 'no-cors' });

            return fetch(req)
              .then((res) => {
                if (res && (res.status === 200 || res.type === 'opaque')) {
                  return cache.put(targetUrl.href, res.clone());
                }
              })
              .catch(() => {});
          } catch (e) {
            return Promise.resolve();
          }
        })
      )
    )
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;

  // Never intercept non-GET requests (store / sync-batch POSTs) or connectivity pings
  if (req.method !== 'GET') return;

  let url;
  try {
    url = new URL(req.url);
  } catch (e) {
    return;
  }

  if (url.pathname.includes('/rapid-bill/ping') || url.pathname.includes('/qr-notifications')) {
    return;
  }

  // Network-First for Rapid Bill HTML navigation (always fresh online; falls back to cached page offline)
  if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
    event.respondWith(
      fetch(req)
        .then((networkRes) => {
          if (networkRes && networkRes.status === 200 && networkRes.type === 'basic') {
            const clone = networkRes.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, clone)).catch(() => {});
          }
          return networkRes;
        })
        .catch(() =>
          caches.match(req, { ignoreSearch: true }).then((cached) => {
            if (cached) return cached;
            return new Response(
              '<html><body style="font-family:sans-serif;text-align:center;padding:40px;"><h2>Offline Mode</h2><p>Please reconnect briefly to load Rapid Bill POS once.</p></body></html>',
              { status: 503, headers: { 'Content-Type': 'text/html' } }
            );
          })
        )
    );
    return;
  }

  const isSameOriginStatic = url.origin === self.location.origin && STATIC_EXT_REGEX.test(url.pathname);
  const isAllowedCdn = CACHEABLE_CDN_HOSTS.includes(url.hostname);

  // Stale-While-Revalidate for local static assets & whitelisted CDN assets (jQuery, FontAwesome, Google Fonts, Leaflet)
  if (isSameOriginStatic || isAllowedCdn) {
    const matchOpts = isSameOriginStatic ? { ignoreSearch: true } : undefined;
    event.respondWith(
      caches.match(req, matchOpts).then((cached) => {
        const networkFetch = fetch(req)
          .then((res) => {
            if (res && (res.status === 200 || res.type === 'opaque')) {
              const clone = res.clone();
              caches.open(CACHE_NAME).then((cache) => cache.put(req, clone)).catch(() => {});
            }
            return res;
          })
          .catch(() => {
            if (cached) return cached;
            // Silent graceful fallback for uncached fonts/CSS while offline
            if (url.hostname === 'fonts.googleapis.com' || url.pathname.endsWith('.css')) {
              return new Response('', { status: 200, headers: { 'Content-Type': 'text/css' } });
            }
            return new Response('', { status: 504 });
          });

        return cached || networkFetch;
      })
    );
  }
});
