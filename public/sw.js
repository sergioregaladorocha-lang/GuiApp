// Service worker de GuiApp
// - Guarda en caché los archivos de diseño (CSS, JS, iconos) para que la app cargue rápido.
// - NUNCA guarda las páginas con datos (viajes, perfil...): siempre se piden al servidor.
// - Si no hay conexión, muestra una página de aviso.
// - Muestra las notificaciones push (avisos de los guías).

const CACHE = 'guiapp-v2';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png'])),
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    // Borra cachés de versiones anteriores
    event.waitUntil(
        caches.keys().then((claves) =>
            Promise.all(claves.filter((c) => c !== CACHE).map((c) => caches.delete(c))),
        ),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const peticion = event.request;
    if (peticion.method !== 'GET') return;

    const url = new URL(peticion.url);
    if (url.origin !== self.location.origin) return;

    // Navegar a una página: siempre al servidor; sin conexión, la página de aviso
    if (peticion.mode === 'navigate') {
        event.respondWith(fetch(peticion).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Archivos de diseño compilados e iconos: primero la caché
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(peticion).then(
                (guardada) =>
                    guardada ||
                    fetch(peticion).then((respuesta) => {
                        const copia = respuesta.clone();
                        caches.open(CACHE).then((cache) => cache.put(peticion, copia));
                        return respuesta;
                    }),
            ),
        );
    }
    // Todo lo demás (datos de Inertia, fotos...) va directo al servidor
});

// ---- Notificaciones push ----

// Llega una notificación del servidor: se muestra en el móvil
self.addEventListener('push', (event) => {
    let datos = {};
    try {
        datos = event.data ? event.data.json() : {};
    } catch (e) {
        datos = { body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.registration.showNotification(datos.title || 'GuiApp', {
            body: datos.body || '',
            icon: '/icons/icon-192.png',
            badge: '/icons/icon-192.png',
            data: { url: datos.url || '/dashboard' },
        }),
    );
});

// Al tocar la notificación: abre la app en la página del aviso
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/dashboard';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((ventanas) => {
            for (const ventana of ventanas) {
                if ('focus' in ventana) {
                    ventana.navigate(url);
                    return ventana.focus();
                }
            }
            return self.clients.openWindow(url);
        }),
    );
});
