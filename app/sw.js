// Barbearia Exemplo — service worker do aplicativo (cache do "casco" + notificações push)
const VERSAO = 'barbearia-app-v1';
const CASCO = [
  './',
  'manifest.webmanifest',
  '../assets/css/base.css',
  '../assets/css/app.css',
  '../assets/js/app.js',
  '../assets/fonts/yeseva-one-400.woff2',
  '../assets/fonts/barlow-400.woff2',
  '../assets/fonts/barlow-600.woff2',
  '../assets/fonts/barlow-condensed-700.woff2',
  '../assets/img/logo.svg',
  'icons/icon-192.png',
  'icons/badge-96.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(VERSAO).then((cache) => cache.addAll(CASCO)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((chaves) => Promise.all(chaves.filter((c) => c !== VERSAO).map((c) => caches.delete(c))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Dados: sempre da rede (nunca mostrar agenda velha como se fosse atual).
  if (url.pathname.includes('/app/api/')) return;

  // Páginas: rede primeiro; sem conexão, o último casco salvo.
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).then((res) => {
        const copia = res.clone();
        caches.open(VERSAO).then((c) => c.put('./', copia));
        return res;
      }).catch(() => caches.match('./'))
    );
    return;
  }

  // Estáticos: do cache e atualiza em segundo plano.
  event.respondWith(
    caches.match(req).then((cache) => {
      const rede = fetch(req).then((res) => {
        if (res.ok) caches.open(VERSAO).then((c) => c.put(req, res.clone()));
        return res;
      }).catch(() => cache);
      return cache || rede;
    })
  );
});

self.addEventListener('push', (event) => {
  let dados = { title: 'Barbearia Exemplo', body: 'Você tem uma novidade na agenda.', url: './' };
  try { if (event.data) dados = { ...dados, ...event.data.json() }; } catch (e) { /* mantém o texto padrão */ }

  event.waitUntil(
    self.registration.showNotification(dados.title, {
      body: dados.body,
      icon: 'icons/icon-192.png',
      badge: 'icons/badge-96.png',
      tag: dados.tag || 'agenda',
      renotify: true,
      vibrate: [90, 60, 90],
      data: { url: dados.url || './' },
    })
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const destino = new URL(event.notification.data?.url || './', self.registration.scope).href;

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((janelas) => {
      const aberta = janelas.find((j) => j.url.startsWith(self.registration.scope));
      if (aberta) {
        aberta.postMessage({ tipo: 'abrir', url: destino });
        return aberta.focus();
      }
      return self.clients.openWindow(destino);
    })
  );
});
