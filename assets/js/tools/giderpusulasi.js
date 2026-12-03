/* giderpusulasi aracı istemci hesabı — app/tools/giderpusulasi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/giderpusulasi/Calculator.php ile birebir aynı hesap ve hata metinleri. Oranlar #giderpusulasi-data JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-giderpusulasi]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('giderpusulasi-data').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const HM = J.HM, OR = J.oranlar, TR = J.turler;
  const E = {
    bicim: 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).',
    tur: 'Alım türünü seçin.',
    yon: 'Hesap yönü brüt veya net tutar olmalıdır.',
    tutar: 'Tutarı girin (0\'dan büyük olmalı).',
    oran: 'Stopaj oranı 0 veya daha büyük, 100\'den küçük olmalıdır.',
    oranBos: 'Stopaj oranını girin (zati eşya için 0).',
  };
  const BELGE = {
    mustahsil: 'Çiftçiden yapılan alımlarda belge gider pusulası değil, müstahsil makbuzudur (VUK md. 235). Stopaj hesabı aynıdır.',
    gider: 'Belge: gider pusulası (VUK md. 234). Kesilen stopaj muhtasar ve prim hizmet beyannamesiyle beyan edilir.',
  };
  const rk = (x) => Math.floor(x + 0.5 + 1e-6);
  const has = (o, k) => Object.prototype.hasOwnProperty.call(o, k);
  const fmt = (n) => { const s = C.tl(n, 2); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const set = (sel, t) => { const el = root.querySelector(sel); if (el) el.textContent = t; };
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('giderpusulasi-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['giderpusulasi-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const bozuk = (n) => { const v = C.num(f.elements[n].value); return v === null || Number.isNaN(v); };
  const mark = (m) => {
    const k = Object.keys(HM).find((p) => m.startsWith(p)); if (!k) return;
    HM[k].filter((n) => k !== 'Tutarı ve oranı' || bozuk(n)).forEach((n) => inv(fld(n)));
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('giderpusulasi') : null;
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) ? x : -1);
  const hesapla = (tur, yon, tutar, ozelOran) => {
    if (FR) {
      const oranF = tur === 'diger' ? ozelOran : (has(OR, tur) ? OR[tur] : null);
      const R = FR.hesapla({ tur, yon, tutar: sn(tutar), oran: sn(oranF) }, C.params); // doğrulama hatası mesajıyla fırlar
      if (R && ['brut', 'stopaj', 'net'].every((k) => typeof R[k] === 'number')) return { oran: oranF, brut: R.brut, stopaj: R.stopaj, net: R.net, dayanak: TR[tur][1], belge: TR[tur][2] };
    }
    if (!has(TR, tur)) throw new Error(E.tur);
    if (yon !== 'brut' && yon !== 'net') throw new Error(E.yon);
    if (!Number.isFinite(tutar) || tutar <= 0 || tutar > 1e11) throw new Error(E.tutar);
    const oran = tur === 'diger' ? ozelOran : (has(OR, tur) ? OR[tur] : null);
    if (oran === null || !Number.isFinite(oran) || oran < 0 || oran >= 100) throw new Error(E.oran);
    const s = oran / 100, x = tutar * 100;
    const brut = rk(yon === 'brut' ? x : x / (1 - s)), stopaj = rk(brut * s);
    return { oran, brut: brut / 100, stopaj: stopaj / 100, net: (brut - stopaj) / 100, dayanak: TR[tur][1], belge: TR[tur][2] };
  };

  const calc = () => {
    const tur = f.tur.value, yon = radio('yon');
    root.querySelector('[data-oran-alan]').hidden = tur !== 'diger';
    set('[data-o-ana-etiket]', yon === 'net' ? 'Brüt tutar (gider yazılacak)' : 'Satıcıya ödenecek net tutar');
    set('[data-o-belge]', BELGE[has(TR, tur) ? TR[tur][2] : 'gider']);
    set('[data-o-dayanak]', (has(TR, tur) && TR[tur][1]) || '—');
    const oranGoster = tur === 'diger' ? C.num(f.oran.value) : (has(OR, tur) ? OR[tur] : null);
    set('[data-o-oran]', oranGoster !== null && Number.isFinite(oranGoster) ? '%' + fmt(oranGoster) : '—');
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const temizle = (bos) => { ['ana', 'brut', 'stopaj', 'net'].forEach((k) => set('[data-o="' + k + '"]', bos ? C.tl(0) + '\u00a0TL' : '—')); };
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); temizle(false); };
    const t = C.num(f.tutar.value);
    if (t === null) return temizle(true);
    let r;
    try {
      if (!Number.isNaN(t) && tur === 'diger' && f.oran.value.trim() === '') throw new Error(E.oranBos);
      const oran = tur === 'diger' ? C.num(f.oran.value) : (has(OR, tur) ? OR[tur] : 0);
      if (Number.isNaN(t) || oran === null || Number.isNaN(oran)) throw new Error(E.bicim);
      r = hesapla(tur, yon, t, tur === 'diger' ? oran : null);
    } catch (e) { return fail(e.message); }
    set('[data-o="ana"]', C.tl(yon === 'net' ? r.brut : r.net) + '\u00a0TL');
    set('[data-o="brut"]', C.tl(r.brut) + '\u00a0TL'); set('[data-o="stopaj"]', C.tl(r.stopaj) + '\u00a0TL'); set('[data-o="net"]', C.tl(r.net) + '\u00a0TL');
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
