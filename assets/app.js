// Small helpers: delete confirmation, print button, and the expense form's total and split preview.
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm]');
    if (b && !window.confirm(b.getAttribute('data-confirm'))) e.preventDefault();
    if (e.target.closest('[data-print]')) window.print();
  });

  // Crop form: show seedbed sowing date only for transplanted crops, and relabel the planting date.
  var method = document.getElementById('planting_method');
  if (method) {
    var crop = document.getElementById('crop'), variety = document.getElementById('variety'), days = document.getElementById('maturity_days'), filled = '';
    var syncCrop = function () {
      var isCorn = crop.value === 'corn', had = method.value;
      method.textContent = '';
      JSON.parse(method.getAttribute('data-methods'))[crop.value].forEach(function (m) { method.add(new Option(m, m, false, m === had)); });
      document.querySelectorAll('[data-ph-corn]').forEach(function (i) { i.placeholder = i.getAttribute(isCorn ? 'data-ph-corn' : 'data-ph-palay'); });
      document.querySelectorAll('[data-corn]').forEach(function (x) { x.hidden = !isCorn; });
      if (!isCorn && filled && days.value === filled) days.value = ''; // a corn hybrid's maturity does not fit palay
      if (isCorn) variety.setAttribute('list', 'hybrids'); else variety.removeAttribute('list');
      syncMethod();
    };
    if (crop) {
      crop.addEventListener('change', syncCrop);
      variety.addEventListener('input', function () {
        if (crop.value !== 'corn') return;
        var o = Array.prototype.filter.call(document.getElementById('hybrids').options, function (x) { return x.value === variety.value; })[0];
        if (o) days.value = filled = o.getAttribute('data-days');
      });
    }
    var syncMethod = function () {
      var isCorn = crop && crop.value === 'corn', tp = !isCorn && method.value.indexOf('Transplanted') === 0;
      document.getElementById('sowing_wrap').hidden = !tp;
      var l = document.querySelector('[data-method-label]');
      l.textContent = l.getAttribute(isCorn ? 'data-corn-label' : tp ? 'data-tp' : 'data-ds');
    };
    method.addEventListener('change', syncMethod);
    syncMethod();
  }

  var form = document.querySelector('.expense-form');
  if (!form) return;
  var qty = form.querySelector('#qty'), price = form.querySelector('#unit_price'), total = form.querySelector('#total');
  var totalTouched = total.value !== '';
  total.addEventListener('input', function () { totalTouched = total.value !== ''; });
  function n(v) { v = String(v || '').replace(/[,₱\s]/g, ''); return v === '' || isNaN(v) ? null : parseFloat(v); }
  function autoTotal() {
    var q = n(qty.value), p = n(price.value);
    if (!totalTouched && q !== null && p !== null) { total.value = (Math.round(q * p * 100) / 100).toFixed(2); }
    split();
  }
  qty.addEventListener('input', autoTotal);
  price.addEventListener('input', autoTotal);
  total.addEventListener('input', split);

  var preview = form.querySelector('#split-preview');
  function split() {
    var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="cycles[]"]'));
    var chosen = boxes.filter(function (b) { return b.checked; });
    var modeEl = form.querySelector('input[name="split_mode"]:checked');
    var mode = modeEl ? modeEl.value : 'area';
    var t = n(total.value) || 0;
    boxes.forEach(function (b) {
      var amt = form.querySelector('#amt' + b.value);
      amt.hidden = !b.checked || chosen.length < 2;
      amt.readOnly = mode !== 'custom';
    });
    form.querySelector('.split-mode').hidden = chosen.length < 2;
    if (chosen.length < 2) { preview.textContent = chosen.length ? 'The whole amount goes to this crop.' : 'Choose a crop.'; return; }
    if (mode === 'custom') {
      var sum = chosen.reduce(function (s, b) { return s + (n(form.querySelector('#amt' + b.value).value) || 0); }, 0);
      var diff = Math.round((t - sum) * 100) / 100;
      preview.textContent = diff === 0 ? 'Amounts match the total.' : 'Amounts are ₱' + Math.abs(diff).toFixed(2) + (diff > 0 ? ' short of' : ' over') + ' the total.';
      return;
    }
    var w = chosen.map(function (b) { return mode === 'equal' ? 1 : parseFloat(b.getAttribute('data-area')) || 0; });
    var sw = w.reduce(function (a, b) { return a + b; }, 0) || 1, left = t;
    chosen.forEach(function (b, i) {
      var v = i === chosen.length - 1 ? Math.round(left * 100) / 100 : Math.round(t * w[i] / sw * 100) / 100;
      left -= v;
      form.querySelector('#amt' + b.value).value = v.toFixed(2);
    });
    preview.textContent = 'Split ' + (mode === 'equal' ? 'equally' : 'by area') + ' across ' + chosen.length + ' crops.';
  }
  form.addEventListener('change', split);
  form.addEventListener('input', function (e) { if (e.target.classList.contains('alloc-amt')) split(); });
  split();
})();

// Expense form: suggestions for Item and Unit. Anything else can still be typed.
(function () {
  var data = document.getElementById('expense-suggestions');
  if (!data) return;
  data = JSON.parse(data.textContent);
  var cat = document.getElementById('category'), item = document.getElementById('item'), unit = document.getElementById('unit');
  function set(input, value) { input.value = value; input.dispatchEvent(new Event('input', { bubbles: true })); }
  function low(s) { return s.trim().toLowerCase(); }

  // rows(words) gives [{v: value, note: small text}] in the order to show; pick(row) runs after a choice.
  function combo(input, what, rows, pick) {
    var list = document.createElement('ul'), at = -1, shown = [], choosing = false;
    list.className = 'combo-list'; list.id = input.id + '-list'; list.hidden = true;
    list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Suggestions for ' + what);
    input.parentNode.appendChild(list);
    input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false'); input.setAttribute('autocomplete', 'off');

    function close() { list.hidden = true; at = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); }
    function mark(i) {
      if (list.children[at]) list.children[at].setAttribute('aria-selected', 'false');
      at = i;
      var li = list.children[at];
      if (!li) { input.removeAttribute('aria-activedescendant'); return; }
      li.setAttribute('aria-selected', 'true'); input.setAttribute('aria-activedescendant', li.id);
      if (li.offsetTop < list.scrollTop) list.scrollTop = li.offsetTop;
      else if (li.offsetTop + li.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = li.offsetTop + li.offsetHeight - list.clientHeight;
    }
    function open(typed) {
      var text = typed ? low(input.value) : '';
      shown = rows(text ? text.split(/\s+/) : []);
      if (text && !shown.some(function (r) { return low(r.v) === text; })) shown.push({ v: input.value.trim(), isNew: true });
      list.textContent = '';
      shown.forEach(function (r, i) {
        var li = document.createElement('li');
        li.id = list.id + '-' + i; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
        li.textContent = r.isNew ? 'Use "' + r.v + '" as a new ' + what : r.v;
        if (r.isNew) li.className = 'new';
        if (r.note) { var s = document.createElement('small'); s.textContent = r.note; li.appendChild(s); }
        list.appendChild(li);
      });
      at = -1; list.scrollTop = 0; list.hidden = !shown.length;
      input.removeAttribute('aria-activedescendant');
      input.setAttribute('aria-expanded', String(!list.hidden));
      if (!typed) setTimeout(room, 350); // after a phone keyboard has opened
    }
    // Move the box up when the list would sit behind the keyboard or the bottom menu.
    function room() {
      if (list.hidden) return;
      var v = window.visualViewport, bottom = (v ? v.offsetTop + v.height : window.innerHeight) - 70;
      if (list.getBoundingClientRect().bottom > bottom) input.parentNode.scrollIntoView({ block: 'start', behavior: 'smooth' });
    }
    function choose(i) {
      var r = shown[i];
      choosing = true; set(input, r.v); choosing = false;
      if (pick && !r.isNew) pick(r);
      close();
    }
    input.addEventListener('click', function () { if (list.hidden) open(false); else close(); });
    input.addEventListener('input', function () { if (!choosing && document.activeElement === input) open(true); });
    input.addEventListener('blur', close);
    input.addEventListener('keydown', function (e) {
      if (e.isComposing) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (list.hidden) open(false);
        var n = shown.length;
        if (n) mark(e.key === 'ArrowDown' ? (at + 1) % n : (at <= 0 ? n : at) - 1);
      } else if (e.key === 'Enter' && !list.hidden && at >= 0) { e.preventDefault(); choose(at); }
      else if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); close(); }
    });
    list.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the cursor in the box
    list.addEventListener('click', function (e) {
      var li = e.target.closest('li');
      if (li) choose(Array.prototype.indexOf.call(list.children, li));
    });
  }

  function has(text, words) { text = low(text); return words.every(function (w) { return text.indexOf(w) >= 0; }); }

  // Item: the chosen category first. Typing also looks in the other categories, and choosing one of those changes the category.
  var filled = null; // the unit this form filled in by itself
  combo(item, 'item', function (words) {
    var here = [], other = [];
    data.items.forEach(function (x) {
      if (!has(x.v, words)) return;
      if (x.c === cat.value) here.push({ v: x.v, x: x, note: x.last || '' });
      else if (words.length) other.push({ v: x.v, x: x, note: x.c + (x.last ? ' · ' + x.last : '') });
    });
    return here.concat(other);
  }, function (r) {
    if (cat.value !== r.x.c) { cat.value = r.x.c; cat.dispatchEvent(new Event('change', { bubbles: true })); }
    if (!unit.value.trim() || unit.value === filled) { filled = r.x.u; set(unit, r.x.u); }
  });
  combo(unit, 'unit', function (words) {
    return data.units.filter(function (u) { return has(u, words); }).map(function (u) { return { v: u }; });
  });
})();

// Monitoring, diary and photos.
(function () {
  function $(id) { return document.getElementById(id); }
  var tab = document.querySelector('.tabs a.on');
  if (tab) tab.parentNode.scrollLeft = tab.offsetLeft - tab.parentNode.offsetLeft - 40;

  // Open the guide entry named in the address.
  function openGuide() { var d = location.hash.length > 1 && $(location.hash.slice(1)); if (d && d.tagName === 'DETAILS') { d.open = true; d.scrollIntoView(); } }
  openGuide(); window.addEventListener('hashchange', openGuide);

  // Chart values on hover, tap or keyboard focus.
  var tip;
  function showTip(e) {
    var g = e.target.closest && e.target.closest('.gpt');
    if (tip) { tip.remove(); tip = null; }
    if (!g) return;
    var r = g.querySelector('.dot, .mark').getBoundingClientRect();
    tip = document.createElement('div'); tip.className = 'gtip'; tip.textContent = g.getAttribute('data-tip');
    document.body.appendChild(tip);
    var half = tip.offsetWidth / 2 + 6, x = Math.max(half, Math.min(document.documentElement.clientWidth - half, r.left + r.width / 2));
    tip.style.left = x + window.scrollX + 'px'; tip.style.top = r.top + window.scrollY - 8 + 'px';
  }
  ['mouseover', 'focusin', 'click'].forEach(function (n) { document.addEventListener(n, showTip); });

  // Diary form: signs, what to count, and the limit while typing.
  var data = $('diary-data');
  if (data) {
    data = JSON.parse(data.textContent);
    var form = document.querySelector('.diary-form'), prob = $('problem'), meas = $('measure'), count = $('count_value'), verdict = $('verdict');
    var syncProblem = function () {
      var p = data.info[prob.value], had = meas.value;
      $('count-wrap').hidden = !p; $('signs').textContent = p ? p.signs : '';
      meas.textContent = '';
      (p ? p.measures : []).forEach(function (m) { meas.add(new Option(m.label, m.key, false, m.key === had)); });
      judge();
    };
    var judge = function () {
      var p = data.info[prob.value], c = data.limits[$('cycle_id').value], l = p && c && c[prob.value] && c[prob.value][meas.value];
      verdict.hidden = !l; verdict.className = 'full verdict';
      if (!l) return;
      if ($('entry_date').value !== form.getAttribute('data-today')) { verdict.textContent = 'The limit for that date is checked when you save.'; return; }
      if (l.limit === null) { verdict.textContent = l.text; return; }
      var unit = p.measures.filter(function (m) { return m.key === meas.value; })[0].unit, lim = l.limit + (unit === '%' ? '%' : ' ' + unit) + ' (' + l.text + ')';
      var n = (count.value.match(/\d+(\.\d+)?/g) || []).map(Number);
      if (!n.length) { verdict.textContent = 'Act when it is over ' + lim + '. ' + l.also; return; }
      var avg = Math.round(n.reduce(function (a, b) { return a + b; }, 0) / n.length * 100) / 100, over = avg > l.limit;
      verdict.className += over ? (l.also ? ' check' : ' over') : ' below';
      verdict.textContent = (n.length > 1 ? 'Average ' + avg + '. ' : '') + (over ? 'Over the limit of ' + lim + '. ' + (l.also || 'Time to act.') : 'Not over the limit of ' + lim + '. Don\'t spray yet.');
    };
    var shown = data.cropOf && data.cropOf[$('cycle_id').value];
    $('cycle_id').addEventListener('change', function () { // palay and corn have different problems
      var now = data.cropOf && data.cropOf[this.value];
      if (!now || now === shown) return;
      shown = now;
      while (prob.children.length > 1) prob.lastElementChild.remove();
      prob.insertAdjacentHTML('beforeend', data.options[now]); prob.value = '';
      syncProblem();
    });
    prob.addEventListener('change', syncProblem);
    ['cycle_id', 'measure', 'entry_date'].forEach(function (i) { $(i).addEventListener('change', judge); });
    count.addEventListener('input', judge);
    judge();

    var get = $('gps-get'), text = $('gps-text'), clear = $('gps-clear');
    if (navigator.geolocation) {
      get.hidden = false;
      get.addEventListener('click', function () {
        text.textContent = 'Finding your spot…';
        navigator.geolocation.getCurrentPosition(function (p) {
          $('lat').value = p.coords.latitude.toFixed(6); $('lng').value = p.coords.longitude.toFixed(6);
          text.textContent = 'Spot saved with this entry, within about ' + Math.round(p.coords.accuracy) + ' m.'; clear.hidden = false;
        }, function (e) { text.textContent = e.code === 1 ? 'Location is blocked for this app. Allow it in the phone settings.' : 'Could not find your spot. Try again in the open.'; },
        { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
      });
    }
    clear.addEventListener('click', function () { $('lat').value = $('lng').value = ''; text.textContent = ''; clear.hidden = true; });
  }

  // Treatment form: fill in what is known about the chosen product.
  var treat = document.querySelector('.treat-form');
  if (treat) {
    var type = $('t_type'), chem = ['Insecticide', 'Fungicide', 'Herbicide', 'Molluscicide', 'Rodenticide'];
    var syncType = function () { treat.querySelector('[data-chem]').hidden = chem.indexOf(type.value) < 0; };
    type.addEventListener('change', syncType); syncType();
    var info = function () {
      var o = Array.prototype.filter.call($('products').options, function (x) { return x.value === $('t_product').value; })[0], box = $('product-info');
      box.hidden = !o; return o;
    };
    var describe = function (o) {
      var d = o.dataset, area = parseFloat($('t_area').value) || 0, peso = function (v) { return '₱' + Math.round(v * area).toLocaleString('en-PH'); };
      $('product-info').textContent = 'Dose: ' + d.dose + '. ' + (d.low ? 'Chemical cost for ' + area + ' ha: about ' + peso(d.low) + (d.low === d.high ? '' : ' to ' + peso(d.high)) + '. ' : '') + d.note + ' Follow the label.';
    };
    $('t_product').addEventListener('input', function () {
      var o = info(); if (!o) return;
      type.value = o.dataset.type; syncType();
      $('t_dose').value = o.dataset.dose === 'see label' ? '' : o.dataset.dose; $('t_phi').value = o.dataset.phi;
      describe(o);
    });
    $('t_area').addEventListener('input', function () { var o = info(); if (o) describe(o); });
  }

  // Photos: make them smaller on the phone, so they send faster over weak signal.
  function shrink(file) {
    return new Promise(function (ok) {
      if (!/^image\//.test(file.type) || file.size < 400000) return ok(file);
      var img = new Image(), u = URL.createObjectURL(file), keep = function () { URL.revokeObjectURL(u); ok(file); };
      img.onerror = keep;
      img.onload = function () {
        var k = Math.min(1, 1800 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
        c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        c.toBlob(function (b) {
          if (!b || b.size >= file.size) return keep();
          URL.revokeObjectURL(u); ok(new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
        }, 'image/jpeg', 0.85);
      };
      img.src = u;
    });
  }
  document.querySelectorAll('input[data-photos]').forEach(function (inp) {
    var note = inp.parentNode.querySelector('small');
    inp.addEventListener('change', function () {
      var files = Array.prototype.slice.call(inp.files), btn = inp.form.querySelector('button[type="submit"]');
      if (!files.length) return;
      if (files.length > 10) { inp.value = ''; note.textContent = 'You chose ' + files.length + '. Choose up to 10 at a time.'; return; }
      btn.disabled = true; note.textContent = 'Preparing ' + files.length + (files.length === 1 ? ' photo…' : ' photos…');
      var out = [];
      files.reduce(function (p, f) { return p.then(function () { return shrink(f); }).then(function (x) { out.push(x); }); }, Promise.resolve()).then(function () {
        var dt = new DataTransfer(); out.forEach(function (f) { dt.items.add(f); }); inp.files = dt.files;
      }).catch(function () {}).then(function () { btn.disabled = false; note.textContent = files.length + (files.length === 1 ? ' photo' : ' photos') + ' ready to save.'; });
    });
  });

  // Full-screen viewer: tap the photo for full size. Stays inside the installed app.
  var links = Array.prototype.slice.call(document.querySelectorAll('a[data-photo]'));
  if (links.length && window.HTMLDialogElement) {
    var dlg = document.createElement('dialog'), at = 0;
    dlg.className = 'viewer'; dlg.setAttribute('aria-label', 'Photo');
    dlg.innerHTML = '<div class="stage"><img alt=""></div><p></p><div class="bar2"><button type="button" class="btn small ghost" data-go="-1">Previous</button><button type="button" class="btn small ghost" data-go="1">Next</button><button type="button" class="btn small primary" data-close>Close</button></div>';
    document.body.appendChild(dlg);
    var stage = dlg.querySelector('.stage'), pic = dlg.querySelector('img'), cap = dlg.querySelector('p');
    var show = function (i) {
      at = (i + links.length) % links.length; var a = links[at];
      stage.classList.remove('zoom'); pic.src = a.href; pic.alt = cap.textContent = a.getAttribute('data-photo');
      if (a.hasAttribute('data-entry')) { var l = document.createElement('a'); l.href = a.getAttribute('data-entry'); l.textContent = 'Open entry'; cap.append(' · ', l); }
      dlg.querySelectorAll('[data-go]').forEach(function (b) { b.hidden = links.length < 2; });
    };
    links.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); show(i); dlg.showModal(); }); });
    dlg.addEventListener('click', function (e) {
      if (e.target === pic) { stage.classList.toggle('zoom'); return; }
      if (e.target.hasAttribute('data-go')) show(at + Number(e.target.getAttribute('data-go')));
      if (e.target.hasAttribute('data-close')) dlg.close();
    });
    dlg.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') show(at + 1); if (e.key === 'ArrowLeft') show(at - 1); });
  }
})();

// Dashboard weather, farm location and parcel corners.
(function () {
  function $(id) { return document.getElementById(id); }
  function gps(ok, bad) {
    if (!navigator.geolocation) { bad('This device cannot give its location.'); return; }
    navigator.geolocation.getCurrentPosition(ok, function (e) { bad(e.code === 1 ? 'Location is blocked for this app. Allow it in the phone settings.' : 'Could not find your spot. Try again in the open.'); },
      { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
  }

  // The page opens at once with the last forecast; a newer one is filled in when it arrives.
  var wx = $('wx-card');
  if (wx && wx.hasAttribute('data-weather') && !document.querySelector('main[data-saved-copy]')) {
    var here = wx.getAttribute('data-weather'), json = function (r) { if (!r.ok || r.redirected) throw 0; return r.json(); };
    var fill = function (r) { wx.innerHTML = r.card; $('wx-alerts').innerHTML = r.alerts; if (r.alerts) $('no-alerts').hidden = true; };
    fetch(here, { credentials: 'same-origin', cache: 'no-store' }).then(json).then(function (r) {
      fill(r);
      // The server could not get these forecasts, so this device asks for them itself.
      return r.ask.reduce(function (p, a) {
        return p.then(function () { return fetch(a.url, { credentials: 'omit', referrerPolicy: 'no-referrer' }); }).then(json).then(function (j) {
          return fetch(here, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ _csrf: r.csrf, place: a.place, body: JSON.stringify(j) }) });
        }).then(json).then(fill).catch(function () {});
      }, Promise.resolve());
    }).catch(function () { var p = wx.querySelector('p'); if (p && !wx.querySelector('table')) p.textContent = 'The forecast could not be loaded. Try again in a few minutes.'; });
  }

  var spot = document.querySelector('[data-spot]');
  if (spot) {
    var say = spot.querySelector('[data-say]'), found = spot.querySelector('[data-found]'), clear = spot.querySelector('[data-clear]'), town = $('town');
    var set = function (lat, lng, text) { $('lat').value = lat; $('lng').value = lng; say.textContent = text; clear.hidden = lat === ''; found.textContent = ''; };
    clear.hidden = $('lat').value === '';
    clear.addEventListener('click', function () { set('', '', 'Location removed. Tap Save farm to keep this change.'); });
    spot.querySelector('[data-here]').addEventListener('click', function () {
      say.textContent = 'Finding your spot…';
      gps(function (p) { set(p.coords.latitude.toFixed(6), p.coords.longitude.toFixed(6), 'Location found. Tap Save farm to keep it.'); }, function (t) { say.textContent = t; });
    });
    var find = function () {
      var name = town.value.trim(), full = name.toLowerCase();
      if (name.length < 3) { say.textContent = 'Type at least 3 letters of the town.'; return; }
      say.textContent = 'Searching…'; found.textContent = '';
      fetch('?p=place&q=' + encodeURIComponent(name), { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (list) {
        say.textContent = list.length ? 'Choose your town:' : 'No town found. Type only the town name, or use the button above at the farm.';
        list.slice(0, 15).forEach(function (x) {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'btn small ghost'; b.textContent = x.label;
          b.addEventListener('click', function () { set(x.lat, x.lng, x.label + ' chosen. Tap Save farm to keep it.'); });
          found.appendChild(b);
        });
      }).catch(function () { say.textContent = 'The search did not work. Try again later, or use the button above at the farm.'; });
    };
    spot.querySelector('[data-find]').addEventListener('click', find);
    town.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); find(); } });
  }

  var corners = document.querySelector('[data-corners]');
  if (corners) {
    var out = $('outline'), msg = corners.querySelector('[data-say]'), svg = corners.querySelector('[data-draw]');
    var read = function () {
      return out.value.split(/[\n;]+/).map(function (l) { var m = l.match(/^\s*(-?\d+(?:\.\d+)?)[\s,]+(-?\d+(?:\.\d+)?)\s*$/); return m && [Number(m[1]), Number(m[2])]; }).filter(Boolean);
    };
    var draw = function (note) {
      var p = read(), t = p.length ? p.length + (p.length === 1 ? ' corner' : ' corners') + '.' : 'No corners yet.';
      svg.toggleAttribute('hidden', p.length < 2); // SVG has no .hidden property
      if (p.length > 1) {
        var k = Math.cos(p[0][0] * Math.PI / 180), xs = p.map(function (a) { return (a[1] - p[0][1]) * k; }), ys = p.map(function (a) { return p[0][0] - a[0]; });
        var x0 = Math.min.apply(null, xs), y0 = Math.min.apply(null, ys), w = Math.max.apply(null, xs) - x0, h = Math.max.apply(null, ys) - y0, f = Math.min(330 / Math.max(w, 1e-6), 170 / Math.max(h, 1e-6));
        var pts = xs.map(function (x, i) { return [(x - x0) * f + (360 - w * f) / 2, (ys[i] - y0) * f + (200 - h * f) / 2]; });
        svg.innerHTML = '<polygon class="ph-veg" points="' + pts.map(function (a) { return a[0].toFixed(1) + ',' + a[1].toFixed(1); }).join(' ') + '"/>' + pts.map(function (a) { return '<circle cx="' + a[0].toFixed(1) + '" cy="' + a[1].toFixed(1) + '" r="4"/>'; }).join('');
        if (p.length > 2) {
          var s = 0; xs.forEach(function (x, i) { var j = (i + 1) % xs.length; s += x * ys[j] - xs[j] * ys[i]; });
          t += ' The shape measures about ' + (Math.abs(s) / 2 * 111320 * 110574 / 10000).toFixed(2) + ' ha.';
        }
      }
      msg.textContent = (note ? note + ' ' : '') + t;
    };
    corners.querySelector('[data-corner]').addEventListener('click', function () {
      var b = this; b.disabled = true; msg.textContent = 'Finding your spot. Stand still…';
      gps(function (p) {
        b.disabled = false;
        out.value = (out.value.trim() ? out.value.trim() + '\n' : '') + p.coords.latitude.toFixed(6) + ', ' + p.coords.longitude.toFixed(6);
        draw('Corner added, within about ' + Math.round(p.coords.accuracy) + ' m.');
      }, function (t) { b.disabled = false; draw(t); });
    });
    corners.querySelector('[data-undo]').addEventListener('click', function () { out.value = out.value.trim().split('\n').slice(0, -1).join('\n'); draw(); });
    out.addEventListener('input', function () { draw(); });
    draw();
  }
})();
