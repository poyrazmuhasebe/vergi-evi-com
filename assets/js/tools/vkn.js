/* vkn aracı istemci hesabı — app/tools/vkn/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // VknCheck.php ile birebir aynı kurallar (app/tools/vkn/VknCheck.php).
  const root = document.querySelector('[data-vkn]'); if (!root) return;
  const f = root.querySelector('form'), max = +root.dataset.max;
  const $ = (s) => root.querySelector(s);
  const norm = (s) => String(s).replace(/[\s.\-]+/g, '');
  const steps = (f9) => {
    const rows = [];
    for (let i = 0; i < 9; i++) {
      const d = +f9[i], x = (d + (9 - i)) % 10; let p = 0;
      if (x !== 0) { p = (x * 2 ** (9 - i)) % 9; if (p === 0) p = 9; }
      rows.push({ sira: i + 1, rakam: d, x, us: 9 - i, p });
    }
    return rows;
  };
  const digit = (f9) => (10 - (steps(f9).reduce((t, s) => t + s.p, 0) % 10)) % 10;
  const check = (raw) => {
    raw = String(raw).trim(); const n = norm(raw);
    const o = { girdi: raw, vkn: n, gecerli: false, mesaj: '', beklenen: null };
    if (n === '') o.mesaj = 'VKN girin.';
    else if (!/^\d+$/.test(n)) o.mesaj = 'VKN yalnızca rakamlardan oluşur; harf veya başka işaret içeremez.';
    else if (n.length === 11) o.mesaj = 'VKN 10 haneli olmalı. Girdiğiniz değer 11 hane; 11 haneli numaralar TC kimlik numarasıdır.';
    else if (n.length !== 10) o.mesaj = 'VKN 10 haneli olmalı. Girdiğiniz değer ' + n.length + ' hane.';
    else {
      o.beklenen = digit(n.slice(0, 9)); o.gecerli = o.beklenen === +n[9];
      o.mesaj = o.gecerli ? 'Kontrol basamağı algoritmaya uygun.' : 'Kontrol basamağı tutmuyor: son hane ' + o.beklenen + ' olmalıydı, ' + n[9] + ' girildi.';
    }
    return o;
  };
  const td = (t, c) => (window.Calc ? Calc.td(t, c) : Object.assign(document.createElement('td'), { textContent: t, className: c || '' }));
  const ICON = (name) => { const s = root.querySelector('svg use'); const base = s ? s.getAttribute('href').split('#')[0] : ''; return '<svg class="ico" aria-hidden="true" focusable="false"><use href="' + base + '#' + name + '"></use></svg>'; };
  let lastBulk = [];
  const mode = () => (f.querySelector('input[name="mod"]:checked') || {}).value || 'tek';
  const showMode = () => {
    const m = mode();
    root.querySelectorAll('[data-pane]').forEach((el) => { el.hidden = el.dataset.pane !== m; });
    root.querySelectorAll('[data-res]').forEach((el) => { el.hidden = el.dataset.res !== m; });
  };
  const runSingle = () => {
    const v = f.vkn.value, durum = $('[data-out="durum"]'), msg = $('[data-out="mesaj"]');
    const body = $('[data-steps]'), foot = $('[data-steps-foot]'), wrap = $('[data-steps-wrap]');
    if (!v.trim()) { durum.className = 'vkn-durum'; durum.textContent = '—'; msg.textContent = 'Numarayı yazdığınızda sonuç burada görünür.'; wrap.hidden = true; f.vkn.removeAttribute('aria-invalid'); return; }
    const o = check(v);
    durum.className = 'vkn-durum ' + (o.gecerli ? 'vkn-ok' : 'vkn-err');
    durum.innerHTML = ICON(o.gecerli ? 'check' : 'alert'); durum.append(o.gecerli ? 'Geçerli VKN' : 'Geçersiz');
    msg.textContent = o.mesaj;
    if (o.gecerli) f.vkn.removeAttribute('aria-invalid'); else f.vkn.setAttribute('aria-invalid', 'true');
    if (/^\d{10}$/.test(o.vkn)) {
      const st = steps(o.vkn.slice(0, 9)), t = st.reduce((a, s) => a + s.p, 0);
      body.replaceChildren(...st.map((s) => { const tr = document.createElement('tr'); tr.append(td(String(s.sira)), td(String(s.rakam), 'r'), td(String(s.x), 'r'), td(String(2 ** s.us), 'r'), td(String(s.p), 'r')); return tr; }));
      const tr = document.createElement('tr'); tr.className = 'total'; const c = td('Σp = ' + t + ' · kontrol basamağı (10 − ' + (t % 10) + ') mod 10'); c.colSpan = 4;
      tr.append(c, td(String(o.beklenen), 'r')); foot.replaceChildren(tr); wrap.hidden = false;
    } else { wrap.hidden = true; }
  };
  const runBulk = () => {
    const items = f.liste.value.split(/[\r\n;,]+/).map((s) => s.trim()).filter((s) => s !== '');
    const rows = items.slice(0, max).map(check), ok = rows.filter((r) => r.gecerli).length;
    $('[data-out="kirp"]').hidden = items.length <= max;
    $('[data-out="ozet"]').textContent = rows.length ? ok + ' geçerli / ' + (rows.length - ok) + ' geçersiz' : '—';
    $('[data-bulk]').replaceChildren(...rows.map((r, i) => { const tr = document.createElement('tr'); tr.append(td(String(i + 1)), td(r.vkn !== '' ? r.vkn : r.girdi, 'vkn-mono'), td(r.gecerli ? 'Geçerli' : 'Geçersiz', r.gecerli ? 'vkn-ok' : 'vkn-err'), td(r.mesaj)); return tr; }));
    lastBulk = rows;
  };
  const run = () => { showMode(); if (mode() === 'toplu') runBulk(); else runSingle(); };
  f.addEventListener('input', run); f.addEventListener('change', run);
  f.addEventListener('submit', (e) => {
    e.preventDefault(); run();
    const q = new URLSearchParams(); q.set('mod', mode());
    if (mode() === 'toplu') q.set('liste', f.liste.value); else q.set('vkn', f.vkn.value.trim());
    
  });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!lastBulk.length) runBulk(); if (!lastBulk.length) return;
    const rows = [['Sıra', 'VKN', 'Sonuç', 'Açıklama'], ...lastBulk.map((r, i) => [i + 1, r.vkn !== '' ? r.vkn : r.girdi, r.gecerli ? 'Geçerli' : 'Geçersiz', r.mesaj])];
    const safe = rows.map((r) => r.map((c) => { const s = String(c).replace(/[;\r\n"]/g, ' '); return /^[=+\-@]/.test(s) ? "'" + s : s; }));
    if (window.Calc) Calc.csv('vkn-toplu-kontrol.csv', safe);
  });
  showMode();
  if (mode() === 'toplu' ? f.liste.value.trim() : f.vkn.value.trim()) run();
});
