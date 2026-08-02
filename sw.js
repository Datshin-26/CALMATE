// CalMate - minimal service worker (caches static assets for offline shell)
const CACHE_NAME = 'calmate-v1';
const STATIC_ASSETS = [
    'assets/css/style.css',
    'assets/js/app.js',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;
    event.respondWith(
        caches.match(event.request).then((cached) => cached || fetch(event.request))
    );
});
