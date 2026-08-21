const CACHE_NAME = 'restaurante-static-v4';
const RUNTIME_CACHE = 'restaurante-runtime-v2';

const STATIC_FILES = [
    '/offline',
    '/manifest.webmanifest',
    '/manifest-mesero.webmanifest',
    '/images/restaurante_demo-logo.png',
    '/icons/icon-192.png',
    '/icons/icon-512.png'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(STATIC_FILES))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);

    // Nunca guardar operaciones de Laravel, Livewire o formularios.
    if (
        request.method !== 'GET' ||
        request.url.includes('/livewire/') ||
        request.url.includes('/api/')
    ) {
        return;
    }

    if (
        url.origin === self.location.origin &&
        (
            url.pathname.startsWith('/build/') ||
            url.pathname.startsWith('/icons/') ||
            url.pathname.startsWith('/images/')
        )
    ) {
        event.respondWith(
            caches.open(RUNTIME_CACHE).then(async cache => {
                const cached = await cache.match(request);
                const fresh = fetch(request)
                    .then(response => {
                        if (response && response.ok) {
                            cache.put(request, response.clone());
                        }

                        return response;
                    })
                    .catch(() => cached);

                return cached || fresh;
            })
        );

        return;
    }

    event.respondWith(
        fetch(request).catch(async () => {
            const cached = await caches.match(request);

            if (cached) {
                return cached;
            }

            if (request.mode === 'navigate') {
                return caches.match('/offline');
            }

            return Response.error();
        })
    );
});
