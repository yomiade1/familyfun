/* Family Fun: the service worker (Milestone 12).

   It keeps, on this device, what has been used before, so the platform is
   dependable on poor connections:
   - the platform's styles, scripts, fonts and icons (/app/), and the classic
     games with their files (/classic/), once each has been used;
   - family pages that make sense without a connection (Home, Play, a game's
     frame, quizzes and practice, Discover, the League, game nights, the
     credits, the Bible and Message games), each time one is opened;
   - one friendly page (/offline) for everything else.

   Pages always come from the network when it answers. Without a connection,
   the copy kept from the last visit is shown; a page never opened here, or
   one that needs the network (live games, the Village, the Studio, the
   steward screens, signing in), shows the friendly page instead. On a slow
   connection Home does not wait: after 1.2 seconds it shows the kept copy,
   marked as such, and keeps the newer one for next time.

   Pages hold a person's own things, so they are forgotten when anyone signs
   out or changes who is playing. Nothing here ever talks to another host. */
'use strict';

const VERSION = 'v1';
const FILES = 'ff-files-' + VERSION;
const PAGES = 'ff-pages-' + VERSION;
const OFFLINE = 'ff-offline-' + VERSION;
const KEEP = [FILES, PAGES, OFFLINE];
const OFFLINE_URL = '/offline';
const SLOW_MS = 1200;

/* Family pages that are kept for use without a connection */
const KEPT_PAGES = /^\/(home|play(\/[a-z0-9-]+)?|packs\/\d+|practice\/\d+|discover(\/(timeline|atlas|\d+))?|league|credits|nights|games\/[a-z0-9-]+)$/;
/* Posting to these changes who is signed in here */
const SIGN_IN_CHANGES = /^\/(sign-out|who\/\d+|invite\/[^/]+|setup)$/;

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(OFFLINE).then(c => c.add(new Request(OFFLINE_URL, { credentials: 'same-origin' }))).catch(() => {})
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(keys.filter(k => k.startsWith('ff-') && !KEEP.includes(k)).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

/* The first page a device opens comes before the worker: the page asks for
   it to be kept too (one more download of that page, once per device). */
self.addEventListener('message', event => {
  const data = event.data || {};
  if (data === 'forget-pages') { event.waitUntil(caches.delete(PAGES)); return; }
  if (typeof data.keep === 'string' && KEPT_PAGES.test(data.keep)) {
    const url = new URL(data.keep, self.location.origin);
    event.waitUntil(caches.open(PAGES).then(c => c.match(pageKey(url))).then(hit => hit ? null
      : fetch(url, { credentials: 'same-origin', redirect: 'manual' }).then(res => {
        if (res.status === 200 && res.type === 'basic' && (res.headers.get('content-type') || '').includes('text/html')) return store(url, res);
      })).catch(() => {}));
  }
});

self.addEventListener('fetch', event => {
  const req = event.request;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  if (req.method !== 'GET') {
    if (req.method === 'POST' && SIGN_IN_CHANGES.test(url.pathname)) event.waitUntil(caches.delete(PAGES));
    return;
  }
  if (req.mode === 'navigate') {
    // Pages never kept (the live game, the Village, the Studio, the steward
    // screens, signing in) go straight to the network as if there were no
    // worker; it steps in only to show the offline page.
    if (!KEPT_PAGES.test(url.pathname) && self.navigator.onLine !== false) return;
    event.respondWith(page(event, req, url));
    return;
  }
  if (url.pathname.startsWith('/app/')) {
    event.respondWith(cacheFirst(req));
  } else if (url.pathname.startsWith('/classic/')) {
    event.respondWith(staleWhileRevalidate(req, event));
  }
});

/* Styles, scripts, fonts and icons: their addresses change with their
   content (?v=...), so a kept copy is always right. */
async function cacheFirst(req){
  const cache = await caches.open(FILES);
  const hit = await cache.match(req);
  if (hit) return hit;
  const res = await fetch(req);
  if (res.ok && res.type === 'basic') {
    // Keep only the newest version of each file.
    const url = new URL(req.url);
    cache.put(req, res.clone()).then(() => cache.keys()).then(keys => Promise.all(keys
      .filter(k => { const u = new URL(k.url); return u.pathname === url.pathname && u.search !== url.search; })
      .map(k => cache.delete(k)))).catch(() => {});
  }
  return res;
}

/* The classic games: the kept copy at once, refreshed for next time. */
async function staleWhileRevalidate(req, event){
  const cache = await caches.open(FILES);
  const hit = await cache.match(req, { ignoreSearch: true });
  const fresh = fetch(req).then(res => {
    if (res.ok && res.type === 'basic') cache.put(req, res.clone()).catch(() => {});
    return res;
  });
  if (hit) {
    event.waitUntil(fresh.catch(() => {}));
    return hit;
  }
  return fresh;
}

function pageKey(url){
  return url.origin + url.pathname;
}

/* Marks a kept copy, so the page can say it is one and when it was kept. */
async function marked(res){
  const saved = res.headers.get('x-ff-saved') || String(Date.now());
  const html = (await res.text()).replace(/<html\b/i, '<html data-saved="' + saved.replace(/\D/g, '') + '"');
  return new Response(html, { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

async function offlinePage(){
  const hit = await caches.match(OFFLINE_URL, { cacheName: OFFLINE });
  return hit || new Response('', { status: 503 });
}

function slowConnection(){
  const c = self.navigator && self.navigator.connection;
  return !!(c && (c.saveData || /(^|-)(2g|3g)$/.test(c.effectiveType || '')));
}

async function store(url, res){
  const headers = new Headers(res.headers);
  headers.set('x-ff-saved', String(Date.now()));
  const copy = new Response(await res.blob(), { status: 200, headers });
  const cache = await caches.open(PAGES);
  await cache.put(pageKey(url), copy);
}

async function page(event, req, url){
  const keep = KEPT_PAGES.test(url.pathname);
  const network = fetch(req).then(res => {
    if (keep && res.status === 200 && res.type === 'basic' && !res.redirected && (res.headers.get('content-type') || '').includes('text/html')) {
      event.waitUntil(store(url, res.clone()).catch(() => {}));
    }
    return res;
  });

  if (!keep) {
    try { return await network; } catch (e) { return offlinePage(); }
  }

  const cache = await caches.open(PAGES);
  const kept = await cache.match(pageKey(url));

  // Home on a slow connection: the kept copy after a short wait.
  if (kept && url.pathname === '/home' && slowConnection()) {
    event.waitUntil(network.catch(() => {}));
    const timeout = new Promise(resolve => setTimeout(() => resolve(null), SLOW_MS));
    const first = await Promise.race([network.catch(() => null), timeout]);
    if (first) return first;
    return marked(kept);
  }

  try {
    return await network;
  } catch (e) {
    return kept ? marked(kept) : offlinePage();
  }
}
