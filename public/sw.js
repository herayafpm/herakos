/*
 * Herakos Service Worker
 * PWA ringan untuk shared hosting: cache aset statis & halaman offline,
 * tanpa pernah menyimpan halaman terautentikasi (/manage, /portal, /notifikasi, dll).
 */
const VERSION = 'v1.1.0';
const STATIC_CACHE = `herakos-static-${VERSION}`;
const RUNTIME_CACHE = `herakos-runtime-${VERSION}`;
const OFFLINE_URL = '/offline.html';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/site.webmanifest',
    '/favicon.ico',
    '/favicon.svg',
    '/apple-touch-icon.png',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/images/logo/herakos-mark.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== STATIC_CACHE && key !== RUNTIME_CACHE)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

function isCacheableAsset(url) {
    return (
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/images/') ||
        url.pathname.startsWith('/icons/') ||
        ['/favicon.ico', '/favicon.svg', '/apple-touch-icon.png', OFFLINE_URL, '/site.webmanifest'].includes(url.pathname)
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    // Navigasi halaman: selalu jaringan; saat offline tampilkan halaman offline (tanpa cache HTML terautentikasi).
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() =>
                caches.match(OFFLINE_URL).then(
                    (cached) =>
                        cached ||
                        new Response('Anda sedang offline.', {
                            status: 503,
                            headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                        }),
                ),
            ),
        );

        return;
    }

    // Permintaan Inertia/JSON dinamis tidak di-cache.
    if (request.headers.get('X-Inertia') === 'true') {
        return;
    }

    if (isCacheableAsset(url)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request)
                    .then((response) => {
                        if (response.ok && response.type === 'basic') {
                            const copy = response.clone();
                            caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
                        }

                        return response;
                    })
                    .catch(() => cached || Response.error());
            }),
        );

        return;
    }

    // Foto properti (/storage/...): stale-while-revalidate.
    if (url.pathname.startsWith('/storage/')) {
        event.respondWith(
            caches.open(RUNTIME_CACHE).then((cache) =>
                cache.match(request).then((cached) => {
                    const network = fetch(request)
                        .then((response) => {
                            if (response.ok) {
                                cache.put(request, response.clone());
                            }

                            return response;
                        })
                        .catch(() => cached);

                    return cached || network;
                }),
            ),
        );
    }
});

// Web Push: menerima notifikasi dari server saat aplikasi/PWA tertutup maupun terbuka.
self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = { title: 'Herakos', body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Herakos';
    const options = {
        body: payload.body || '',
        icon: payload.icon || '/icons/icon-192.png',
        badge: payload.badge || '/icons/icon-192.png',
        data: { url: payload.url || '/notifikasi' },
    };

    if (payload.tag) {
        options.tag = payload.tag;
    }

    event.waitUntil(self.registration.showNotification(title, options));
});

// Klik notifikasi browser: fokus ke tab aplikasi yang terbuka atau buka URL terkait.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if ('focus' in client) {
                    client.focus();

                    if ('navigate' in client) {
                        client.navigate(target).catch(() => {});
                    }

                    return;
                }
            }

            if (self.clients.openWindow) {
                return self.clients.openWindow(target);
            }
        }),
    );
});
