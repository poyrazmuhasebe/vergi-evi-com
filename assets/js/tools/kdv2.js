/* KDV-2 ve yurt dışı hizmet stopajı — app/tools/kdv2/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-kdv2]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['tablo_orani', 'stopaj_orani', 'tutar_tl', 'brut', 'stopaj', 'karsi_tarafa', 'kdv2', 'toplam_odeme'];
  const TURLER = { sm_kurum: 'kdv2_stopaj_serbest_meslek_kurum', gh_kurum: 'kdv2_stopaj_gayrimaddi_kurum', reklam_kurum: 'kdv2_stopaj_reklam_kurum',
    kira_kurum: 'kdv2_stopaj_kira_kurum', sm_gercek: 'kdv2_stopaj_serbest_meslek_gercek', diger: null, ozel: null };
  const VARSAYILAN = { kdv2_stopaj_serbest_meslek_kurum: 20, kdv2_stopaj_gayrimaddi_kurum: 20, kdv2_stopaj_reklam_kurum: 15, kdv2_stopaj_kira_kurum: 20, kdv2_stopaj_serbest_meslek_gercek: 20 };
  const r2 = C.round2;
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(/,/g, '.'); return /^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?$/.test(v) && Number.isFinite(Number(v)) ? Number(v) : d; };
  const sayi = (s, bos) => { s = s.trim(); if (s === '') return bos; const x = C.num(s); return typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -2; };

  // Calculator::girdi
  const girdi = () => {
    const kdv = C.num(f.kdv.value), kdvOk = kdv !== null && Number.isFinite(kdv) && [0, ...C.kdvOranlari()].includes(kdv);
    const tutar = sayi(f.tutar.value, -1), kur = sayi(f.kur.value, 1);
    return {
      tur: Object.prototype.hasOwnProperty.call(TURLER, f.tur.value) ? f.tur.value : 'gh_kurum', tutar_turu: radio('tutar_turu') === 'net' ? 'net' : 'brut',
      tutar: tutar === -2 ? -1 : tutar, stopaj_girilen: sayi(f.stopaj.value, -1), kur: kur === -2 ? -1 : kur, kdv_orani: kdvOk ? kdv : -1,
      faydalanma: f.faydalanma.checked ? 'evet' : 'hayir',
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };
  const params = () => { const p = {}; Object.keys(VARSAYILAN).forEach((k) => { p[k] = sp(k, VARSAYILAN[k]); }); return p; };

  // Calculator::kod (yedek hesap)
  const kod = (g, p) => {
    if (!(g.tutar > 0 && g.tutar <= 1e12)) hata('Tutarı girin; 0\'dan büyük olmalı.', 'tutar');
    if (!(g.kur > 0 && g.kur <= 1e6)) hata('Kuru girin; 0\'dan büyük olmalı (TL ödemede boş bırakın).', 'kur');
    if (g.tur === 'ozel' && g.stopaj_girilen === -1) hata('Stopaj oranını girin (anlaşma veya özel oran).', 'stopaj');
    if (!(g.stopaj_girilen === -1 || (g.stopaj_girilen >= 0 && g.stopaj_girilen < 100))) hata('Stopaj oranı %0 ile %99,99 arasında olmalı.', 'stopaj');
    if (!(g.kdv_orani >= 0 && g.kdv_orani <= 100)) hata('KDV oranını listeden seçin.', 'kdv');
    const anahtar = TURLER[g.tur], tablo = anahtar === null ? 0 : p[anahtar], oran = (g.stopaj_girilen >= 0 ? g.stopaj_girilen : tablo) + 0;
    const tl = r2(g.tutar * g.kur), net = g.tutar_turu === 'net', brut = net ? r2(tl / (1 - oran / 100)) : tl;
    const stopaj = net ? r2(brut - tl) : r2(brut * oran / 100), karsi = r2(brut - stopaj), kdv2 = g.faydalanma === 'evet' ? r2(brut * g.kdv_orani / 100) : 0;
    return { tablo_orani: tablo, stopaj_orani: oran, tutar_tl: tl, brut, stopaj, karsi_tarafa: karsi, kdv2, toplam_odeme: r2(karsi + stopaj + kdv2) };
  };

  const FR = window.Formul ? window.Formul.arac('kdv2') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'tutar').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const n = [];
    if (g.faydalanma === 'hayir') n.push('Hizmetten tamamen yurt dışında yararlanılıyorsa KDV-2 doğmaz (KDVK md. 6/b); vergi kesintisi yükümlülüğü ayrıca değerlendirilir.');
    if (g.tutar_turu === 'net') n.push('Stopajı siz üstlendiğiniz için brüt bedel, karşı tarafa ödenecek net tutardan hesaplandı; KDV-2 matrahı stopaj dahil brüt bedeldir.');
    if (g.tur === 'diger') n.push('Ticari kazanç niteliğindeki hizmetlerde (bulut barındırma, kargo vb.) dar mükellef kurumdan genellikle vergi kesintisi yapılmaz; ödemenin niteliğini kontrol edin.');
    else if (g.tur !== 'ozel' && g.stopaj_girilen >= 0 && r.stopaj_orani > r.tablo_orani) n.push('Girdiğiniz oran iç mevzuattaki %' + C.fmt(r.tablo_orani) + ' oranından yüksek. Anlaşmalar iç mevzuat oranını artırmaz; oranı kontrol edin.');
    if (g.stopaj_girilen >= 0 && r.stopaj_orani < r.tablo_orani) n.push('Anlaşma (ÇVÖA) oranı için karşı tarafın mukimlik belgesi gerekir.');
    return n;
  };

  const calc = () => {
    C.clearErrors(f);
    ['tutar_tl', 'brut', 'stopaj', 'karsi_tarafa', 'kdv2', 'kdv2b', 'toplam_odeme', 'stopaj_orani'].forEach((k) => out(k, '—'));
    notlar.replaceChildren();
    if (f.tutar.value.trim() === '') return;
    const g = girdi();
    let r;
    try { r = formul(g) || kod(g, params()); } catch (e) { C.markErrors(f, e.alan || 'tutar', e.message); return; }
    ['tutar_tl', 'brut', 'stopaj', 'karsi_tarafa', 'kdv2', 'toplam_odeme'].forEach((k) => out(k, money(r[k])));
    out('kdv2b', money(r.kdv2));
    out('stopaj_orani', C.pct(r.stopaj_orani));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.tutar.value) calc();
})();
