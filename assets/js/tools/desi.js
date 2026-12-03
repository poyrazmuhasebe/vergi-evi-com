/* Desi hesaplama — yayındaki formülle anında hesap (girdi eşlemesi App\Tools\Desi\Calculator::sorgu/formulGirdisi ile aynı).
   Formül yoksa / bozuksa / sunucuya bırakıldıysa form POST ile sunucuda hesaplanır (koddaki yedek hesap). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-desi]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  const ozelKutu = root.querySelector('[data-ozel]');
  const yuvKutu = root.querySelector('[data-yuvarlama]');
  let J = {}; try { J = JSON.parse(document.getElementById('desi-js').textContent); } catch (_) { J = {}; }
  const SECENEK = J.SECENEK || [];
  // Seçili hazır seçeneğin türü: desi | kg (hacimsel ağırlık) | iata (kg + IATA TACT 3.9.4 yuvarlaması; Calculator::sorgu ile aynı)
  const tur = () => { if (f.bolen.value === 'ozel') return 'desi'; const o = SECENEK.find((x) => x[0] === f.bolen.value) || SECENEK[0]; return (o && o[2]) || 'desi'; };
  const ozelGoster = () => { ozelKutu.hidden = f.bolen.value !== 'ozel'; yuvKutu.disabled = tur() === 'iata'; };
  f.bolen.addEventListener('change', ozelGoster);
  ozelGoster();
  if (!window.Formul) return;
  const FR = window.Formul.arac('desi');
  if (!FR) return;
  const DH = window.Formul.DogrulamaHatasi;
  // Yayındaki formül "iata" yuvarlamasını tanımıyorsa (eski / panelde değiştirilmiş sürüm) IATA seçeneğinde hesap sunucuya bırakılır (Calculator::formulIataBilir)
  let iataBilir = false;
  try {
    const T = JSON.parse(document.getElementById('formul-tanim').textContent).tanim;
    iataBilir = ((T.girdiler || []).find((x) => x.ad === 'yuvarlama') || {}).secenekler.includes('iata');
  } catch (_) { iataBilir = false; }
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const sn = (x) => (x !== null && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const NOT = ' Desi için resmî bir standart yoktur; bölen ve yuvarlama kargo firmasının tarifesine göre değişir, faturadaki değer esastır. Bilgilendirme amaçlıdır.';
  const bicim = {
    cm3: (v) => C.fmt(v, 0) + ' cm³', m3: (v) => C.fmt(v, 4) + ' m³', sayi: (v) => C.fmt(v, 2), kg: (v) => C.fmt(v, 2) + ' kg',
  };
  const notMetni = (R) => (R.desiEsas
    ? (R.birim === 'kg' ? 'Hacimsel ağırlık gerçek ağırlıktan büyük ya da eşit olduğu için ücret hacimsel ağırlık üzerinden hesaplanır.' : 'Desi gerçek ağırlıktan büyük ya da eşit olduğu için ücret desi üzerinden hesaplanır.')
    : (R.birim === 'kg' ? 'Gerçek ağırlık hacimsel ağırlıktan büyük olduğu için ücret gerçek ağırlık üzerinden hesaplanır.' : 'Gerçek ağırlık desiden büyük olduğu için ücret kilogram üzerinden hesaplanır.'));
  const yaz = (R) => {
    root.querySelectorAll('[data-o]').forEach((el) => {
      const k = el.dataset.o, b = el.dataset.f;
      if (b === 'not') {
        el.textContent = (R ? notMetni(R) : '').concat(NOT).trim();
      } else if (b === 'esas') {
        el.textContent = R ? C.fmt(R.esas, 2) + (R.desiEsas ? ' ' + R.birim : ' kg') : '—';
      } else if (b === 'desi') {
        el.textContent = R && typeof R[k] === 'number' ? C.fmt(R[k], 2) + ' ' + R.birim : '—';
      } else if (k === 'adet') {
        el.textContent = R ? C.fmt(R.adet, 0) : '1';
      } else {
        el.textContent = R && typeof R[k] === 'number' ? bicim[b](R[k]) : '—';
      }
    });
    root.querySelector('[data-buyuk]').hidden = !(R && R.buyukOlcu);
    root.querySelector('[data-iata]').hidden = !(R && R.yuvarlama === 'iata');
  };
  const girdi = () => {
    const y = tur() === 'iata' ? 'iata' : radio('yuvarlama');
    let bolen;
    if (f.bolen.value === 'ozel') bolen = C.num(f.ozel_bolen.value);
    else { const o = SECENEK.find((x) => x[0] === f.bolen.value); bolen = o ? o[1] : (SECENEK[0] ? SECENEK[0][1] : null); }
    const ag = C.num(f.agirlik.value);
    return { en: sn(C.num(f.en.value)), boy: sn(C.num(f.boy.value)), yukseklik: sn(C.num(f.yukseklik.value)), agirlik: ag === null ? 0 : sn(ag),
      adet: sn(C.num(f.adet.value.trim() || '1')), bolen: sn(bolen), yuvarlama: ['tam', 'yarim', 'yok', 'iata'].includes(y) ? y : 'tam' };
  };
  const calc = () => {
    C.clearErrors(f);
    if (!f.en.value.trim() && !f.boy.value.trim() && !f.yukseklik.value.trim()) { yaz(null); return true; }
    const g = girdi();
    if (g.yuvarlama === 'iata' && !iataBilir) { yaz(null); return false; }
    let R;
    try { R = FR.hesapla(g); } catch (e) {
      if (!(e instanceof DH)) throw e;
      yaz(null); C.markErrors(f, (e.alan || 'en').split(',').filter(Boolean), e.message); return true;
    }
    if (!R) { yaz(null); return false; }
    yaz(Object.assign({}, R, { bolen: g.bolen, adet: g.adet, yuvarlama: g.yuvarlama, birim: tur() === 'desi' ? 'desi' : 'kg' }));
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
