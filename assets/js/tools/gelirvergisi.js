/* gelirvergisi aracı istemci hesabı — app/tools/gelirvergisi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/gelirvergisi/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-gv]'); if (!root || !window.Calc) return;
  const { num, tl, td, params, incomeTax } = window.Calc;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]'), wrap = document.querySelector('[data-plan-wrap]');
  const ad = { ucret: 'Ücret gelirleri', diger: 'Ücret dışı gelirler' };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa vergi/oranlar ve doğrulama onunla; yoksa/bozuksa Calc.incomeTax.
  const FR = window.Formul ? window.Formul.arac('gelirvergisi') : null;
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const clear = () => { ['vergi', 'vergi2', 'matrah', 'net', 'efektif', 'marjinal'].forEach((k) => set(k, '—')); wrap.hidden = true; };
  const aralik = (alt, ust) => ust === null ? tl(alt, 0) + '\u00a0TL üzeri' : tl(alt, 0) + ' – ' + tl(ust, 0) + '\u00a0TL';
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ f.matrah.removeAttribute('aria-invalid'); f.matrah.removeAttribute('aria-describedby');
    const tarife = f.tarife.value === 'diger' ? 'diger' : 'ucret';
    root.querySelector('[data-o-tarife]').textContent = ad[tarife];
    const m = num(f.matrah.value);
    const fail = (msg) => { err.textContent = msg; err.hidden = false; f.matrah.setAttribute('aria-invalid', 'true'); f.matrah.setAttribute('aria-describedby', 'gelirvergisi-hata-js'); clear(); };
    if (m === null) return clear();
    if (Number.isNaN(m)) return fail('Matrahı yalnızca rakam ve ondalık için virgülle girin (ör. 750.000,00).');
    let R = null;
    if (FR) {
      try { R = FR.hesapla({ matrah: m, tarife }, params); } catch (e) { return fail(e.message); }
      if (R && !['vergi', 'net', 'efektif', 'marjinal'].every((k) => typeof R[k] === 'number')) R = null;
    }
    if (!R && (!(m > 0) || m > 1e12)) return fail('Vergi matrahını girin (0\'dan büyük olmalı).');
    const rows = []; let prev = 0, marj = 0;
    (params[tarife === 'ucret' ? 'gv_tarife_ucret' : 'gv_tarife_diger'] || []).every(([limit, rate], i) => {
      const upper = limit === null ? m : Math.min(m, limit), tutar = Math.max(0, upper - prev);
      if (tutar > 0) { marj = rate; rows.push([i + 1, aralik(prev, limit), rate, tutar, tutar * rate / 100]); }
      if (limit === null || m <= limit) return false;
      prev = limit; return true;
    });
    const vergi = R ? R.vergi : incomeTax(m, tarife);
    if (R) marj = R.marjinal;
    set('vergi', tl(vergi) + '\u00a0TL'); set('vergi2', tl(vergi) + '\u00a0TL'); set('matrah', tl(m) + '\u00a0TL'); set('net', tl(R ? R.net : m - vergi) + '\u00a0TL');
    set('efektif', '%' + tl(R ? R.efektif : vergi / m * 100)); set('marjinal', '%' + tl(marj, 0));
    body.replaceChildren(...rows.map((r) => { const tr = document.createElement('tr'); tr.append(td(String(r[0])), td(r[1]), td('%' + tl(r[2], 0), 'r'), td(tl(r[3]), 'r'), td(tl(r[4]), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total'; const c = td('Toplam'); c.colSpan = 3;
    ft.append(c, td(tl(m), 'r'), td(tl(vergi), 'r')); foot.replaceChildren(ft); wrap.hidden = false;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.matrah.value) calc();
});
