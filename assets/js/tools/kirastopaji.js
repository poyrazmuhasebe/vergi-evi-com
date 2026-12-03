/* kirastopaji aracı istemci hesabı — app/tools/kirastopaji/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="kirastopaji-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('kirastopaji-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/kirastopaji/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-kira]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]'), wrap = document.querySelector('[data-plan-wrap]');
  const csvBtn = root.querySelector('[data-csv]'); csvBtn.hidden = false;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kirastopaji') : null;
  const ALAN = ['brut', 'stopaj', 'net', 'yillikBrut', 'yillikStopaj', 'yillikNet'];
  const rk = (x) => Math.floor(x + 0.5 + 1e-6);
  const out = (k, v, suf) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = C.tl(v) + (suf || ''); };
  let last = null;
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #kirastopaji-hata-js).
  const HM = J.HM;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kirastopaji-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kirastopaji-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const bozuk = (n) => { const v = C.num(f.elements[n].value); return v === null || Number.isNaN(v); };
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].filter((n) => k !== 'Tutarı ve oranı' || bozuk(n)).forEach((n) => inv(fld(n))); };
  const calc = () => {
    const yon = f.yon.value, t = C.num(f.tutar.value), oran = C.num(f.oran.value), ay = parseInt(f.ay.value, 10);
    root.querySelector('[data-o-ana-etiket]').textContent = yon === 'brut' ? 'Kiralayana ödenecek net kira (aylık)' : 'Brüt kira (aylık)';
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    // Hata ya da boş girişte önceki sonuç ve döküm ekranda kalmasın.
    const temizle = (bos) => { ['ana', 'brut', 'stopaj', 'net', 'yillikBrut', 'yillikStopaj', 'yillikNet'].forEach((k) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = bos ? C.tl(0) + (k === 'ana' ? '\u00a0TL' : '') : '—'; }); body.replaceChildren(); foot.replaceChildren(); wrap.hidden = true; last = null; };
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); temizle(false); };
    if (t === null) return temizle(true);
    if (Number.isNaN(t) || oran === null || Number.isNaN(oran)) return fail('Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 25.000,00).');
    const ayOk = /^\d{1,2}$/.test(f.ay.value.trim()) && ay >= 1 && ay <= 12;
    let R = null;
    if (FR) {
      try { R = FR.hesapla({ yon, tutar: t, oran, ay: ayOk ? ay : 0 }, C.params); } catch (e) { return fail(e.message); }
      if (R && !ALAN.every((k) => typeof R[k] === 'number')) R = null;
    }
    if (!R) {
      if (!(t > 0) || t > 1e11) return fail('Aylık kira tutarını girin (0\'dan büyük olmalı).');
      if (oran < 0 || oran >= 100) return fail('Stopaj oranı 0 ile 99 arasında olmalıdır.');
      if (!ayOk) return fail('Ay sayısı 1 ile 12 arasında olmalıdır.');
      const s = oran / 100, x = t * 100;
      const brut = rk(yon === 'brut' ? x : x / (1 - s)), stopaj = rk(brut * s), net = brut - stopaj;
      R = { brut: brut / 100, stopaj: stopaj / 100, net: net / 100, yillikBrut: brut * ay / 100, yillikStopaj: stopaj * ay / 100, yillikNet: net * ay / 100 };
    }
    out('ana', yon === 'brut' ? R.net : R.brut, '\u00a0TL');
    ALAN.forEach((k) => out(k, R[k]));
    root.querySelector('[data-o-donem]').textContent = ay + ' ay';
    root.querySelector('[data-o-oran]').textContent = '%' + String(oran).replace('.', ',');
    const rows = [];
    for (let i = 1; i <= ay; i++) rows.push([i, R.brut, R.stopaj, R.net]);
    body.replaceChildren(...rows.map((r) => { const tr = document.createElement('tr'); tr.append(C.td(String(r[0])), C.td(C.tl(r[1]), 'r'), C.td(C.tl(r[2]), 'r'), C.td(C.tl(r[3]), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total';
    ft.append(C.td('Toplam'), C.td(C.tl(R.yillikBrut), 'r'), C.td(C.tl(R.yillikStopaj), 'r'), C.td(C.tl(R.yillikNet), 'r'));
    foot.replaceChildren(ft); wrap.hidden = false;
    last = rows;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  csvBtn.addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('kira-stopaji-dokumu.csv', [['Ay', 'Brüt kira', 'Stopaj', 'Net ödeme'], ...last.map((r) => [r[0], C.tl(r[1]), C.tl(r[2]), C.tl(r[3])])]);
  });
  calc();
});
