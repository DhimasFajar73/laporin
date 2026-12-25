/* LaporIN Service Worker — Web Push */
/* Hanya menerima payload ringkas (tanpa kredensial/rahasia). */

function laporinSafeUrl(rawUrl) {
    try {
        const url = new URL(String(rawUrl || '/'), self.location.origin);

        if (url.origin !== self.location.origin) {
            return '/';
        }

        return url.pathname + url.search + url.hash;
    } catch (error) {
        return '/';
    }
}

// Tidak ada cache halaman, jadi versi baru boleh langsung dipakai.
self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('push', function (event) {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = {};
    }

    const title = typeof payload.title === 'string' && payload.title.trim() !== ''
        ? payload.title
        : 'LaporIN';
    const body = typeof payload.body === 'string' ? payload.body : 'Ada pembaruan laporan.';
    const url = laporinSafeUrl(payload.url);

    const options = {
        body: body,
        icon: typeof payload.icon === 'string' && payload.icon !== ''
            ? laporinSafeUrl(payload.icon)
            : '/android-chrome-192x192.png',
        badge: typeof payload.badge === 'string' && payload.badge !== ''
            ? laporinSafeUrl(payload.badge)
            : '/favicon-32x32.png',
        tag: typeof payload.tag === 'string' && payload.tag !== ''
            ? payload.tag
            : 'laporin-notification',
        // Notifikasi pengganti hanya berbunyi bila diminta server.
        renotify: payload.renotify === true && typeof payload.tag === 'string' && payload.tag !== '',
        data: { url: url },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

// Halaman lain tidak dialihkan ke Pesan karena isian formnya bisa hilang.
async function openChat(target) {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const page = windows.find(function (client) {
        return new URL(client.url).pathname === '/pesan';
    });

    if (!page) {
        return self.clients.openWindow(target.href);
    }

    page.postMessage({ bukaChat: Number(target.searchParams.get('c')) });

    return page.focus();
}

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = laporinSafeUrl(event.notification.data && event.notification.data.url);

    const target = new URL(targetUrl, self.location.origin);

    if (target.pathname === '/pesan') {
        event.waitUntil(openChat(target));

        return;
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (const client of clientList) {
                if ('focus' in client) {
                    if ('navigate' in client) {
                        try {
                            return client.navigate(targetUrl).then(function (navigated) {
                                return (navigated || client).focus();
                            });
                        } catch (error) {
                            return client.focus();
                        }
                    }

                    return client.focus();
                }
            }

            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }

            return undefined;
        })
    );
});
