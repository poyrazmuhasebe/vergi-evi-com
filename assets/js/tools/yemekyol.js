/* yemekyol aracı istemci hesabı — app/tools/yemekyol/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/yemekyol/Calculator.php ile birebir aynı hesap ve hata metinleri. PHP sabitleri #yemekyol-data JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-yemekyol]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('yemekyol-data').textContent);
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const HM = J.HM, V = J.V;
  const E = {
    bicim: 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 350,00).',
    gun: 'Aylık çalışılan gün sayısı 1 ile 31 arasında bir tam sayı olmalıdır.',
    yemekTur: 'Yemek ödeme şeklini seçin.',
    yolTur: 'Yol ödeme şeklini seçin.',
    yemek: 'Günlük yemek bedelini girin (0\'dan büyük olmalı).',
    yol: 'Günlük yol bedelini girin (0\'dan büyük olmalı).',
  };
  const KEYS = { yemek: 'yemekyol_yemek_gunluk', kdv: 'yemekyol_yemek_kdv', sgkYemek: 'yemekyol_sgk_yemek', sgkYemekEski: 'yemekyol_sgk_yemek_eski', yol: 'yemekyol_yol_gunluk', damga: 'damga_ucret_binde' };
  const params = () => {
    const p = {};
    Object.keys(KEYS).forEach((k) => { const raw = C.params[KEYS[k]]; const v = raw === undefined || raw === '' ? NaN : C.f(KEYS[k]); p[k] = Number.isFinite(v) && v >= 0 ? v : V[k]; });
    return p;
  };
  const rk = (x) => Math.floor(x + 0.5 + 1e-6);
  const valid = (n, min, max) => n !== null && Number.isFinite(n) && n >= min && n <= max;
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };
  const set = (sel, t) => { const el = root.querySelector(sel); if (el) el.textContent = t; };
  const YEMEK = ['yok', 'isyeri', 'kart', 'nakit'], YOL = ['yok', 'servis', 'kart', 'nakit'];

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('yemekyol-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['yemekyol-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m) => {
    const k = Object.keys(HM).find((p) => m.startsWith(p)); if (!k) return;
    HM[k].filter((n) => k !== 'Tutarları' || Number.isNaN(C.num(f.elements[n].value))).forEach((n) => inv(fld(n)));
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve tutarlar onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('yemekyol') : null;
  const SATIR = { aylik: 'Aylik', gvIst: 'GvIst', gvTabi: 'GvTabi', sgkIst: 'SgkIst', sgkTabi: 'SgkTabi' };
  const formul = (gun, yemekTur, yemek, yolTur, yol, sgkEski, p, yolKartSgk, kartKdvDahil) => {
    if (!FR) return null;
    const R = FR.hesapla({ // DogrulamaHatasi fırlatırsa mesaj kullanıcıya gösterilir
      gun, yemek_tur: yemekTur, yemek: Number.isFinite(yemek) ? yemek : -1, yol_tur: yolTur, yol: Number.isFinite(yol) ? yol : -1,
      sgk_eski_donem: sgkEski ? 1 : 0, yol_kart_sgk_istisna: yolKartSgk ? 1 : 0, kart_kdv_dahil: kartKdvDahil ? 1 : 0,
      gv_yemek_siniri: p.yemek, yemek_kdv_orani: p.kdv, sgk_yemek_siniri: p.sgkYemek, sgk_yemek_siniri_eski: p.sgkYemekEski, gv_yol_siniri: p.yol, damga_binde: p.damga,
    }, C.params);
    if (!R) return null;
    const out = { damga: R.damga };
    ['yemek', 'yol', 'toplam'].forEach((g) => { out[g] = {}; Object.keys(SATIR).forEach((k) => { out[g][k] = R[g + SATIR[k]]; }); });
    const sayilar = [out.damga].concat(...['yemek', 'yol', 'toplam'].map((g) => Object.values(out[g])));
    return sayilar.every((v) => typeof v === 'number') ? out : null;
  };
  const hesapla = (gun, yemekTur, yemek, yolTur, yol, sgkEski, p, yolKartSgk = false, kartKdvDahil = true) => {
    const F = formul(gun, yemekTur, yemek, yolTur, yol, sgkEski, p, yolKartSgk, kartKdvDahil); if (F) return F;
    if (gun < 1 || gun > 31) throw new Error(E.gun);
    if (!YEMEK.includes(yemekTur)) throw new Error(E.yemekTur);
    if (!YOL.includes(yolTur)) throw new Error(E.yolTur);
    if ((yemekTur === 'kart' || yemekTur === 'nakit') && !valid(yemek, 0.01, 1e7)) throw new Error(E.yemek);
    if ((yolTur === 'kart' || yolTur === 'nakit') && !valid(yol, 0.01, 1e7)) throw new Error(E.yol);
    if (!Number.isFinite(yemek) || yemek < 0 || yemek > 1e7) throw new Error(E.yemek);
    if (!Number.isFinite(yol) || yol < 0 || yol > 1e7) throw new Error(E.yol);
    const gvYemekK = rk(p.yemek * 100 * (yemekTur === 'kart' && kartKdvDahil ? 1 + p.kdv / 100 : 1));
    const sgkYemekK = rk((sgkEski ? p.sgkYemekEski : p.sgkYemek) * 100);
    const gvYolK = rk(p.yol * 100);
    const yK = yemekTur === 'yok' ? 0 : rk(yemek * 100);
    const yemekS = yemekTur === 'yok' ? [0, 0, 0] : yemekTur === 'isyeri' ? [yK, yK, yK] : [yK, Math.min(yK, gvYemekK), yemekTur === 'kart' && sgkEski ? yK : Math.min(yK, sgkYemekK)];
    const oK = yolTur === 'yok' ? 0 : rk(yol * 100);
    const yolS = yolTur === 'yok' ? [0, 0, 0] : yolTur === 'servis' ? [oK, oK, oK] : yolTur === 'kart' ? [oK, Math.min(oK, gvYolK), yolKartSgk ? oK : 0] : [oK, 0, 0];
    const satir = (d) => ({ aylik: d[0] * gun / 100, gvIst: d[1] * gun / 100, gvTabi: (d[0] - d[1]) * gun / 100, sgkIst: d[2] * gun / 100, sgkTabi: (d[0] - d[2]) * gun / 100 });
    const ye = satir(yemekS), yo = satir(yolS), top = {};
    ['aylik', 'gvIst', 'gvTabi', 'sgkIst', 'sgkTabi'].forEach((k) => { top[k] = (rk(ye[k] * 100) + rk(yo[k] * 100)) / 100; });
    const damga = rk(top.gvTabi * 100 * p.damga / 1000) / 100;
    return { yemek: ye, yol: yo, toplam: top, damga };
  };

  const ROWS = ['aylik', 'gvIst', 'gvTabi', 'sgkIst', 'sgkTabi'];
  const calc = () => {
    const p = params();
    const yemekTur = radio('yemekTur'), yolTur = radio('yolTur');
    root.querySelector('[data-yemek-tutar]').hidden = yemekTur === 'yok';
    root.querySelector('[data-yol-tutar]').hidden = yolTur === 'yok';
    root.querySelector('[data-kart-kdv]').hidden = yemekTur !== 'kart';
    root.querySelector('[data-yol-sgk]').hidden = yolTur !== 'kart';
    set('[data-o="yolSgkNot"]', f.yolSgk.checked ? 'prim dışı' : 'prime tabi');
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const temizle = (bos) => {
      const t = bos ? C.tl(0) : '—';
      ROWS.forEach((k) => ['yemek', 'yol', 'toplam'].forEach((g) => set('[data-o="' + g + '-' + k + '"]', t)));
      set('[data-o="damga"]', t); set('[data-o="ana"]', bos ? C.tl(0) + '\u00a0TL' : '—');
    };
    const fail = (m) => { err.textContent = m; err.hidden = false; mark(m); temizle(false); };
    const girdi = f.yemek.value.trim() !== '' || f.yol.value.trim() !== '' || yemekTur === 'isyeri' || yolTur === 'servis';
    if (!girdi) return temizle(true);
    let r;
    try {
      const yemek = C.num(f.yemek.value), yol = C.num(f.yol.value);
      if (Number.isNaN(yemek) || Number.isNaN(yol)) throw new Error(E.bicim);
      if (!/^\d{1,2}$/.test(f.gun.value.trim())) throw new Error(E.gun);
      r = hesapla(parseInt(f.gun.value.trim(), 10), yemekTur, yemek ?? 0, yolTur, yol ?? 0, radio('sgkDonem') === 'eski', p, f.yolSgk.checked, radio('kartKdv') !== 'haric');
    } catch (e) { return fail(e.message); }
    ROWS.forEach((k) => ['yemek', 'yol', 'toplam'].forEach((g) => set('[data-o="' + g + '-' + k + '"]', C.tl(r[g][k]))));
    set('[data-o="damga"]', C.tl(r.damga)); set('[data-o="ana"]', C.tl(r.toplam.gvTabi) + '\u00a0TL');
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
