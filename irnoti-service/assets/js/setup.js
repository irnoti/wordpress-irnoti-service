(function () {
  'use strict';
  var root = document.querySelector('.irn-setup');
  if (!root) return;
  var step = 0, planned = false, edited = false;
  var $ = function (s) { return root.querySelector(s); };
  var all = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
  var msg = function (t, bad) { var m = $('.irn-setup-msg'); m.textContent = t || ''; m.classList.toggle('is-bad', !!bad); };

  function post(action, data, btn) {
    var fd = new FormData();
    fd.append('action', action); fd.append('nonce', IRNOTI.syncNonce);
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    if (btn) { btn.disabled = true; btn.classList.add('is-busy'); }
    return fetch(IRNOTI.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .catch(function () { return { success: false, data: { message: 'اتصال برقرار نشد.' } }; })
      .then(function (r) {
        if (btn) { btn.disabled = false; btn.classList.remove('is-busy'); }
        if (!r.success) msg((r.data && r.data.message) || 'خطا', true);
        return r;
      });
  }

  function preview() {
    var sep = $('[name=sep]').value;
    $('[data-prev=title]').textContent = $('[name=home_title]').value.replace(/%sep%/g, sep);
    $('[data-prev=desc]').textContent = $('[name=home_desc]').value;
  }

  function fill(p) {
    $('[name=home_title]').value = p.home_title; $('[name=home_desc]').value = p.home_desc; $('[name=sep]').value = p.sep;
    all('[data-count]').forEach(function (f) { f.dispatchEvent(new Event('input')); });
    var ul = $('.irn-tips'); ul.textContent = ''; ul.hidden = !p.tips.length;
    p.tips.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
    preview();
  }

  function answers(ai) {
    var t = $('[name=type]:checked');
    return { type: t ? t.value : '', about: $('[name=about]').value, ai: ai ? 1 : '' };
  }

  function show(n) {
    step = n; msg('');
    all('section[data-step]').forEach(function (s) { s.hidden = +s.getAttribute('data-step') !== n; });
    all('.irn-stepper li').forEach(function (li, i) { li.classList.toggle('is-on', i === n); li.classList.toggle('is-done', i < n); });
    $('[data-act=back]').hidden = n === 0 || n === 4;
    var next = $('[data-act=next]');
    next.hidden = n === 4;
    next.textContent = n === 2 ? 'تأیید و اعمال' : 'ادامه';
    // The plain suggestion is filled on first arrival; what the person already typed is never replaced by it.
    if (n === 2 && !planned && !edited) post('irnoti_setup_plan', answers(false)).then(function (r) { if (r.success) fill(r.data); });
  }

  root.addEventListener('input', function (e) {
    if (e.target.name === 'home_title' || e.target.name === 'home_desc') { if (e.isTrusted) edited = true; preview(); }
    if (e.target.name === 'sep') preview();
  });

  root.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]');
    if (!b) return;
    var act = b.getAttribute('data-act');
    if (act === 'back') show(step - 1);
    if (act === 'next') {
      if (step !== 2) return show(step + 1);
      var d = {};
      all('section[data-step="2"] [name]').forEach(function (f) { d[f.name] = f.type === 'checkbox' ? (f.checked && !f.disabled ? 1 : '') : f.value; });
      post('irnoti_setup_apply', d, b).then(function (r) { if (r.success) show(3); });
    }
    if (act === 'key') post('irnoti_setup_key', { key: $('[name=key]').value }, b).then(function (r) {
      if (!r.success) return;
      $('[data-act=ai]').disabled = false; $('[data-act=claim]').hidden = false; show(2);
    });
    if (act === 'ai') { msg('هوش مصنوعی در حال نوشتن است…'); post('irnoti_setup_plan', answers(true), b).then(function (r) { if (r.success) { planned = true; msg('پیشنهاد آماده است؛ هرچه خواستید تغییر دهید.'); fill(r.data); } }); }
    if (act === 'claim') post('irnoti_setup_claim', {}, b).then(function (r) { if (r.success) { msg(r.data.message); b.hidden = true; } });
  });
})();
