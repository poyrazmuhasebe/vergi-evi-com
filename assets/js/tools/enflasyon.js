/* Enflasyon Hesaplama — app/tools/enflasyon/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-enflasyon]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('enflasyon-js').textContent); } catch (_) { J = {}; }
  const TAB = J.tablolar || { tufe: {}, yiufe: {} }, AYLAR = J.aylar || [], KISA = J.kisa || {}, YTL = J.ytl || '2005-01';
  const ALAN = { 1: 'tutar', 2: 'bas_ay', 3: 'bit_ay', 4: 'getiri' };
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const show = (k, on) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.hidden = !on; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const tlx = (n) => (n === null ? '—' : C.tl(C.round2(n)) + '\u00a0TL');
  const pct = (n) => (n === null ? '—' : '%' + C.fmt(n, 2));
  const label = (ym) => AYLAR[parseInt(ym.slice(5, 7), 10) - 1] + ' ' + ym.slice(0, 4);
  const ayKodu = (y, a) => {
    if (!/^\d{4}$/.test(y) || !/^\d{1,2}$/.test(a) || +a < 1 || +a > 12) return null;
    const ym = y + '-' + String(+a).padStart(2, '0');
    return +y >= 1990 && +y <= 2100 ? ym : null;
  };
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  // Calculator::formulGirdisi karşılığı
  const girdi = (tutar, bas, bit, getiri, tab) => ({
    tutar: sn(tutar),
    bas_yil: bas === null ? 0 : +bas.slice(0, 4), bas_ay: bas === null ? 0 : +bas.slice(5, 7),
    bit_yil: bit === null ? 0 : +bit.slice(0, 4), bit_ay: bit === null ? 0 : +bit.slice(5, 7),
    endeks_bas: bas !== null && Object.prototype.hasOwnProperty.call(tab, bas) ? tab[bas] : 0,
    endeks_bit: bit !== null && Object.prototype.hasOwnProperty.call(tab, bit) ? tab[bit] : 0,
    getiri_var: getiri === null ? 0 : 1,
    getiri: getiri === null ? 0 : (Number.isNaN(getiri) ? -1000 : (Number.isFinite(getiri) ? Math.max(-1e15, Math.min(1e15, getiri)) : -1000)),
  });
  const FR = window.Formul ? window.Formul.arac('enflasyon') : null;
  const us = window.Formul ? window.Formul.us : Math.pow; // PHP yedeği Us::us ile aynı algoritma (formul.js yüklüyse)
  const SAYI = ['katsayi', 'guncel', 'fark', 'enflasyon', 'alimGucuKaybi', 'aySayisi', 'yillik', 'reel'];
  const hesapla = (g) => {
    if (FR) {
      let R;
      try { R = FR.hesapla(g); } catch (e) { throw hata(e.message, e.alan || 'tutar'); }
      if (R && SAYI.every((k) => typeof R[k] === 'number')) return R;
    }
    if (!(g.tutar > 0) || g.tutar > 1e13) throw hata('Tutarı girin (0\'dan büyük, ondalık için virgül: 10.000,00).', ALAN[1]);
    if (!(g.endeks_bas > 0)) throw hata('Başlangıç ayının endeksi tabloda yok; yayımlanmış bir ay seçin.', ALAN[2]);
    if (!(g.endeks_bit > 0)) throw hata('Bitiş ayının endeksi tabloda yok (henüz yayımlanmamış olabilir); yayımlanmış bir ay seçin.', ALAN[3]);
    if (g.getiri_var === 1 && !(g.getiri > -100 && g.getiri <= 10000)) throw hata('Zam ya da getiri oranı -100 ile 10.000 arasında olmalıdır (%-100 hariç).', ALAN[4]);
    const k = g.endeks_bit / g.endeks_bas, guncel = C.round2(g.tutar * k), ay = (g.bit_yil - g.bas_yil) * 12 + g.bit_ay - g.bas_ay;
    return {
      katsayi: k, guncel, fark: guncel - g.tutar, enflasyon: (k - 1) * 100, alimGucuKaybi: (1 - 1 / k) * 100, aySayisi: ay,
      yillik: ay >= 12 ? (us(k, 12 / ay) - 1) * 100 : 0, reel: g.getiri_var === 1 ? ((1 + g.getiri / 100) / k - 1) * 100 : 0,
    };
  };
  const yayim = (ym, tab) => {
    const keys = Object.keys(tab).sort(), son = keys[keys.length - 1];
    if (!ym || !son || ym <= son) return '';
    const n = parseInt(son.slice(0, 4), 10) * 12 + parseInt(son.slice(5, 7), 10); // sonraki ay (0 tabanlı +1)
    const sonraki = Math.floor(n / 12) + '-' + String(n % 12 + 1).padStart(2, '0');
    const d = new Date(Date.UTC(+sonraki.slice(0, 4), n % 12 + 1, 3)), w = d.getUTCDay() || 7; // izleyen ayın 3'ü
    if (w >= 6) d.setUTCDate(d.getUTCDate() + 8 - w);
    return ' Tablodaki son veri ' + label(son) + '. ' + label(sonraki) + ' verisi ' + C.fd(d) + ' tarihinde (beklenen) yayımlanır.';
  };
  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e, ek) => {
    err.textContent = e.message + (ek || ''); err.hidden = false;
    f.querySelectorAll('[name="' + e.alan + '"]' + (e.alan.endsWith('_ay') ? ', [name="' + e.alan.replace('_ay', '_yil') + '"]' : '')).forEach((x) => {
      x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'enflasyon-hata-js');
    });
  };
  const bos = () => {
    ['guncel', 'tutar', 'fark', 'katsayi', 'enflasyon', 'alimGucuKaybi', 'yillik', 'reel'].forEach((k) => out(k, '—'));
    out('endeksNot', ''); show('ters', false); show('ytl', false); out('baslik', 'Güncel tutar');
  };
  const calc = () => {
    if (FR && FR.sunucuda) return;
    clear();
    if (!f.tutar.value.trim()) return bos();
    const endeks = radio('endeks') === 'yiufe' ? 'yiufe' : 'tufe', tab = TAB[endeks] || {};
    const bas = ayKodu(f.bas_yil.value, f.bas_ay.value), bit = ayKodu(f.bit_yil.value, f.bit_ay.value);
    const gs = f.getiri.value.trim(), getiri = gs === '' ? null : C.num(gs);
    const tutar = C.num(f.tutar.value), g = girdi(tutar, bas, bit, getiri, tab);
    try {
      const r = hesapla(g), ay = r.aySayisi;
      out('baslik', ay < 0 ? 'Geçmiş değeri' : 'Güncel tutar');
      out('guncel', tlx(r.guncel)); out('tutar', tlx(tutar)); out('fark', tlx(r.fark)); out('katsayi', C.fmt(r.katsayi, 6));
      out('enflasyon', pct(r.enflasyon)); out('alimGucuKaybi', pct(r.alimGucuKaybi)); out('yillik', ay >= 12 ? pct(r.yillik) : '—');
      out('reel', getiri === null ? '—' : pct(r.reel));
      out('endeksNot', KISA[endeks] + ': ' + label(bas) + ' = ' + C.fmt(g.endeks_bas, 6) + ', ' + label(bit) + ' = ' + C.fmt(g.endeks_bit, 6) + '; ' + Math.abs(ay) + ' ay.');
      show('ters', ay < 0); show('ytl', bas < YTL || bit < YTL);
    } catch (e) {
      if (!e.alan) throw e;
      bos(); fail(e, e.alan === 'bit_ay' ? yayim(bit, tab) : '');
    }
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.tutar.value) calc();
});
