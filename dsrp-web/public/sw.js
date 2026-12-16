const SHELL_CACHE = 'dsrp-shell-v3';
const ASSETS_CACHE = 'dsrp-assets-v3';
const PAGES_CACHE = 'dsrp-pages-v3';
const ALLOWED_CACHES = new Set([SHELL_CACHE, ASSETS_CACHE, PAGES_CACHE]);

const PRECACHE_URLS = [
    '/offline',
    '/manifest.json',
    '/images/dsrp-logo.png',
    '/images/dsrp-icon-192.png',
    '/images/dsrp-icon-512.png'
];

const BYPASS_PREFIXES = [
    '/api',
    '/admin',
    '/portal',
    '/login',
    '/logout',
    '/donasi',
    '/cek-kuitansi',
    '/program',
    '/storage/proofs',
    '/up',
    '/sanctum'
];

function shouldBypassCache(pathname) {
    return BYPASS_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix + '/'));
}

function isStaticAsset(pathname) {
    if (pathname.startsWith('/storage/proofs/')) {
        return false;
    }
    return pathname.startsWith('/build/')
        || pathname.startsWith('/images/')
        || /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?|ttf)$/i.test(pathname);
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE).then((cache) =>
            Promise.allSettled(
                PRECACHE_URLS.map((url) => cache.add(new Request(url, { cache: 'reload' })))
            )
        ).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key.startsWith('dsrp-') && !ALLOWED_CACHES.has(key))
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    const type = event.data && event.data.type;
    if (type === 'SKIP_WAITING') {
        self.skipWaiting();
    } else if (type === 'CLEAR_PAGES_CACHE') {
        caches.delete(PAGES_CACHE);
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Completely bypass Service Worker for binary/document downloads (.apk, .zip, .pdf, .csv)
    if (
        url.pathname === '/unduh-apk' ||
        url.pathname.startsWith('/downloads/') ||
        /\.(apk|zip|pdf|csv)$/i.test(url.pathname)
    ) {
        return;
    }

    // Never cache authenticated, portal, admin, login, or API endpoints
    if (shouldBypassCache(url.pathname)) {
        if (request.mode === 'navigate') {
            event.respondWith(
                fetch(request).catch(async () => {
                    const cachedOffline = await caches.match('/offline');
                    return cachedOffline || Response.error();
                })
            );
        }
        return;
    }

    // Vite hashed assets (/build/*): Cache-First
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((response) => {
                    if (response && response.ok && response.type === 'basic') {
                        const clone = response.clone();
                        caches.open(ASSETS_CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Other static media & icons: Stale-While-Revalidate
    if (isStaticAsset(url.pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const networkFetch = fetch(request)
                    .then((response) => {
                        if (response && response.ok && response.type === 'basic') {
                            const clone = response.clone();
                            caches.open(ASSETS_CACHE).then((cache) => cache.put(request, clone));
                        }
                        return response;
                    })
                    .catch(() => cached);

                return cached || networkFetch;
            })
        );
        return;
    }

    // Public informational HTML pages: Network-First with Offline fallback (never cache authenticated pages)
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok && response.type === 'basic') {
                        const clone = response.clone();
                        clone.text().then((html) => {
                            if (!html.includes('data-auth="1"')) {
                                caches.open(PAGES_CACHE).then((cache) => cache.put(request, new Response(html, {
                                    status: response.status,
                                    statusText: response.statusText,
                                    headers: response.headers
                                })));
                            }
                        }).catch(() => {});
                    }
                    return response;
                })
                .catch(async () => {
                    const cachedPage = await caches.match(request);
                    if (cachedPage) {
                        return cachedPage;
                    }
                    const offlinePage = await caches.match('/offline');
                    return offlinePage || Response.error();
                })
        );
    }
});
