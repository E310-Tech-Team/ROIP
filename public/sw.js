const CACHE_VERSION = 'lb-hub-v2';
const STATIC_CACHE = `${CACHE_VERSION}-static`;
const DYNAMIC_CACHE = `${CACHE_VERSION}-dynamic`;
const OFFLINE_URL = '/offline.html';

// Pre-cache only truly static shell assets.
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/images/logo.png',
    '/images/icon-192x192.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) =>
            cache.addAll(PRECACHE_ASSETS.map((url) => new Request(url, { cache: 'reload' })))
        )
    );

    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) =>
            Promise.all(
                cacheNames.map((cacheName) => {
                    if (![STATIC_CACHE, DYNAMIC_CACHE].includes(cacheName)) {
                        return caches.delete(cacheName);
                    }
                    return Promise.resolve();
                })
            )
        )
    );

    self.clients.claim();
});

const isStaticAsset = (requestUrl) => {
    const { pathname } = new URL(requestUrl);

    if (pathname.startsWith('/build/')) {
        return true;
    }

    return /\.(?:css|js|png|jpg|jpeg|gif|svg|ico|webp|ttf|otf|woff|woff2)$/.test(pathname);
};

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (!request.url.startsWith(self.location.origin) || request.method !== 'GET') {
        return;
    }

    // Always prefer fresh HTML so users see new deployments quickly.
    const isDocumentRequest =
        request.mode === 'navigate' ||
        (request.headers.get('accept') || '').includes('text/html');

    if (isDocumentRequest) {
        event.respondWith(
            fetch(request)
                .then((response) => response)
                .catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Static assets: stale-while-revalidate for speed.
    if (isStaticAsset(request.url)) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const networkFetch = fetch(request)
                    .then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                            const responseToCache = networkResponse.clone();
                            caches.open(DYNAMIC_CACHE).then((cache) => cache.put(request, responseToCache));
                        }
                        return networkResponse;
                    })
                    .catch(() => cachedResponse);

                return cachedResponse || networkFetch;
            })
        );
        return;
    }

    // Everything else: network first, fallback to cache.
    event.respondWith(
        fetch(request)
            .then((response) => response)
            .catch(() => caches.match(request))
    );
});
