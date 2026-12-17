/*
 * Service worker SmartKos.
 * - Halaman (HTML) selalu diambil dari jaringan dan tidak pernah disimpan, supaya data akun tidak bocor ke cache.
 * - Jika offline, pengguna melihat halaman /offline.
 * - Aset statis (CSS, JS, gambar) disimpan agar aplikasi terasa cepat.
 */
const VERSION = 'studio-tour-v1';
const STATIC_CACHE = `smartkos-static-${VERSION}`;
const OFFLINE_URL = '/offline';
const PRECACHE = [OFFLINE_URL, '/images/logo.png', '/images/favicon.png', '/images/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('smartkos-static-') && key !== STATIC_CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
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

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(async () => (await caches.match(OFFLINE_URL)) || new Response('SmartKos sedang offline. Coba lagi setelah terhubung.', {status: 503, headers: {'Content-Type': 'text/plain; charset=utf-8'}})));

        return;
    }

    if (['/build/', '/images/', '/fonts/'].some((prefix) => url.pathname.startsWith(prefix))) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(request);
                const refresh = fetch(request)
                    .then((response) => {
                        if (response.ok) {
                            cache.put(request, response.clone());
                        }

                        return response;
                    })
                    .catch(() => cached || Response.error());

                return cached || refresh;
            }),
        );
    }
});
