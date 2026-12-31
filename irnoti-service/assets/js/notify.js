(function () {
  'use strict';
  document.querySelectorAll('.irnoti-notify').forEach(function (box) {
    var f = box.querySelector('form'), msg = box.querySelector('.irnoti-msg');
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(f);
      fd.append('action', 'irnoti_notify'); fd.append('nonce', box.getAttribute('data-nonce'));
      fetch(box.getAttribute('data-ajax'), { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          msg.textContent = (r.data && r.data.message) || '';
          if (r.success && r.data.need_code) { f.code.hidden = false; f.code.required = true; f.code.focus(); }
          else if (r.success) { f.hidden = true; }
        });
    });
    f.mobile.addEventListener('input', function () { f.code.hidden = true; f.code.required = false; f.code.value = ''; });
  });
})();
