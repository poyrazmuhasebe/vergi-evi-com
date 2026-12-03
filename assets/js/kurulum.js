/* Web kurulum sihirbazı (/kurulum): tarayıcı tarafı ön kontroller ve form yardımları. Satır içi betik yok (CSP). */
(function () {
  'use strict';
  var base = document.body.getAttribute('data-base') || '';

  function setCheck(id, ok, value) {
    var li = document.querySelector('[data-check="' + id + '"]');
    if (!li) return;
    li.classList.remove('k-js', 'k-ok', 'k-warn', 'k-fail');
    li.classList.add(ok ? 'k-ok' : 'k-fail');
    li.querySelector('.k-badge').textContent = ok ? 'Tamam' : 'Eksik';
    li.querySelector('.k-value').textContent = value;
    var help = li.querySelector('.k-help');
    if (help) help.hidden = ok;
  }

  function status(url, method) {
    return fetch(url, { method: method || 'GET', cache: 'no-store', redirect: 'manual', credentials: 'same-origin' })
      .then(function (r) { return r.status; })
      .catch(function () { return 0; });
  }

  // Temiz adresler: /kurulum/rewrite-test yalnız mod_rewrite index.php'ye yönlendirirse yanıt verir.
  if (document.querySelector('[data-check="rewrite"].k-js')) {
    fetch(base + '/kurulum/rewrite-test', { cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) { setCheck('rewrite', !!(j && j.ok), j && j.ok ? 'çalışıyor' : 'çalışmıyor'); })
      .catch(function () { setCheck('rewrite', false, 'çalışmıyor'); });
  }

  // Korumalı klasörler: veritabanı dosyası ve uygulama kodu tarayıcıdan okunamamalı (403/404 beklenir).
  if (document.querySelector('[data-check="protect"]')) {
    Promise.all([status(base + '/database/database.sql', 'HEAD'), status(base + '/app/config/config.sample.php', 'HEAD')])
      .then(function (codes) {
        var open = codes.filter(function (c) { return c >= 200 && c < 300; }).length;
        setCheck('protect', open === 0, open === 0 ? 'kapalı (' + codes.join(', ') + ')' : 'AÇIK (' + codes.join(', ') + ')');
      });
  }

  var form = document.querySelector('[data-kurulum-form]');
  if (!form) return;

  var err = document.getElementById('k-hata');
  if (err) err.focus();

  // Parola eşleşme ipucu
  var p1 = form.querySelector('[name="admin_pass"]');
  var p2 = form.querySelector('[name="admin_pass2"]');
  var hint = form.querySelector('.k-match');
  function match() {
    if (!p2.value) { hint.textContent = ''; hint.className = 'k-match'; return; }
    var ok = p1.value === p2.value;
    hint.textContent = ok ? 'Parolalar eşleşiyor.' : 'Parolalar eşleşmiyor.';
    hint.className = 'k-match ' + (ok ? 'is-good' : 'is-bad');
  }
  p1.addEventListener('input', match);
  p2.addEventListener('input', match);

  // Yönetim paneli adresi önizlemesi
  var ap = form.querySelector('[name="admin_path"]');
  var apOut = form.querySelector('[data-admin-path]');
  if (ap && apOut) ap.addEventListener('input', function () { apOut.textContent = ap.value.toLowerCase(); });

  // Çift gönderimi engelle; içe aktarma bir iki dakika sürebilir.
  form.addEventListener('submit', function (ev) {
    var btn = form.querySelector('button[type="submit"]');
    if (btn.disabled) { ev.preventDefault(); return; }
    btn.textContent = btn.getAttribute('data-busy-text') || btn.textContent;
    btn.classList.add('is-busy');
    setTimeout(function () { btn.disabled = true; }, 0);
  });
})();
