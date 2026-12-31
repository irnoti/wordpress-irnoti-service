(function () {
  'use strict';
  var A = window.IRNOTI_AUTH;
  if (!A) return;

  function call(action, data) {
    var fd = new FormData();
    fd.append('action', 'irnoti_auth_' + action); fd.append('nonce', A.nonce);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(A.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  function setup(box) {
    var msg = box.querySelector('.irnoti-msg'), mobile = '', token = '', timer;
    var form = function (step) { return box.querySelector('form[data-step="' + step + '"]'); };
    var resend = box.querySelector('[data-resend]');

    function show(step) {
      box.querySelectorAll('form').forEach(function (f) { f.hidden = f.getAttribute('data-step') !== step; });
      msg.textContent = '';
      var first = form(step) && form(step).querySelector('input');
      if (first) first.focus();
    }
    function countdown() {
      var left = 60;
      clearInterval(timer);
      resend.disabled = true;
      timer = setInterval(function () {
        resend.textContent = left > 0 ? 'ارسال دوباره (' + left + ')' : 'ارسال دوباره';
        if (left-- <= 0) { resend.disabled = false; clearInterval(timer); }
      }, 1000);
      resend.textContent = 'ارسال دوباره (60)';
    }
    function done(r, onSuccess) {
      msg.textContent = (r.data && r.data.message) || '';
      if (!r.success) return;
      if (r.data.redirect) { location.href = r.data.redirect; return; }
      if (onSuccess) onSuccess(r.data);
    }
    function send(purpose, next) {
      call('send', { mobile: mobile, purpose: purpose }).then(function (r) {
        if (r.success) { show(next); if (next === 'verify') countdown(); }
        msg.textContent = (r.data && r.data.message) || '';
      });
    }

    box.querySelectorAll('[data-goto]').forEach(function (b) {
      b.addEventListener('click', function () { show(b.getAttribute('data-goto')); });
    });
    if (resend) resend.addEventListener('click', function () { send('login', 'verify'); });

    // Fill in the code from the SMS where the browser supports it (Web OTP).
    function listen(input) {
      if (!('OTPCredential' in window)) return;
      navigator.credentials.get({ otp: { transport: ['sms'] } }).then(function (c) {
        if (c) { input.value = c.code; input.form.requestSubmit(); }
      }).catch(function () {});
    }

    box.querySelectorAll('form').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var step = f.getAttribute('data-step'), data = {};
        new FormData(f).forEach(function (v, k) { data[k] = v; });
        if (data.mobile) mobile = data.mobile;
        data.mobile = mobile;
        data.redirect = box.getAttribute('data-redirect') || location.href.split('#')[0];
        if (step === 'send') { send('login', 'verify'); listen(form('verify').code); }
        else if (step === 'forgot') { send('reset', 'reset'); }
        else if (step === 'verify') {
          call('verify', data).then(function (r) {
            done(r, function (d) { if (d.next === 'register') { token = d.token; show('register'); msg.textContent = d.message; } });
          });
        } else if (step === 'register') { data.token = token; call('register', data).then(done); }
        else if (step === 'password') { call('password', data).then(done); }
        else if (step === 'reset') { call('reset', data).then(done); }
        else if (step === 'own' || step === 'owncode') {
          call('own', data).then(function (r) {
            done(r, function (d) {
              if (d.next === 'reload') { location.reload(); return; }
              show('owncode'); msg.textContent = d.message;
            });
          });
        }
      });
    });
  }

  function init() {
    document.querySelectorAll('.irnoti-otp').forEach(setup);
    var modal = document.getElementById('irnoti-login');
    if (!modal) return;
    var toggle = function (open) { modal.hidden = !open; if (open) { var i = modal.querySelector('input'); if (i) i.focus(); } };
    document.addEventListener('click', function (e) {
      var t = e.target.closest('.irnoti-login-trigger, a[href$="#irnoti-login"]');
      if (t) { e.preventDefault(); toggle(true); }
      else if (e.target === modal || e.target.closest('.irnoti-close')) toggle(false);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggle(false); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
