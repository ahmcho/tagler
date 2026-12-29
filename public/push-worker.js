/* Shows the browser notifications of the site. It must be at the root of the site. It does not cache or change pages. */

self.addEventListener('push', (event) => {
    if (!event.data) {
        return;
    }

    const { title, ...options } = event.data.json();

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = event.notification.data && event.notification.data.url;

    if (url) {
        event.waitUntil(self.clients.openWindow(url));
    }
});
