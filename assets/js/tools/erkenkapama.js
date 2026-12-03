/* erkenkapama aracı istemci hesabı — app/tools/erkenkapama/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/erkenkapama/Calculator.php ile birebir aynı plan simülasyonu, yuvarlama ve hata metinleri.
   KKDF/BSMV oranları #erkenkapama-js JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-erkenkapama]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('erkenkapama-js').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]'), HM = J.HM;
  const E = {
    bicim: 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 200.000,00).',
    tutar: 'Kredi tutarını girin (0\'dan büyük olmalı).',
    faiz: 'Aylık faiz oranı %0 ile %20 arasında olmalıdır.',
    vade: 'Vade 1 ile 480 ay arasında tam sayı olmalıdır.',
    odenen: 'Ödenen taksit sayısı 0 ile vadeden bir eksik arasında tam sayı olmalıdır.',
    gun: 'Son taksitten bu yana geçen gün 0 ile 31 arasında tam sayı olmalıdır.',
    tur: 'Kredi türünü seçin.',
    faizTuru: 'Faiz türünü (sabit veya değişken) seçin.',
  };
  const r2 = C.round2;
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };
  const int = (v) => (/^\d{1,4}$/.test(v) ? parseInt(v, 10) : null);
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const fmt = (n) => { const s = C.tl(n, 2); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('erkenkapama-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['erkenkapama-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m, alan) => {
    if (alan) { alan.split(',').forEach((n) => { if (f.elements[n]) inv(fld(n)); }); return; }
    const k = Object.keys(HM).find((p) => m.startsWith(p)); if (!k) return;
    HM[k].filter((n) => k !== 'Tutarı ve oranı' || Number.isNaN(C.num(f.elements[n].value))).forEach((n) => inv(fld(n)));
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar, plan simülasyonu ve tutarlar onunla; yoksa/bozuksa aşağıdaki
  // yedek hesap. Girdi eşlemesi Calculator::formul ile aynı (sonlu olmayan sayı −1). Hatalı alan formül doğrulamasının "alan" anahtarından.
  const FR = window.Formul ? window.Formul.arac('erkenkapama') : null;
  const us = window.Formul ? window.Formul.us : Math.pow; // PHP yedeği Us::us ile aynı algoritma (formul.js yüklüyse)
  const sn = (x) => (Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const CIKTI = ['taksit', 'odenenFaiz', 'kalanVade', 'kalanAnapara', 'isleyenFaiz', 'isleyenVergi', 'tazminatOran', 'tazminat', 'tazminatHam', 'faizIndirimi', 'kapama', 'kalanTaksitToplam', 'indirim'];
  const formul = (tutar, faiz, vade, odenen, gun, tur, vergi, faizTuru, tazminatVar) => {
    if (!FR) return null;
    let R;
    try {
      R = FR.hesapla({ tutar: sn(tutar), faiz: sn(faiz), vade, odenen, gun, tur, vergi: vergi ? 1 : 0, faiz_turu: faizTuru, tazminat_var: tazminatVar ? 1 : 0, kkdf: J.kkdf, bsmv: J.bsmv });
    } catch (e) { const x = new Error(e.message); x.alan = e.alan; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') && typeof R.tazminatTavan === 'boolean' ? R : null;
  };
  const hesapla = (tutar, faiz, vade, odenen, gun, tur, vergi, faizTuru, tazminatVar) => {
    const F = formul(tutar, faiz, vade, odenen, gun, tur, vergi, faizTuru, tazminatVar);
    if (F) return F;
    if (tur !== 'tuketici' && tur !== 'konut') throw new Error(E.tur);
    if (!Number.isFinite(tutar) || tutar <= 0 || tutar > 1e11) throw new Error(E.tutar);
    if (!Number.isFinite(faiz) || faiz < 0 || faiz > 20) throw new Error(E.faiz);
    if (vade < 1 || vade > 480) throw new Error(E.vade);
    if (odenen < 0 || odenen >= vade) throw new Error(E.odenen);
    if (gun < 0 || gun > 31) throw new Error(E.gun);
    if (tur === 'konut' && faizTuru !== 'sabit' && faizTuru !== 'degisken') throw new Error(E.faizTuru);
    const k = tur === 'tuketici' && vergi ? J.kkdf / 100 : 0, b = tur === 'tuketici' && vergi ? J.bsmv / 100 : 0;
    const r = faiz / 100, rb = r * (1 + k + b);
    const taksit = r2(rb > 0 ? tutar * rb * us(1 + rb, vade) / (us(1 + rb, vade) - 1) : tutar / vade);
    let kalan = r2(tutar), kalanTop = 0, kalanAna = kalan, odenenFaiz = 0;
    for (let i = 1; i <= vade; i++) {
      if (i === odenen + 1) kalanAna = kalan;
      const fz = r2(kalan * r), kk = r2(fz * k), bs = r2(fz * b);
      const ana = i === vade ? kalan : r2(taksit - fz - kk - bs);
      const ta = i === vade ? r2(ana + fz + kk + bs) : taksit;
      if (i <= odenen) odenenFaiz += fz + kk + bs; else kalanTop += ta;
      kalan = r2(kalan - ana);
    }
    const kalanVade = vade - odenen;
    const isl = r2(kalanAna * r * gun / 30), islK = r2(isl * k), islB = r2(isl * b);
    const tzOran = tur === 'konut' && faizTuru === 'sabit' && tazminatVar ? (kalanVade <= J.tz.esik ? J.tz.kisa : J.tz.uzun) : 0;
    const erken = r2(kalanAna + isl + islK + islB), tzHam = r2(erken * tzOran / 100); // matrah: erken ödenen tutar (md. 37/2)
    kalanTop = r2(kalanTop);
    // Tavan (TCMB 2020/7 md. 10/4): tazminat yapılacak faiz indirimini aşamaz.
    const faizInd = Math.max(0, r2(kalanTop - erken)), tz = Math.min(tzHam, faizInd);
    const kapama = r2(erken + tz);
    return { taksit, odenenFaiz: r2(odenenFaiz), kalanVade, kalanAnapara: kalanAna, isleyenFaiz: isl, isleyenVergi: r2(islK + islB), tazminatOran: tzOran, tazminat: tz, tazminatHam: tzHam, faizIndirimi: faizInd, tazminatTavan: tzHam > tz, kapama, kalanTaksitToplam: kalanTop, indirim: r2(kalanTop - kapama) };
  };

  const PARA = ['taksit', 'kalanAnapara', 'isleyenFaiz', 'isleyenVergi', 'tazminat', 'kalanTaksitToplam', 'indirim', 'odenenFaiz'];
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    const tur = radio('tur');
    root.querySelector('[data-alan="konut"]').hidden = tur !== 'konut';
    root.querySelector('[data-alan="vergi"]').hidden = tur === 'konut';
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const tavan = root.querySelector('[data-o="tavanNot"]');
    const temizle = () => { PARA.concat(['kapama', 'kapama2', 'kalanVade']).forEach((x) => set(x, '—')); set('tazminatOran', '%0'); if (tavan) tavan.hidden = true; };
    const t = C.num(f.tutar.value);
    if (t === null) return temizle();
    let r;
    try {
      const fz = C.num(f.faiz.value);
      if (Number.isNaN(t) || (fz !== null && Number.isNaN(fz))) throw new Error(E.bicim);
      const vade = int(f.vade.value.trim()), odenen = int(f.odenen.value.trim() || '0'), gun = int(f.gun.value.trim() || '0');
      if (vade === null) throw new Error(E.vade);
      if (odenen === null) throw new Error(E.odenen);
      if (gun === null) throw new Error(E.gun);
      r = hesapla(t, fz === null ? NaN : fz, vade, odenen, gun, tur, f.vergi.checked, radio('faizturu'), f.tazminat.checked);
    } catch (e) { err.textContent = e.message; err.hidden = false; mark(e.message, e.alan); return temizle(); }
    PARA.forEach((x) => set(x, C.tl(r[x]) + '\u00a0TL'));
    set('kapama', C.tl(r.kapama) + '\u00a0TL'); set('kapama2', C.tl(r.kapama) + '\u00a0TL');
    set('kalanVade', r.kalanVade + ' ay'); set('tazminatOran', '%' + fmt(r.tazminatOran));
    set('tazminatHam', C.tl(r.tazminatHam) + '\u00a0TL'); set('faizIndirimi', C.tl(r.faizIndirimi) + '\u00a0TL'); if (tavan) tavan.hidden = !r.tazminatTavan;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
