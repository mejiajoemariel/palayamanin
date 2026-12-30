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
const WEAK_SIGNAL_MS = 6000;
let generation = 0; // goes up at logout, so a page still loading then is not kept

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(STATIC).then((c) => c.addAll(STATIC_FILES.map((f) => new Request(f, { cache: 'reload' })))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil((async () => {
    for (const k of await caches.keys()) if (k.startsWith('palay-static-') && k !== STATIC) await caches.delete(k);
    await self.clients.claim();
  })());
});

self.addEventListener('message', (e) => {
  if (e.data && e.data.type === 'clear') { generation++; e.waitUntil(caches.delete(PAGES)); }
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

async function keep(key, res, gen) {
  if (!res.ok || res.redirected || !(res.headers.get('Content-Type') || '').includes('text/html')) return;
  // Drop "Expense saved." style messages, they would be misleading later.
  const html = (await res.text()).replace(/<div class="flash [^"]*" role="status">[\s\S]*?<\/div>/, '');
  if (gen !== generation || !html.includes('has-nav')) return;
  const c = await caches.open(PAGES);
  await c.put(key, new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8', 'X-Saved-At': String(Date.now()) } }));
  if (gen !== generation) await caches.delete(PAGES);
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
  const key = keyFor(u), gen = generation;
  const net = fetch(e.request).then((res) => {
    if (key && res.ok) e.waitUntil(keep(key, res.clone(), gen).catch(() => {}));
    return res;
  });
  e.waitUntil(net.catch(() => {}));
  const fallback = async () => (await savedCopy(key)) || (await caches.match('offline.html', { cacheName: STATIC })) || Response.error();
  let timer;
  const slow = new Promise((r) => { timer = setTimeout(() => r(null), WEAK_SIGNAL_MS); });
  try {
    const first = await Promise.race([net, slow]);
    if (first) return first;
    return (await savedCopy(key)) || await net; // slow: show the saved copy if there is one, else keep waiting
  } catch (err) {
    return fallback();
  } finally { clearTimeout(timer); }
}

/** Loads the main screens one by one, so they can be opened in the field even if not visited yet. */
async function warm(urls) {
  const gen = generation;
  for (const url of urls) {
    const u = new URL(url, self.registration.scope), key = u.origin === self.location.origin && keyFor(u);
    if (!key) continue;
    if (gen !== generation) return;
    try {
      const res = await fetch(u, { headers: { 'X-Offline-Warm': '1' }, credentials: 'same-origin' });
      if (!res.ok || res.redirected) return; // logged out, or a server problem
      await keep(key, res, gen);
      await new Promise((r) => setTimeout(r, 200)); // many phones at once must not flood the server
    } catch (err) { return; }
  }
}
