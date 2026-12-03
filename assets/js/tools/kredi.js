/* Kredi Hesaplama ve Ödeme Planı — app/tools/kredi/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-kredi]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const wrap = document.querySelector('[data-plan-wrap]'), body = document.querySelector('[data-plan]');
  let J = {}; try { J = JSON.parse(document.getElementById('kredi-js').textContent); } catch (_) { J = {}; }
  const VARS = J.VARSAYILAN || {}, KEY = J.ANAHTAR || {};
  const AZAMI_VADE = 360, AZAMI_ORAN = 20;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const money = (n) => C.tl(C.round2(n)) + '\u00a0TL';
  const fmt = (n, d = 2) => C.tl(n, d).replace(/0+$/, '').replace(/,$/, '');
  const pct = (n, d = 2) => '%' + fmt(n, d);
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  let last = null;

  const param = () => {
    const p = {};
    Object.keys(KEY).forEach((k) => {
      const raw = String(C.params[KEY[k]] ?? VARS[k]).trim(), v = /^\d+\.\d{1,2}$/.test(raw) ? parseFloat(raw) : C.num(raw);
      p[k] = v !== null && Number.isFinite(v) && v >= 0 && v <= 100 ? v : VARS[k];
    });
    return p;
  };
  // Tahsis ücreti BSMV'si: tüketici kredisinde bsmv_tuketici, diğerlerinde kredi_tahsis_bsmv (Calculator::tahsisBsmvOrani ile aynı)
  // Konut: üzerine kayıtlı konut yoksa faiz ve tahsis BSMV'si istisna (6802 md. 29/1-y), varsa tüketici oranı (Calculator::vergiler ile aynı)
  const vergiler = (tur, p, konutVar = false) => (tur === 'tuketici' ? [p.kkdfTuketici, p.bsmvTuketici] : tur === 'konut' ? [p.kkdfKonut ?? 0, konutVar ? p.bsmvTuketici : (p.bsmvKonut ?? 0)] : tur === 'ticari' ? [p.kkdfTicari, p.bsmvTicari] : null);
  const tahsisBsmvOrani = (tur, p, konutVar = false) => (tur === 'tuketici' ? p.bsmvTuketici : tur === 'konut' ? vergiler('konut', p, konutVar)[1] : (p.tahsisBsmv ?? VARS.tahsisBsmv ?? 5));
  const maliyetOrani = (net, taksitler) => {
    const bd = (m) => { let t = 0, d = 1; for (const x of taksitler) { d /= 1 + m; t += x * d; } return t; };
    if (bd(0) <= net) return 0;
    let lo = 0, hi = 1;
    while (bd(hi) > net) { if (hi >= 1000) return null; lo = hi; hi *= 2; }
    for (let k = 0; k < 100; k++) { const mid = (lo + hi) / 2; if (bd(mid) > net) lo = mid; else hi = mid; }
    return (lo + hi) / 2;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar, ödeme planı, toplamlar ve maliyet oranı onunla; yoksa/bozuksa
  // aşağıdaki yedek hesap. Girdi eşlemesi Calculator::formul ile aynı: boş / sonlu olmayan / 10¹⁸'i aşan sayı −1; boş tahsis → tahsis_bos = 1.
  const FR = window.Formul ? window.Formul.arac('kredi') : null;
  const us = window.Formul ? window.Formul.us : Math.pow; // PHP yedeği Us::us ile aynı algoritma (formul.js yüklüyse)
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const SAYI = ['vergiliOran', 'taksit', 'faiz', 'kkdfT', 'bsmvT', 'odeme', 'tahsis', 'tahsisNet', 'tahsisBsmvT', 'maliyet', 'ilkTaksit', 'sonTaksit'];
  const PLAN_TURLERI = ['anuite', 'esit_anapara', 'balon'];
  const bosSayi = (v) => v === null || typeof v === 'number';
  // Yayındaki formül plan türü kipinden önceki sürümse eşit anapara / balon yedek hesapla (Calculator::formulKipli ile aynı)
  const KIPLI = (() => { try { return JSON.parse(document.getElementById('formul-tanim').textContent).tanim.girdiler.some((g) => g.ad === 'plan_turu'); } catch (_) { return false; } })();
  const formul = (tutar, oran, vade, kkdf, bsmv, tahsis, tur, tahsisBinde, tahsisBsmvDahil, tahsisBsmv, planTuru, balon) => {
    if (!FR || (planTuru !== 'anuite' && !KIPLI)) return null;
    let R;
    try {
      R = FR.hesapla({ tutar: sn(tutar), oran: sn(oran), vade: sn(vade), kkdf: sn(kkdf), bsmv: sn(bsmv), tahsis: tahsis === null ? 0 : sn(tahsis), tahsis_bos: tahsis === null ? 1 : 0,
        tur, tahsis_dahil: tahsisBsmvDahil ? 1 : 0, tahsis_binde: tahsisBinde, tahsis_bsmv: tahsisBsmv, plan_turu: planTuru, balon_tutari: planTuru === 'balon' ? sn(balon) : 0 });
    } catch (e) { throw hata(e.message, e.alan || 'tutar'); }
    if (!R || !SAYI.every((k) => typeof R[k] === 'number') || typeof R.tahsisAsim !== 'boolean' || !bosSayi(R.tahsisSinir) || !bosSayi(R.aylikMaliyet) || !bosSayi(R.yillikMaliyet)
      || !R.rows || !Array.isArray(R.rows.satirlar)) return null;
    const rows = R.rows.satirlar.map((x) => ({ no: x.no, taksit: x.taksit_tutari, faiz: x.faiz, kkdf: x.kkdf_tutari, bsmv: x.bsmv_tutari, anapara: x.anapara, kalan: x.kalan_gosterim }));
    if (!rows.every((x) => Object.keys(x).every((k) => typeof x[k] === 'number'))) return null;
    return { tutar, oran, vade, kkdf, bsmv, tur, planTuru, balon: planTuru === 'balon' ? balon : null, ilkTaksit: R.ilkTaksit, sonTaksit: R.sonTaksit, vergiliOran: R.vergiliOran, taksit: R.taksit, rows, faiz: R.faiz, kkdfT: R.kkdfT, bsmvT: R.bsmvT, odeme: R.odeme,
      tahsis: R.tahsis, tahsisNet: R.tahsisNet, tahsisBsmvT: R.tahsisBsmvT, tahsisSinir: R.tahsisSinir, tahsisAsim: R.tahsisAsim, maliyet: R.maliyet,
      aylikMaliyet: R.aylikMaliyet, yillikMaliyet: R.yillikMaliyet };
  };
  // Calculator::plan ile aynı: eşit taksit dışındaki türlerde aynı kredinin eşit taksitli planıyla karşılaştırma eklenir.
  const plan = (tutar, oran, vade, kkdf, bsmv, tahsis, tur, tahsisBinde, tahsisBsmvDahil = true, tahsisBsmv = 5, planTuru = 'anuite', balon = null) => {
    planTuru = PLAN_TURLERI.includes(planTuru) ? planTuru : 'anuite';
    const r = planHesapla(tutar, oran, vade, kkdf, bsmv, tahsis, tur, tahsisBinde, tahsisBsmvDahil, tahsisBsmv, planTuru, balon);
    if (planTuru === 'anuite') return r;
    const a = planHesapla(tutar, oran, vade, kkdf, bsmv, tahsis, tur, tahsisBinde, tahsisBsmvDahil, tahsisBsmv, 'anuite', null);
    return Object.assign(r, { anuiteTaksit: a.taksit, anuiteOdeme: a.odeme, taksitFarki: C.round2(a.taksit - r.taksit), odemeFarki: C.round2(r.odeme - a.odeme) });
  };
  const planHesapla = (tutar, oran, vade, kkdf, bsmv, tahsis, tur, tahsisBinde, tahsisBsmvDahil, tahsisBsmv, planTuru, balon) => {
    const F = formul(tutar, oran, vade, kkdf, bsmv, tahsis, tur, tahsisBinde, tahsisBsmvDahil, tahsisBsmv, planTuru, balon);
    if (F) return F;
    if (tutar === null || Number.isNaN(tutar) || !(tutar > 0) || tutar > 1e12) throw hata('Kredi tutarını girin (0\'dan büyük, ondalık için virgül: 100.000,00).', 'tutar');
    if (oran === null || Number.isNaN(oran) || oran < 0 || oran > AZAMI_ORAN) throw hata('Aylık faiz oranını 0 ile 20 arasında girin (ör. 3,5).', 'oran');
    if (vade === null || vade < 1 || vade > AZAMI_VADE) throw hata('Vadeyi 1 ile 360 ay arasında tam sayı olarak girin.', 'vade');
    if (kkdf === null || Number.isNaN(kkdf) || kkdf < 0 || kkdf > 100) throw hata('KKDF oranını 0 ile 100 arasında girin.', 'kkdf');
    if (bsmv === null || Number.isNaN(bsmv) || bsmv < 0 || bsmv > 100) throw hata('BSMV oranını 0 ile 100 arasında girin.', 'bsmv');
    if (tahsis !== null && (Number.isNaN(tahsis) || tahsis < 0 || tahsis >= tutar)) throw hata('Tahsis ücreti 0 veya daha büyük ve kredi tutarından küçük olmalıdır (boş bırakılabilir).', 'tahsis');
    const b = planTuru === 'balon' ? sn(balon) : 0;
    if (planTuru === 'balon' && !(b >= 0 && b < tutar)) throw hata('Balon tutarı kredi tutarından küçük olmalıdır.', 'balon');
    if (planTuru === 'balon' && vade < 2) throw hata('Balon ödemeli planda vade en az 2 ay olmalıdır.', 'vade');
    const esit = planTuru === 'esit_anapara';
    const r = oran / 100, i = r * (1 + (kkdf + bsmv) / 100);
    const taksit = esit ? 0 : planTuru === 'balon' ? C.round2(i > 0 ? (tutar - b / us(1 + i, vade)) * i / (1 - us(1 + i, -vade)) : (tutar - b) / vade)
      : C.round2(i > 0 ? tutar * i / (1 - us(1 + i, -vade)) : tutar / vade);
    const rows = []; let kalan = tutar;
    for (let k = 1; k <= vade; k++) {
      const faiz = C.round2(kalan * r), kk = C.round2(faiz * kkdf / 100), bs = C.round2(faiz * bsmv / 100);
      const ana = k === vade ? C.round2(kalan) : (esit ? C.round2(tutar / vade) : C.round2(taksit - faiz - kk - bs));
      const tk = k === vade || esit ? C.round2(ana + faiz + kk + bs) : taksit;
      kalan = C.round2(kalan - ana);
      rows.push({ no: k, taksit: tk, faiz, kkdf: kk, bsmv: bs, anapara: ana, kalan: Math.max(0, kalan) });
    }
    const sum = (key) => C.round2(rows.reduce((t, x) => t + x[key], 0));
    // Ödenen (BSMV dahil) ve BSMV hariç tahsis tutarı; binde sınırı BSMV hariç tutarla karşılaştırılır (TCMB 2020/7 md. 10/1).
    const giris = tahsis === null ? 0 : tahsis;
    const th = tahsisBsmvDahil ? giris : C.round2(giris * (1 + tahsisBsmv / 100)), thNet = tahsisBsmvDahil ? C.round2(giris / (1 + tahsisBsmv / 100)) : giris;
    const sinir = (tur === 'tuketici' || tur === 'konut') ? C.round2(tutar * tahsisBinde / 1000) : null;
    const odeme = sum('taksit'), m = maliyetOrani(tutar - th, rows.map((x) => x.taksit));
    return {
      tutar, oran, vade, kkdf, bsmv, tur, planTuru, balon: planTuru === 'balon' ? balon : null, ilkTaksit: rows[0].taksit, sonTaksit: rows[vade - 1].taksit,
      vergiliOran: i * 100, taksit: esit ? rows[0].taksit : taksit, rows, faiz: sum('faiz'), kkdfT: sum('kkdf'), bsmvT: sum('bsmv'), odeme,
      tahsis: th, tahsisNet: thNet, tahsisBsmvT: C.round2(th - thNet), tahsisSinir: sinir, tahsisAsim: sinir !== null && thNet > sinir + 0.004, maliyet: C.round2(odeme - tutar + th), aylikMaliyet: m === null ? null : m * 100, yillikMaliyet: m === null ? null : (us(1 + m, 12) - 1) * 100,
    };
  };

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const bos = () => {
    ['taksit', 'tutar', 'vergiliOran', 'faiz', 'kkdfT', 'bsmvT', 'odeme', 'tahsis', 'tahsisNet', 'maliyet', 'yillikMaliyet', 'kkdfOran', 'bsmvOran'].forEach((k) => out(k, '—'));
    root.querySelector('[data-o="tahsisUyari"]').hidden = true; body.replaceChildren(); wrap.hidden = true; last = null;
    root.querySelectorAll('[data-kip]').forEach((x) => { x.hidden = true; });
  };
  const fail = (e) => {
    bos(); err.textContent = e.message; err.hidden = false;
    const x = e.alan && f.elements[e.alan];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'kredi-hata-js'); }
  };

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    clear();
    const tur = ['tuketici', 'konut', 'ticari', 'ozel'].includes(radio('tur')) ? radio('tur') : 'tuketici';
    const konutVar = tur === 'konut' && !!(f.konut_var && f.konut_var.checked);
    const p = param(), vg = vergiler(tur, p, konutVar);
    root.querySelector('[data-ozel]').hidden = vg !== null;
    { const kw = root.querySelector('[data-konut]'); if (kw) kw.hidden = tur !== 'konut'; }
    const pt = PLAN_TURLERI.includes(radio('plan')) ? radio('plan') : 'anuite';
    root.querySelector('[data-balon]').hidden = pt !== 'balon';
    root.querySelector('[data-o="balonUyari"]').hidden = !(pt === 'balon' && (tur === 'tuketici' || tur === 'konut'));
    out('taksitEtiket', pt === 'esit_anapara' ? 'İlk taksit' : pt === 'balon' ? 'Aylık taksit (son taksit hariç)' : 'Aylık taksit');
    if (!f.tutar.value.trim()) return bos();
    const vs = f.vade.value.trim(), vade = /^\d{1,4}$/.test(vs) ? parseInt(vs, 10) : (vs === '' ? null : -1);
    try {
      const r = plan(C.num(f.tutar.value), C.num(f.oran.value), vade, vg ? vg[0] : C.num(f.kkdf.value), vg ? vg[1] : C.num(f.bsmv.value), C.num(f.tahsis.value), tur, p.tahsisBinde, radio('tahsis_bsmv') !== 'haric', tahsisBsmvOrani(tur, p, konutVar),
        pt, pt === 'balon' ? C.num(f.balon.value) : null);
      ['taksit', 'tutar', 'faiz', 'kkdfT', 'bsmvT', 'odeme', 'tahsis', 'tahsisNet', 'maliyet'].forEach((k) => out(k, money(r[k])));
      out('vergiliOran', pct(r.vergiliOran, 4)); out('yillikMaliyet', r.yillikMaliyet === null ? 'hesaplanamadı' : pct(r.yillikMaliyet)); out('kkdfOran', pct(r.kkdf)); out('bsmvOran', pct(r.bsmv));
      root.querySelector('[data-o="tahsisUyari"]').hidden = !r.tahsisAsim;
      const kip = r.planTuru !== 'anuite';
      root.querySelectorAll('[data-kip]').forEach((x) => { x.hidden = !kip; });
      if (kip) {
        out('ilkSon', C.tl(r.ilkTaksit) + ' / ' + C.tl(r.sonTaksit) + '\u00a0TL'); out('anuiteTaksit', money(r.anuiteTaksit));
        out('odemeFarki', (r.odemeFarki > 0 ? '+' : '') + money(r.odemeFarki));
      }
      out('tahsisSinir', r.tahsisSinir === null ? '' : C.tl(r.tahsisSinir) + '\u00a0TL'); out('tahsisNet2', C.tl(r.tahsisNet) + '\u00a0TL');
      body.replaceChildren(...r.rows.map((x) => {
        const tr = document.createElement('tr');
        tr.append(C.td(String(x.no)), ...['taksit', 'faiz', 'kkdf', 'bsmv', 'anapara', 'kalan'].map((k) => C.td(C.tl(x[k]), 'r')));
        return tr;
      }));
      wrap.hidden = false; last = r;
    } catch (e) { if (e.alan) fail(e); else throw e; }
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  const csvBtn = document.querySelector('[data-plan-wrap] [data-csv]');
  if (csvBtn) csvBtn.addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('kredi-odeme-plani.csv', [['Taksit', 'Taksit tutarı', 'Faiz', 'KKDF', 'BSMV', 'Anapara', 'Kalan anapara'],
      ...last.rows.map((x) => [x.no, C.tl(x.taksit), C.tl(x.faiz), C.tl(x.kkdf), C.tl(x.bsmv), C.tl(x.anapara), C.tl(x.kalan)])]);
  });
  if (f.tutar.value) calc();
});
