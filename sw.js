// Service worker: makes the app installable and readable without signal.
// Bump VERSION (and ?v= in app/views/layout.php and offline.html) whenever a file in /assets changes.
// Forms (POST) never pass through here. assets/pwa.js checks the signal before sending them.
const VERSION = '10';
const STATIC = 'palay-static-' + VERSION;
const PAGES = 'palay-pages'; // private farm records; deleted at logout
const STATIC_FILES = ['offline.html', 'manifest.webmanifest', 'assets/app.css?v=' + VERSION, 'assets/app.js?v=' + VERSION,
  'assets/pwa.js?v=' + VERSION, 'assets/icons/icon-192.png'];
// Only these read-only screens are kept on the phone. Never login, settings, receipts or edit forms.
const KEEP = ['dashboard', 'cycles', 'cycle', 'tasks', 'expenses', 'workers', 'farms', 'report', 'more', 'quick', 'expense_edit', 'diary', 'diary_entry', 'guide'];
const CHANGED = './__changed';
const WEAK_SIGNAL_MS = 6000;
const FRESH_MS = 600000; // a copy this new is shown at once while the server is asked again
let changedAt = 0; // last save on this device; copies requested before it are not shown at once
let opening = 0; // screens being opened now; loading in the background waits for them
let generation = 0; // goes up at logout, so a page still loading then is not kept

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(STATIC).then((c) => c.addAll(STATIC_FILES.map((f) => new Request(f, { cache: 'reload' })))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil((async () => {
    for (const k of await caches.keys()) if (k.startsWith('palay-static-') && k !== STATIC) await caches.delete(k);
    if (self.registration.navigationPreload) await self.registration.navigationPreload.enable(); // ask the server while this worker is still starting
    await self.clients.claim();
  })());
});

self.addEventListener('message', (e) => {
  if (e.data && e.data.type === 'clear') { generation++; e.waitUntil(caches.delete(PAGES)); }
  if (e.data && e.data.type === 'changed') {
    changedAt = Date.now();
    e.waitUntil(caches.open(PAGES).then((c) => c.put(CHANGED, new Response(String(changedAt)))));
  }
  if (e.data && e.data.type === 'warm') e.waitUntil(warm(e.data.urls || []));
});

self.addEventListener('fetch', (e) => {
  const req = e.request, u = new URL(req.url);
  if (req.method !== 'GET' || u.origin !== self.location.origin) return;
  if (req.mode === 'navigate') { e.respondWith(page(e, u)); return; }
  if (/\/assets\/|\/manifest\.webmanifest$/.test(u.pathname)) e.respondWith(asset(req));
});

async function asset(req) {
  const c = await caches.open(STATIC);
  const hit = await c.match(req);
  if (hit) return hit;
  try { return await fetch(req); } catch (err) {
    const old = await c.match(req, { ignoreSearch: true });
    if (old) return old;
    throw err;
  }
}

/** The name a page is stored under, or null when it must not be stored. */
function keyFor(u) {
  const p = u.searchParams.get('p') || 'dashboard';
  if (!KEEP.includes(p)) return null;
  if (p === 'expense_edit') return u.searchParams.has('id') ? null : './?p=expense_edit';
  const rest = [...u.searchParams].filter(([k]) => k !== 'p' && k !== 'back' && !(p === 'cycle' && k === 'tab' && u.searchParams.get('tab') === 'summary')).sort();
  return './?' + new URLSearchParams([['p', p], ...rest]);
}

/** The exact address, so a copy made for one crop's form is never shown at once for another. */
function exact(u) {
  const q = [...u.searchParams].filter(([k, v]) => k !== 'p' && !(k === 'tab' && v === 'summary')).sort();
  return new URLSearchParams([['p', u.searchParams.get('p') || 'dashboard'], ...q]).toString();
}

const FLASH = /<div class="flash [^"]*" role="status">[\s\S]*?<\/div>/;

/** Stores a page. start is when it was asked for. Returns the stored html, or null when it was not stored. */
async function keep(key, u, res, gen, start) {
  if (!res.ok || res.redirected || !(res.headers.get('Content-Type') || '').includes('text/html')) return null;
  // Drop "Expense saved." style messages, they would be misleading later.
  const html = (await res.text()).replace(FLASH, '');
  if (gen !== generation || !html.includes('has-nav')) return null;
  const c = await caches.open(PAGES);
  await c.put(key, new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8', 'X-Saved-At': String(start), 'X-Exact': exact(u) } }));
  if (gen !== generation) await caches.delete(PAGES);
  return html;
}

/** A copy that is new enough to show without waiting: same address, same day, and nothing saved on this device since. */
async function freshCopy(key, u) {
  const hit = key && await caches.match(key, { cacheName: PAGES });
  if (!hit || hit.headers.get('X-Exact') !== exact(u)) return null;
  const at = Number(hit.headers.get('X-Saved-At')), mark = await caches.match(CHANGED, { cacheName: PAGES });
  const last = Math.max(changedAt, mark ? Number(await mark.text()) : 0);
  if (at <= last || Date.now() - at > FRESH_MS || new Date(at).toDateString() !== new Date().toDateString()) return null;
  return hit;
}

/** The server answered after a copy was already shown: tell that screen if something is different. */
async function compare(e, key, u, net, shown, gen, start) {
  const res = await net, tell = async (msg) => { const c = await self.clients.get(e.resultingClientId); if (c) c.postMessage(msg); };
  if (res.type === 'opaqueredirect') { // logged out, for example
    await (await caches.open(PAGES)).delete(key);
    return tell({ type: 'fresher' });
  }
  if (!res.ok) return;
  const flash = (await res.clone().text()).match(FLASH);
  const html = await keep(key, u, res, gen, start);
  if (html !== null && html !== shown) return tell({ type: 'fresher' });
  if (flash) return tell({ type: 'flash', html: flash[0] });
}

async function savedCopy(key) {
  const hit = key && await caches.match(key, { cacheName: PAGES });
  if (!hit) return null;
  const when = new Date(Number(hit.headers.get('X-Saved-At'))).toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
  const html = (await hit.text()).replace('<main class="page">',
    '<main class="page" data-saved-copy><div class="flash warn" role="status">Weak or no signal. You are seeing the copy saved on ' + when + '.</div>');
  return new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

async function page(e, u) {
  const key = keyFor(u), gen = generation, start = Date.now();
  const net = (async () => (await e.preloadResponse) || fetch(e.request))();
  opening++;
  e.waitUntil(net.catch(() => {}).then(() => { opening--; }));
  // Reloading always asks the server.
  if (!['reload', 'no-cache'].includes(e.request.cache)) {
    const copy = await freshCopy(key, u).catch(() => null);
    if (copy) {
      const html = await copy.text();
      e.waitUntil(compare(e, key, u, net, html, gen, start).catch(() => {}));
      return new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
    }
  }
  const answer = net.then((res) => {
    if (key && res.ok) e.waitUntil(keep(key, u, res.clone(), gen, start).catch(() => {}));
    return res;
  });
  e.waitUntil(answer.catch(() => {}));
  const fallback = async () => (await savedCopy(key)) || (await caches.match('offline.html', { cacheName: STATIC })) || Response.error();
  let timer;
  const slow = new Promise((r) => { timer = setTimeout(() => r(null), WEAK_SIGNAL_MS); });
  try {
    const first = await Promise.race([answer, slow]);
    if (first) return first;
    return (await savedCopy(key)) || await answer; // slow: show the saved copy if there is one, else keep waiting
  } catch (err) {
    return fallback();
  } finally { clearTimeout(timer); }
}

/** Loads the main screens one by one, so they open at once and also work in the field without signal. */
async function warm(urls) {
  const gen = generation;
  for (const url of urls) {
    const u = new URL(url, self.registration.scope), key = u.origin === self.location.origin && keyFor(u);
    if (!key) continue;
    for (let i = 0; opening > 0 && i < 100; i++) await new Promise((r) => setTimeout(r, 100)); // the screen being opened goes first
    if (gen !== generation) return;
    try {
      const start = Date.now();
      const res = await fetch(u, { headers: { 'X-Offline-Warm': '1' }, credentials: 'same-origin' });
      if (!res.ok || res.redirected) return; // logged out, or a server problem
      await keep(key, u, res, gen, start);
      await new Promise((r) => setTimeout(r, 200)); // many phones at once must not flood the server
    } catch (err) { return; }
  }
}
