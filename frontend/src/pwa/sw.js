const prefix = 'alfath-static-'
const versi = prefix + '__VERSI__'
const aset = new Set('__ASET__')

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(versi).then((cache) => cache.addAll(
    Array.from(aset, (path) => new Request(path, { cache: 'reload', credentials: 'omit' })),
  )))
})

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const lama = (await caches.keys()).filter((key) => key.startsWith(prefix) && key !== versi)
    await Promise.all(lama.map((key) => caches.delete(key)))
    await self.clients.claim()
  })())
})

self.addEventListener('message', (event) => {
  if (event.data === 'AKTIFKAN') event.waitUntil(self.skipWaiting())
})

self.addEventListener('fetch', (event) => {
  const req = event.request
  const url = new URL(req.url)
  if (req.method !== 'GET' || url.origin !== self.location.origin) return

  if (req.headers.has('Authorization') || /^\/(api|storage|sanctum)(\/|$)/.test(url.pathname)) {
    event.respondWith(fetch(req, { cache: 'no-store' }))
    return
  }

  if (req.mode === 'navigate') {
    // Selalu utamakan jaringan saat online; bila offline, layani app shell (/index.html) agar mode kasir offline tetap berjalan.
    event.respondWith(fetch(req, { cache: 'no-store' }).catch(async () => {
      const cache = await caches.open(versi)
      return (await cache.match('/index.html')) || (await cache.match('/offline.html')) || Response.error()
    }))
  } else if (!url.search && aset.has(url.pathname)) {
    event.respondWith(caches.open(versi).then(async (cache) => (await cache.match(req)) || fetch(req)))
  }
})
