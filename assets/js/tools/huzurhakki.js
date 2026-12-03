/* huzurhakki aracı istemci hesabı — app/tools/huzurhakki/views/index.php (scripts bölümü, calc-kit.js ve maas-bordro.js'den sonra, defer).
   app/tools/huzurhakki/Calculator.php ile aynı parametre uyarlaması; hesap ortak bordro motorundadır (window.Bordro). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-huzurhakki]'); if (!root || !window.Calc || !window.Bordro) return;
  const C = window.Calc, B = window.Bordro, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  // Calculator::tesvikPuanlari / tesvikliParametre: yok | diger (sgk_tesvik_diger) | imalat (sgk_tesvik_imalat)
  const pf = (k, d) => { const v = C.params[k]; return v === undefined || v === null || v === '' ? d : C.f(k); };
  const PUAN = { diger: pf('sgk_tesvik_diger', 2), imalat: pf('sgk_tesvik_imalat', 5) };
  const KEYS = ['brut', 'sgk', 'issizlik', 'gvMatrah', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net', 'sgkIsveren', 'issizlikIsveren', 'maliyet'];
  class FieldError extends Error { constructor(m, alan) { super(m); this.alan = alan || null; } }
  // Calculator::params
  const params = (bp, sgk, istisna, diger) => {
    const p = Object.assign({}, bp);
    p.tavan = sgk ? Math.max(0, bp.tavan - diger) : 0;
    if (!istisna) p.asgari = 0;
    return p;
  };
  // Calculator::hesapla
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Formulden::huzurhakki ile aynı girdiler) varsa doğrulama ve hesap onunla.
  const FR = window.Formul ? window.Formul.arac('huzurhakki') : null;
  const SAYI = B.SATIR.concat(['tavanKalan', 'puan']);
  const hesapla = (yon, tutar, ay, kum, bp, sgk, istisna, diger, tesvik) => {
    if (FR) {
      const R = FR.hesapla(Object.assign({ yon, tutar, ay, kum, sgk_var: sgk ? 1 : 0, istisna_var: istisna ? 1 : 0, diger, tesvik_var: tesvik ? 1 : 0,
        tesvik_puani: bp.tesvikPuani }, B.formulParametre(bp)), C.params); // doğrulama hatası DogrulamaHatasi (e.alan) fırlatır
      if (R === null && FR.sunucuda) return null; // süre sınırı: hesap sunucuda (form gönderilir)
      if (R && SAYI.every((k) => typeof R[k] === 'number')) return Object.assign({}, R);
    }
    if (!Number.isFinite(tutar) || tutar <= 0) throw new FieldError((yon === 'net' ? 'Net' : 'Brüt') + ' huzur hakkı tutarını girin (0\'dan büyük olmalı).', 'tutar');
    if (tutar > 1e8) throw new FieldError('Huzur hakkı en fazla 100.000.000\u00a0TL olabilir.', 'tutar');
    if (!(ay >= 1 && ay <= 12)) throw new FieldError('Ödeme ayını seçin.', 'ay');
    if (!Number.isFinite(kum) || kum < 0 || kum > 1e10) throw new FieldError('Önceki kümülatif matrah 0 veya daha büyük olmalıdır.', 'kum');
    if (!Number.isFinite(diger) || diger < 0 || diger > 1e10) throw new FieldError('Aynı aydaki diğer prime esas kazanç 0 veya daha büyük olmalıdır.', 'diger');
    const p = params(bp, sgk, istisna, diger), puan = sgk && tesvik ? bp.tesvikPuani : 0;
    const r = yon === 'net' ? B.nettenAy(tutar, ay, kum, p, puan) : B.ay(tutar, ay, kum, p, puan);
    return Object.assign(r, { tavanKalan: p.tavan, puan });
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('huzurhakki-hata'));
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const temizle = () => { KEYS.concat(['ana']).forEach((k) => out(k, '—')); root.querySelector('[data-o-kum]').textContent = ''; };
  const calc = (submit) => {
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.remove(); f.removeAttribute('aria-describedby'); }
    const yon = f.yon.value === 'net' ? 'net' : 'brut', sgk = f.sgk.value === 'var';
    root.querySelector('[data-sgk-detay]').hidden = !sgk;
    root.querySelector('[data-o-isveren]').hidden = !sgk;
    root.querySelector('[data-o-ana-baslik]').textContent = yon === 'net' ? 'Brüt huzur hakkı' : 'Net huzur hakkı';
    try {
      if (f.tutar.value.trim() === '' && !submit) { temizle(); return; }
      const sayi = {};
      ['tutar', 'kum', 'diger'].forEach((k) => {
        const v = C.num(f.elements[k].value);
        if (v !== null && Number.isNaN(v)) throw new FieldError('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).', k);
        sayi[k] = v === null ? 0 : v;
      });
      const tv = ['yok', 'diger', 'imalat'].includes(f.tesvik.value) ? f.tesvik.value : 'yok';
      const r = hesapla(yon, sayi.tutar, parseInt(f.ay.value, 10), sayi.kum, Object.assign(B.params(), { tesvikPuani: PUAN[tv] || 0 }), sgk, f.istisna.checked, sgk ? sayi.diger : 0, tv !== 'yok');
      if (r === null) return;
      KEYS.forEach((k) => out(k, C.tl(r[k]) + '\u00a0TL'));
      out('ana', C.tl(yon === 'net' ? r.brut : r.net) + '\u00a0TL');
      root.querySelector('[data-o-kum]').textContent = 'Bu ödemeden sonra kümülatif GV matrahı: ' + C.tl(r.kumulatif) + '\u00a0TL (sonraki ödemede "önceki kümülatif GV matrahı" alanına yazın).';
    } catch (e) {
      temizle(); err.textContent = e.message; err.hidden = false;
      const x = e.alan ? f.elements[e.alan] : null;
      if (x && x.setAttribute) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['huzurhakki-hata-js'].concat(strip(x)).join(' ')); }
    }
  };
  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  calc(false);
});
