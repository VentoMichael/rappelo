/*
 * Rappelo service worker: shows push notifications, and opens the right
 * request when one is touched. It caches nothing, so pages are always fresh.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let message = {};

    try {
        message = event.data?.json() ?? {};
    } catch {
        message = { body: event.data?.text() };
    }

    const { title = 'Rappelo', ...options } = message;

    event.waitUntil(self.registration.showNotification(title, { icon: '/icon-192.png', ...options }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = new URL(event.notification.data?.url ?? '/app', self.location.origin);

    event.waitUntil(
        (async () => {
            const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            const open = windows.find((client) => new URL(client.url).pathname.startsWith('/app'));

            if (open && url.origin === self.location.origin) {
                await open.focus();

                try {
                    return await open.navigate(url.href);
                } catch {
                    // The tab is not controlled by this worker yet: open a new one.
                }
            }

            return self.clients.openWindow(url.href);
        })(),
    );
});
