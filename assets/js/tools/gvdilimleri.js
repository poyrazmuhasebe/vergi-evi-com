/* gvdilimleri aracı istemci hesabı — app/tools/gvdilimleri/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/gvdilimleri/Dilimler.php::bul ile birebir aynı hesap.
  const root = document.querySelector('[data-gvd]'); if (!root || !window.Calc) return;
  const { num, tl, params, incomeTax } = window.Calc;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa vergi, efektif oran, dilim oranı ve doğrulama onunla; yoksa/bozuksa yedek hesap.
  const FR = window.Formul ? window.Formul.arac('gvdilimleri') : null;
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const hit = (tip, no) => document.querySelectorAll('[data-gvd-table] tbody tr').forEach((tr) => {
    const on = tr.closest('[data-gvd-table]').dataset.gvdTable === tip && +tr.dataset.no === no;
    tr.classList.toggle('gvd-hit', on); if (on) tr.setAttribute('aria-current', 'true'); else tr.removeAttribute('aria-current');
  });
  const clear = () => { ['dilim', 'aralik', 'birikimli', 'asanVergi', 'efektif', 'kalan', 'vergi'].forEach((k) => set(k, '—')); hit('', 0); };
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ f.matrah.removeAttribute('aria-invalid'); f.matrah.removeAttribute('aria-describedby');
    const tarife = f.tarife.value === 'diger' ? 'diger' : 'ucret', m = num(f.matrah.value);
    const fail = (msg) => { err.textContent = msg; err.hidden = false; f.matrah.setAttribute('aria-invalid', 'true'); f.matrah.setAttribute('aria-describedby', 'gvdilimleri-hata-js'); clear(); };
    if (m === null) return clear();
    if (Number.isNaN(m)) return fail('Matrahı yalnızca rakam ve ondalık için virgülle girin (ör. 450.000,00).');
    let R = null;
    if (FR) {
      try { R = FR.hesapla({ matrah: m, tarife }, params); } catch (e) { return fail(e.message); }
      if (R && !['vergi', 'efektif', 'oran'].every((x) => typeof R[x] === 'number')) R = null;
    }
    if (!R && (!(m > 0) || m > 1e12)) return fail('Vergi matrahını girin (0\'dan büyük olmalı).');
    const t = params[tarife === 'ucret' ? 'gv_tarife_ucret' : 'gv_tarife_diger'] || [];
    let alt = 0, no = 0, oran = 0, ust = null;
    for (let i = 0; i < t.length; i++) {
      no = i + 1; oran = t[i][1]; ust = t[i][0];
      if (ust === null || m <= ust) break;
      alt = ust;
    }
    const sonrakiOran = t[no] ? t[no][1] : null;
    const kalan = ust === null ? 'En üst dilim'
      : (ust - m <= 0 ? 'Dilim sınırında (bir sonraki lira %' + tl(sonrakiOran, 0) + ' ile vergilenir)' : tl(ust - m) + '\u00a0TL');
    if (R) oran = R.oran;
    const bir = incomeTax(alt, tarife), asan = m - alt, vergi = R ? R.vergi : incomeTax(m, tarife);
    set('dilim', no + '. dilim (%' + tl(oran, 0) + ')');
    set('aralik', ust === null ? tl(alt, 0) + '\u00a0TL üzeri' : tl(alt, 0) + ' – ' + tl(ust, 0) + '\u00a0TL');
    set('birikimli', tl(bir) + '\u00a0TL'); set('asanVergi', tl(asan) + ' × %' + tl(oran, 0) + ' = ' + tl(asan * oran / 100) + '\u00a0TL');
    set('efektif', '%' + tl(R ? R.efektif : vergi / m * 100)); set('kalan', kalan); set('vergi', tl(vergi) + '\u00a0TL');
    hit(tarife, no);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.matrah.value) calc();
});
