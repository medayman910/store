const CACHE_NAME = 'adrin-admin-pwa-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

// Network-first fetch handler for /admin so Livewire/Filament always stays fresh
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) {
        return;
    }
    if (url.pathname.startsWith('/images/admin-pwa-icon-') || url.pathname === '/manifest-admin.webmanifest') {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(event.request).then((cached) =>
                    cached || fetch(event.request).then((res) => {
                        if (res.ok) cache.put(event.request, res.clone());
                        return res;
                    })
                )
            )
        );
    }
});

// Real-time Web Push Notification receiver (works even when app/browser is closed)
self.addEventListener('push', (event) => {
    let data = {
        title: '🛍 Nouvelle commande ADRIN',
        body: 'Une nouvelle commande vient d’arriver sur adrin.store.',
        url: '/admin/orders',
        tag: 'adrin-order',
        icon: '/images/admin-pwa-icon-192.png',
        badge: '/images/admin-pwa-icon-192.png',
    };

    if (event.data) {
        try {
            const parsed = event.data.json();
            data = { ...data, ...parsed };
        } catch (e) {
            data.body = event.data.text() || data.body;
        }
    }

    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: data.icon || '/images/admin-pwa-icon-192.png',
            badge: data.badge || '/images/admin-pwa-icon-192.png',
            tag: data.tag || 'adrin-order',
            renotify: true,
            requireInteraction: true,
            vibrate: [200, 100, 200],
            data: { url: data.url || '/admin/orders' },
        })
    );
});

// Open or focus the exact Order page when the admin taps the push notification
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/admin/orders';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if (client.url.includes('/admin') && 'focus' in client) {
                    client.navigate(targetUrl);
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});
