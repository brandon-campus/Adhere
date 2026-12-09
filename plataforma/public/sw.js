/*
 * Service worker de Adhere.
 * - Hace la app instalable (PWA).
 * - Muestra los avisos push y, al tocarlos, abre la app en la toma correspondiente.
 * No se cachean páginas: los datos clínicos siempre se piden al servidor.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});

self.addEventListener('push', (event) => {
    if (!event.data) return;

    let aviso;
    try {
        aviso = event.data.json();
    } catch {
        aviso = { title: 'Adhere', body: event.data.text() };
    }

    event.waitUntil(
        self.registration.showNotification(aviso.title || 'Adhere', {
            body: aviso.body,
            icon: aviso.icon,
            badge: aviso.badge,
            tag: aviso.tag,
            lang: aviso.lang,
            requireInteraction: aviso.requireInteraction,
            data: aviso.data || {},
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url || new URL('paciente/inicio', self.registration.scope).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((ventanas) => {
            const abierta = ventanas.find((v) => new URL(v.url).origin === self.location.origin);
            if (abierta) {
                return abierta.navigate(url).then((v) => (v || abierta).focus());
            }
            return self.clients.openWindow(url);
        }),
    );
});
