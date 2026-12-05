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
    var syncMethod = function () {
      var tp = method.value.indexOf('Transplanted') === 0;
      document.getElementById('sowing_wrap').hidden = !tp;
      var l = document.querySelector('[data-method-label]');
      l.textContent = l.getAttribute(tp ? 'data-tp' : 'data-ds');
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
