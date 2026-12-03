/* tckn aracı istemci hesabı — app/tools/tckn/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // TcknCheck.php ile birebir aynı kurallar (app/tools/tckn/TcknCheck.php). Numara hiçbir yere gönderilmez ve saklanmaz.
  const root = document.querySelector('[data-tckn]'); if (!root) return;
  const f = root.querySelector('form'), inp = root.querySelector('#tckn-girdi');
  const $ = (s) => root.querySelector(s);
  const check = (raw) => {
    const n = String(raw).trim().replace(/\s+/g, '');
    const o = { tckn: n, gecerli: false, mesaj: '', kurallar: { uzunluk: null, ilkHane: null, hane10: null, hane11: null }, tek: null, cift: null, h10: null, h11: null };
    if (n === '') { o.mesaj = 'TCKN girin.'; return o; }
    if (!/^\d+$/.test(n)) { o.mesaj = 'TCKN yalnızca rakamlardan oluşur; harf veya başka işaret içeremez.'; return o; }
    o.kurallar.uzunluk = n.length === 11;
    if (!o.kurallar.uzunluk) { o.mesaj = 'TCKN 11 haneli olmalı. Girdiğiniz değer ' + n.length + ' hane' + (n.length === 10 ? '; 10 haneli numaralar vergi kimlik numarasıdır.' : '.'); return o; }
    const d = n.split('').map(Number);
    o.kurallar.ilkHane = d[0] !== 0;
    o.tek = d[0] + d[2] + d[4] + d[6] + d[8];
    o.cift = d[1] + d[3] + d[5] + d[7];
    o.h10 = (((o.tek * 7 - o.cift) % 10) + 10) % 10;
    o.h11 = d.slice(0, 10).reduce((a, b) => a + b, 0) % 10;
    o.kurallar.hane10 = o.h10 === d[9];
    o.kurallar.hane11 = o.h11 === d[10];
    o.gecerli = o.kurallar.ilkHane && o.kurallar.hane10 && o.kurallar.hane11;
    if (o.gecerli) o.mesaj = 'Numara TCKN algoritmasına uygun.';
    else if (!o.kurallar.ilkHane) o.mesaj = 'TCKN 0 ile başlayamaz.';
    else if (!o.kurallar.hane10) o.mesaj = '10. hane kuralı tutmuyor: 10. hane ' + o.h10 + ' olmalıydı, ' + d[9] + ' girildi.';
    else o.mesaj = '11. hane kuralı tutmuyor: 11. hane ' + o.h11 + ' olmalıydı, ' + d[10] + ' girildi.';
    return o;
  };
  const durumTxt = (v) => (v === null ? '—' : (v ? 'Uygun' : 'Uygun değil'));
  const run = () => {
    const v = inp.value, durum = $('[data-out="durum"]');
    const rows = { uzunluk: $('[data-kural="uzunluk"]'), ilkHane: $('[data-kural="ilkHane"]'), hane10: $('[data-kural="hane10"]'), hane11: $('[data-kural="hane11"]') };
    if (!v.trim()) {
      durum.className = 'tckn-durum'; durum.textContent = '—'; $('[data-out="mesaj"]').textContent = 'Numarayı yazdığınızda sonuç burada görünür.';
      Object.values(rows).forEach((tr) => { tr.querySelector('[data-hesap]').textContent = '—'; const c = tr.querySelector('[data-durum]'); c.textContent = '—'; c.className = 'r'; });
      inp.removeAttribute('aria-invalid'); return;
    }
    const o = check(v), d = o.tckn.split('').map(Number);
    durum.className = 'tckn-durum ' + (o.gecerli ? 'tckn-ok' : 'tckn-err');
    durum.textContent = (o.gecerli ? '✓ ' : '! ') + (o.gecerli ? 'Algoritmaya uygun' : 'Geçersiz');
    $('[data-out="mesaj"]').textContent = o.mesaj;
    if (o.gecerli) inp.removeAttribute('aria-invalid'); else inp.setAttribute('aria-invalid', 'true');
    const hesap = {
      uzunluk: /^\d+$/.test(o.tckn) ? o.tckn.length + ' hane' : '—',
      ilkHane: o.kurallar.ilkHane === null ? '—' : 'İlk hane ' + d[0],
      hane10: o.h10 === null ? '—' : '(' + o.tek + ' × 7 − ' + o.cift + ') mod 10 = ' + o.h10 + ' · girilen ' + d[9],
      hane11: o.h11 === null ? '—' : 'İlk 10 hane toplamı mod 10 = ' + o.h11 + ' · girilen ' + d[10],
    };
    Object.entries(rows).forEach(([k, tr]) => {
      tr.querySelector('[data-hesap]').textContent = hesap[k];
      const c = tr.querySelector('[data-durum]'), val = o.kurallar[k];
      c.textContent = durumTxt(val); c.className = 'r' + (val === null ? '' : (val ? ' tckn-ok' : ' tckn-err'));
    });
  };
  inp.addEventListener('input', run);
  f.addEventListener('submit', (e) => { e.preventDefault(); run(); });
  root.querySelector('[data-clear]').addEventListener('click', () => { inp.value = ''; run(); inp.focus(); });
  // Sayfa geri gelindiğinde tarayıcının doldurduğu değer varsa da yalnızca yerelde hesaplanır.
  if (inp.value) run();
});
