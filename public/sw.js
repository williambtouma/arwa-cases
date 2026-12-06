/* Arwa Cases - service worker لإشعارات Chrome */

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Arwa Cases', body: event.data ? event.data.text() : '' };
    }

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

        // الصفحات المفتوحة بتشغّل الصوت
        windows.forEach((client) => client.postMessage({ type: 'arwa-push', data }));

        // إذا الموظف قاعد على التطبيق هلأ، الجرس والصوت بيكفّوا
        const focused = windows.some((client) => client.visibilityState === 'visible' && client.focused);
        if (focused) {
            return;
        }

        await self.registration.showNotification(data.title || 'Arwa Cases', {
            body: data.body || '',
            icon: '/images/favicon.png',
            badge: '/images/favicon.png',
            tag: data.tag || undefined,
            renotify: true,
            requireInteraction: !! data.urgent,
            data: { url: data.url || '/admin' },
        });
    })());
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/admin';

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

        for (const client of windows) {
            if ('focus' in client) {
                await client.focus();
                if ('navigate' in client) {
                    await client.navigate(url);
                }
                return;
            }
        }

        await self.clients.openWindow(url);
    })());
});
