// Installable app and weak-signal support. Without service worker support the site works as a normal website.
(function () {
  if (!('serviceWorker' in navigator) || !window.indexedDB || !window.caches || !window.isSecureContext) return;
  var loggedIn = document.body.classList.contains('has-nav');
  var main = document.querySelector('main.page');
  var savedCopy = main && main.hasAttribute('data-saved-copy');

  function el(tag, attrs, text) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (text != null) n.textContent = text;
    return n;
  }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }
  function toWorker(msg) { navigator.serviceWorker.ready.then(function (r) { if (r.active) r.active.postMessage(msg); }); }
  function clearCopies() { store('palay-warm', '0'); toWorker({ type: 'clear' }); return caches.delete('palay-pages').catch(function () {}); }

  // Resolves with {in, csrf} when the server answers, or null with no usable signal.
  function ping() {
    var stop = new AbortController(), t = setTimeout(function () { stop.abort(); }, 6000);
    return fetch('?p=ping', { cache: 'no-store', credentials: 'same-origin', signal: stop.signal })
      .then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
      .then(function (r) { clearTimeout(t); return r; });
  }

  // While a form is being filled in, check the signal ahead of time, so saving does not have to wait for it.
  var checked = null;
  function checkAhead() {
    if (checked && Date.now() - checked.at < 5000) return;
    var c = checked = { at: Date.now() };
    c.answer = ping().then(function (p) { if (!p && checked === c) checked = null; return p; });
  }
  function signal() {
    var c = checked; checked = null;
    if (!c || Date.now() - c.at > 10000 || navigator.onLine === false) return ping();
    return c.answer.then(function (p) { return p || ping(); });
  }
  window.addEventListener('offline', function () { checked = null; });

  // Tells the worker that records changed, so older copies are not shown as current.
  function changed() { var w = navigator.serviceWorker.controller; if (w) w.postMessage({ type: 'changed' }); }
  var justSaved = false;
  try { justSaved = sessionStorage.getItem('palay-saved') === '1'; sessionStorage.removeItem('palay-saved'); } catch (e) {}
  if (justSaved) changed(); // again now that the server is done, in case a page was loading during the save

  // --- Accounts sharing one device ---
  var me = document.body.getAttribute('data-user');
  function sameName(a, b) { return String(a || '').toLowerCase() === String(b || '').toLowerCase(); }
  // Entries saved before there were accounts have no name; they belong to the first account, the admin.
  function mine(row) { return row.user ? sameName(row.user, me) : document.body.hasAttribute('data-admin'); }
  if (me && !savedCopy && !sameName(store('palay-user'), me)) { clearCopies(); store('palay-user', me); }
  // Logging in as someone else: remove the last person's saved pages first, so weak signal can't show them.
  var auth = document.querySelector('form[data-auth]');
  if (auth) auth.addEventListener('submit', function (e) {
    if (e.defaultPrevented || (auth.username && sameName(auth.username.value, store('palay-user')))) return;
    e.preventDefault();
    var go = function () { HTMLFormElement.prototype.submit.call(auth); };
    Promise.race([clearCopies(), new Promise(function (r) { setTimeout(r, 1500); })]).then(go, go);
  });

  // --- Saved copies ---
  if (new URLSearchParams(location.search).has('out')) clearCopies();
  navigator.serviceWorker.register('sw.js').then(function () {
    var list = document.body.getAttribute('data-offline-pages');
    if (!loggedIn || savedCopy || !list) return;
    list = JSON.parse(list);
    if (Date.now() - Number(store('palay-warm') || 0) < 600000) {
      if (justSaved) toWorker({ type: 'warm', urls: list.slice(0, 7) }); // after a save, only the main screens, to spare mobile data
      return;
    }
    store('palay-warm', String(Date.now()));
    toWorker({ type: 'warm', urls: list });
    if (navigator.storage && navigator.storage.persist) navigator.storage.persist().catch(function () {});
  }).catch(function () {});

  // --- A copy was shown at once and the server has something newer ---
  var touched = false;
  document.addEventListener('input', function () { touched = true; });
  navigator.serviceWorker.addEventListener('message', function (e) {
    var d = e.data || {};
    if (d.type === 'flash' && main) {
      main.insertBefore(new DOMParser().parseFromString(d.html, 'text/html').body.firstChild, main.firstChild);
      return;
    }
    if (d.type !== 'fresher' || touched || document.querySelector('form[data-busy]')) return; // never lose what is being typed
    var k = 'palay-fresher', now = Date.now(), last = {};
    try { last = JSON.parse(sessionStorage.getItem(k)) || {}; } catch (err) {}
    if (last.url === location.href && now - last.at < 30000) return; // never reload over and over
    try { sessionStorage.setItem(k, JSON.stringify({ url: location.href, at: now })); } catch (err) { return; }
    location.reload();
  });

  // --- Expenses waiting on this device ---
  function box(mode, fn) {
    return new Promise(function (ok, bad) {
      var open = indexedDB.open('palay-outbox', 1);
      open.onupgradeneeded = function () { open.result.createObjectStore('expenses', { keyPath: 'uuid' }); };
      open.onerror = function () { bad(open.error); };
      open.onsuccess = function () {
        var db = open.result, tx = db.transaction('expenses', mode), req = fn(tx.objectStore('expenses'));
        tx.oncomplete = function () { db.close(); ok(req.result); };
        tx.onerror = tx.onabort = function () { db.close(); bad(tx.error); };
      };
    });
  }
  function waiting() { return box('readonly', function (s) { return s.getAll(); }); }
  function drop(uuid) { return box('readwrite', function (s) { return s.delete(uuid); }); }
  function put(row) { return box('readwrite', function (s) { return s.put(row); }); }
  function field(row, name) { var f = row.fields.filter(function (x) { return x.name === name; })[0]; return f ? f.value : ''; }

  function pack(form, uuid) {
    var row = { uuid: uuid, user: me, savedAt: Date.now(), fields: [] }, jobs = [];
    new FormData(form).forEach(function (v, k) {
      if (k === '_csrf' || k === 'client_uuid') return;
      if (typeof v === 'string') { row.fields.push({ name: k, value: v }); return; }
      if (!v.size) return;
      jobs.push(new Response(v).arrayBuffer().then(function (b) { row.fields.push({ name: k, file: b, type: v.type, filename: v.name }); }));
    });
    return Promise.all(jobs).then(function () { return row; });
  }

  function send(row, csrf) {
    var fd = new FormData();
    row.fields.forEach(function (f) { if (f.file) fd.append(f.name, new Blob([f.file], { type: f.type }), f.filename); else fd.append(f.name, f.value); });
    fd.append('_csrf', csrf);
    fd.append('client_uuid', row.uuid);
    return fetch('?p=expense_edit', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Offline-Sync': '1' } }).then(function (r) {
      return r.json().catch(function () { return { errors: ['The website could not save this one. It will be tried again.'] }; });
    });
  }

  var sending = false, sent = 0;
  function sync() {
    if (sending) return Promise.resolve();
    sending = true;
    return waiting().then(function (rows) {
      rows = rows.filter(mine);
      if (!rows.length || !loggedIn) return;
      return ping().then(function (p) {
        if (!p || !p.in || !sameName(p.user, me)) return;
        return rows.reduce(function (chain, row) {
          return chain.then(function () { return send(row, p.csrf); }).then(function (r) {
            if (r.ok) { sent++; changed(); store('palay-warm', '0'); return drop(row.uuid); }
            row.error = (r.errors || []).join(' ');
            return put(row);
          });
        }, Promise.resolve());
      });
    }).catch(function () {}).then(function () { sending = false; return showWaiting(); });
  }

  var bar = el('section', { 'class': 'outbox', 'aria-live': 'polite', hidden: '' });
  if (main) main.insertBefore(bar, main.firstChild);
  function showWaiting() {
    return waiting().then(function (rows) {
      bar.textContent = '';
      var others = loggedIn ? rows.length : 0;
      if (loggedIn) { rows = rows.filter(mine); others -= rows.length; }
      bar.hidden = !rows.length && !sent && !others;
      if (sent) {
        var ok = el('div', { 'class': 'flash ok' }, sent + (sent === 1 ? ' expense' : ' expenses') + ' saved without signal ' + (sent === 1 ? 'was' : 'were') + ' sent. ');
        ok.appendChild(el('a', { href: '?p=expenses' }, 'See expenses'));
        bar.appendChild(ok);
      }
      if (others) bar.appendChild(el('div', { 'class': 'flash warn' }, others + (others === 1 ? ' expense' : ' expenses') + ' saved by another account on this device. Log in to that account to send.'));
      if (!rows.length) return;
      var head = rows.length + (rows.length === 1 ? ' expense' : ' expenses') + ' waiting on this device';
      if (!loggedIn) { bar.appendChild(el('div', { 'class': 'flash warn' }, head + '. Log in to send.')); return; }
      var d = el('details', { 'class': 'flash warn' }), ul = el('ul');
      if (rows.some(function (r) { return r.error; })) d.open = true;
      d.appendChild(el('summary', {}, head + '. Sent when there is signal.'));
      rows.forEach(function (r) {
        var li = el('li', {}, field(r, 'expense_date') + ' · ' + field(r, 'item') + ' · ₱' + field(r, 'total') + ' ');
        if (r.error) li.appendChild(el('span', { 'class': 'neg' }, r.error + ' '));
        var b = el('button', { type: 'button', 'class': 'btn small ghost' }, 'Remove');
        b.addEventListener('click', function () {
          if (window.confirm('Remove this expense? It has not been sent and cannot be recovered.')) drop(r.uuid).then(showWaiting);
        });
        li.appendChild(b); ul.appendChild(li);
      });
      d.appendChild(ul);
      bar.appendChild(d);
    }).catch(function () {});
  }
  showWaiting().then(sync);
  window.addEventListener('online', sync);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) sync(); });

  // --- Forms: check the signal first, so nothing typed is lost ---
  function say(form, type, text, href, linkText) {
    var old = form.querySelector('.form-note');
    if (old) old.remove();
    var n = el('div', { 'class': 'flash full form-note ' + type, role: 'alert' }, text + ' ');
    if (href) n.appendChild(el('a', { href: href }, linkText));
    form.appendChild(n);
    n.scrollIntoView({ block: 'center' });
  }
  function num(v) { return Number(String(v || '').replace(/[,₱\s]/g, '')); }
  // Same checks as the server, so a waiting expense isn't refused later.
  function expenseProblem(form) {
    var total = num(form.total.value), chosen = form.querySelectorAll('input[name="cycles[]"]:checked'), f = form.receipt.files[0];
    if (!form.item.value.trim()) return 'Item is required.';
    if (!(total > 0)) return 'Total must be more than ₱0.';
    if (!chosen.length) return 'Choose at least one crop for this expense.';
    if (chosen.length > 1 && form.split_mode.value === 'custom') {
      var sum = 0;
      chosen.forEach(function (b) { sum += num(document.getElementById('amt' + b.value).value) || 0; });
      if (Math.abs(sum - total) > 0.009) return 'The split amounts do not add up to the total.';
    }
    if (f && f.size > Number(form.getAttribute('data-max-mb')) * 1048576) return 'The receipt is bigger than ' + form.getAttribute('data-max-mb') + ' MB.';
    return null;
  }
  function newUuid() {
    var b = crypto.getRandomValues(new Uint8Array(16)), s = '';
    b.forEach(function (x) { s += ('0' + x.toString(16)).slice(-2); });
    return s;
  }

  var exp = document.querySelector('.expense-form[data-new]');
  if (exp) {
    // The server saves each id once, so sending the same entry twice doesn't record it twice. Any edit makes it a new entry.
    if (!exp.client_uuid.value) exp.client_uuid.value = newUuid();
    exp.addEventListener('input', function () { exp.client_uuid.value = newUuid(); });
    if (savedCopy) {
      var d = new Date(), two = function (n) { return ('0' + n).slice(-2); };
      exp.expense_date.value = d.getFullYear() + '-' + two(d.getMonth() + 1) + '-' + two(d.getDate());
      var want = document.getElementById('cy' + new URLSearchParams(location.search).get('cycle_id'));
      if (want && !want.checked) { want.checked = true; want.dispatchEvent(new Event('change', { bubbles: true })); }
    }
  }
  function keepForLater(form) {
    var problem = expenseProblem(form);
    if (problem) { say(form, 'err', problem); return Promise.resolve(); }
    return pack(form, form.client_uuid.value).then(put).then(function () {
      ['item', 'qty', 'unit', 'unit_price', 'total', 'supplier', 'remarks', 'receipt'].forEach(function (k) { form[k].value = ''; });
      form.total.dispatchEvent(new Event('input', { bubbles: true }));
      say(form, 'ok', 'Saved on this device. It will be sent when you open the app with signal. You can add another.');
      return showWaiting();
    }, function () { say(form, 'err', 'This device could not store the expense. Keep this page open and try again with signal.'); });
  }

  if (loggedIn) ['input', 'pointerdown', 'focusin'].forEach(function (n) {
    document.addEventListener(n, function (e) {
      var f = e.target.closest && e.target.closest('form');
      if (f && f.method === 'post' && !f.hasAttribute('data-busy')) checkAhead();
    });
  });
  if (loggedIn) document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.method !== 'post') return;
    e.preventDefault();
    if (form.hasAttribute('data-busy')) return;
    form.setAttribute('data-busy', '');
    var btn = e.submitter, isLogout = /[?&]p=logout\b/.test(form.action);
    (isLogout ? clearCopies() : Promise.resolve()).then(signal).then(function (p) {
      if (p && ((p.in && sameName(p.user, me)) || isLogout)) {
        form.querySelector('[name="_csrf"]').value = p.csrf; // a saved copy holds an old one
        if (btn && btn.name) form.appendChild(el('input', { type: 'hidden', name: btn.name, value: btn.value, 'data-btn': '' }));
        if (!isLogout) { changed(); try { sessionStorage.setItem('palay-saved', '1'); } catch (err) {} }
        HTMLFormElement.prototype.submit.call(form);
        return;
      }
      form.removeAttribute('data-busy');
      if (form === exp) return keepForLater(form);
      if (isLogout) say(form, 'warn', 'Saved copies were removed from this device. There is no signal, so tap Log out again later to finish.');
      else if (p && p.in) say(form, 'err', 'You are now logged in as another account, so this was not saved.', '?p=dashboard', 'Go to home');
      else if (p) say(form, 'err', 'You were logged out, so this was not saved.', '?p=login', 'Log in');
      else say(form, 'err', 'No signal, so this was not saved. Keep this page open and try again.');
    });
  });
  // Coming back with the Back button: make the form usable again.
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-busy]').forEach(function (f) { f.removeAttribute('data-busy'); });
    document.querySelectorAll('input[data-btn]').forEach(function (i) { i.remove(); });
  });

  // --- Install card (More and Settings) ---
  var card = document.getElementById('install-card'), prompt = null;
  var installed = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  if (card && !installed) {
    var ios = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    card.hidden = false;
    card.querySelector(ios ? '[data-ios]' : '[data-other]').hidden = false;
    var go = card.querySelector('button');
    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault(); prompt = e; go.hidden = false; card.querySelector('[data-other]').hidden = true;
    });
    go.addEventListener('click', function () { if (prompt) { prompt.prompt(); prompt = null; go.hidden = true; } });
    window.addEventListener('appinstalled', function () { card.hidden = true; });
  }
})();
