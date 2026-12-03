/* Mevduat Faizi Hesaplama — app/tools/mevduat/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-mevduat]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('mevduat-js').textContent); } catch (_) { J = {}; }
  const VARS = J.VARSAYILAN || {}, KEY = J.ANAHTAR || {}, DILIM_AD = J.DILIM_AD || {};
  const AZAMI_GUN = 3650;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const fmt = (n) => C.tl(n, 2).replace(/0+$/, '').replace(/,$/, '');
  const pct = (n) => '%' + fmt(n);
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };

  // Calculator::parametreler karşılığı (seçili dönem paketi calc-kit tarafından güncellenir)
  const param = () => {
    const p = {};
    Object.keys(KEY).forEach((k) => {
      const raw = String(C.params[KEY[k]] ?? VARS[k]).trim(), v = /^\d+\.\d{1,2}$/.test(raw) ? parseFloat(raw) : C.num(raw);
      p[k] = v !== null && Number.isFinite(v) && v >= 0 && v <= 100 ? v : VARS[k];
    });
    return p;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar ve hesap onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  // Girdi eşlemesi Calculator::formul ile aynı: boş / sonlu olmayan / 10¹⁸'i aşan sayı −1; boş stopaj → stopaj_bos = 1.
  const FR = window.Formul ? window.Formul.arac('mevduat') : null;
  const us = window.Formul ? window.Formul.us : Math.pow; // PHP yedeği Us::us ile aynı algoritma (formul.js yüklüyse)
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const SAYI = ['stopajOran', 'brut', 'stopaj', 'net', 'vadeSonu', 'netYillik', 'netBilesik', 'gunluk'];
  const formul = (tutar, oran, gun, tur, dilim, stopaj, p) => {
    if (!FR) return null;
    let R;
    try {
      R = FR.hesapla({ tutar: sn(tutar), oran: sn(oran), gun: sn(gun), tur, dilim, stopaj: stopaj === null ? 0 : sn(stopaj), stopaj_bos: stopaj === null ? 1 : 0,
        oran_6ay: p['6ay'], oran_1yil: p['1yil'], oran_uzun: p.uzun, oran_doviz: p.doviz });
    } catch (e) { throw hata(e.message, e.alan || 'tutar'); }
    if (!R || !SAYI.every((k) => typeof R[k] === 'number') || !['tl', 'doviz', 'diger'].includes(R.tur) || !DILIM_AD[R.dilim]
      || !['elle', 'doviz', 'tl'].includes(R.kaynak) || typeof R.sinirda !== 'boolean') return null;
    return { tutar, oran, gun, tur: R.tur, dilim: R.dilim, stopajOran: R.stopajOran, kaynak: R.kaynak, sinirda: R.sinirda, brut: R.brut, stopaj: R.stopaj,
      net: R.net, vadeSonu: R.vadeSonu, netYillik: R.netYillik, netBilesik: R.netBilesik, gunluk: R.gunluk };
  };
  const dilimBul = (g) => (g <= 182 ? '6ay' : (g <= 365 ? '1yil' : 'uzun'));
  const hesapla = (tutar, oran, gun, tur, dilim, stopaj, p) => {
    const F = formul(tutar, oran, gun, tur, dilim, stopaj, p);
    if (F) return F;
    if (tutar === null || Number.isNaN(tutar) || !(tutar > 0) || tutar > 1e13) throw hata('Mevduat tutarını girin (0\'dan büyük, ondalık için virgül: 250.000,00).', 'tutar');
    if (oran === null || Number.isNaN(oran) || oran < 0 || oran > 1000) throw hata('Yıllık brüt faiz oranını girin (0 ile 1.000 arasında).', 'oran');
    if (gun === null || Number.isNaN(gun) || gun < 1 || gun > AZAMI_GUN || Math.floor(gun) !== gun) throw hata('Vadeyi 1 ile 3.650 gün arasında tam sayı olarak girin.', 'gun');
    if (stopaj !== null && (Number.isNaN(stopaj) || stopaj < 0 || stopaj > 100)) throw hata('Stopaj oranı 0 ile 100 arasında olmalıdır (boş bırakılırsa otomatik belirlenir).', 'stopaj');
    if (tur === 'diger' && stopaj === null) throw hata('"Diğer" hesap türünde stopaj oranını girin.', 'stopaj');
    const d = DILIM_AD[dilim] ? dilim : dilimBul(gun);
    let s, kaynak;
    if (stopaj !== null) { s = stopaj; kaynak = 'elle'; } else if (tur === 'doviz') { s = p.doviz; kaynak = 'doviz'; } else { s = p[d]; kaynak = 'tl'; }
    const brut = C.round2(tutar * oran * gun / 36500), kes = C.round2(brut * s / 100), net = brut - kes;
    return {
      tutar, oran, gun, tur, dilim: d, stopajOran: s, kaynak,
      sinirda: dilim === 'oto' && tur === 'tl' && stopaj === null && ((gun >= 180 && gun <= 185) || (gun >= 364 && gun <= 367)),
      brut, stopaj: kes, net, vadeSonu: tutar + net,
      netYillik: net / tutar * 36500 / gun, netBilesik: (us(1 + net / tutar, 365 / gun) - 1) * 100, gunluk: net / gun,
    };
  };

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e) => {
    err.textContent = e.message; err.hidden = false;
    const x = e.alan && f.elements[e.alan];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'mevduat-hata-js'); }
  };

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    clear();
    const tur = ['tl', 'doviz', 'diger'].includes(radio('tur')) ? radio('tur') : 'tl', doviz = tur === 'doviz';
    const b = root.querySelector('[data-birim]'); if (b) b.textContent = doviz ? 'Döviz' : 'TL';
    const money = (n) => C.tl(C.round2(n)) + (doviz ? '' : '\u00a0TL');
    const bos = () => { ['net', 'tutar', 'brut', 'stopaj', 'net2', 'vadeSonu', 'gunluk', 'netYillik', 'netBilesik', 'stopajOran'].forEach((k) => out(k, '—')); out('kaynak', 'Brüt faiz = tutar × oran × gün / 36.500.'); root.querySelector('[data-o="sinir"]').hidden = true; };
    if (!f.tutar.value.trim()) return bos();
    const gs = f.gun.value.trim(), gun = /^\d{1,5}$/.test(gs) ? parseInt(gs, 10) : (gs === '' ? null : NaN);
    try {
      const r = hesapla(C.num(f.tutar.value), C.num(f.oran.value), gun, tur, f.dilim.value, C.num(f.stopaj.value), param());
      ['net', 'tutar', 'brut', 'stopaj', 'vadeSonu', 'gunluk'].forEach((k) => out(k, money(r[k])));
      out('net2', money(r.net)); out('stopajOran', pct(r.stopajOran)); out('netYillik', pct(r.netYillik)); out('netBilesik', pct(r.netBilesik));
      const ad = r.kaynak === 'elle' ? 'elle girilen oran' : (r.kaynak === 'doviz' ? 'döviz mevduatı' : 'TL, ' + DILIM_AD[r.dilim]);
      out('kaynak', 'Uygulanan stopaj: ' + pct(r.stopajOran) + ' (' + ad + '). Brüt faiz = tutar × oran × gün / 36.500.');
      root.querySelector('[data-o="sinir"]').hidden = !r.sinirda;
    } catch (e) { if (e.alan) { bos(); fail(e); } else throw e; }
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.tutar.value) calc();
});
