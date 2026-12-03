/* Mazeret izni — yayındaki formülle anında hesap (girdi eşlemesi App\Tools\Mazeretizni\Calculator::sorgu/formulGirdisi ile aynı; tam gün
   resmî tatiller #mazeretizni-js'ten). Formül yoksa / bozuksa / yıl tatil verisi dışındaysa form POST ile sunucuda hesaplanır. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-mazeretizni]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  const kutu = root.querySelector('[data-kullanilan]'), otKutu = root.querySelector('[data-olaytarihi]');
  const kGoster = () => { kutu.hidden = f.olay.value !== 'engelli_cocuk'; otKutu.hidden = !['babalik', 'koruyucu_aile'].includes(f.olay.value); };
  f.olay.addEventListener('change', kGoster);
  kGoster();
  if (!window.Formul) return;
  const FR = window.Formul.arac('mazeretizni');
  if (!FR) return;
  const DH = window.Formul.DogrulamaHatasi;
  let J = {}; try { J = JSON.parse(document.getElementById('mazeretizni-js').textContent); } catch (_) { J = {}; }
  const TATIL = J.TATIL || {}, BAYRAM = J.BAYRAM || [];
  const GUN = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const tarihOk = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s) && C.date(s) !== null && +s.slice(0, 4) >= 1900 && +s.slice(0, 4) <= 2200;
  const D = (t) => t.slice(8, 10) + '.' + t.slice(5, 7) + '.' + t.slice(0, 4) + ' ' + GUN[C.date(t).getUTCDay()];
  const bicim = { tarih: D, gun: (v) => C.fmt(v, 0) + ' gün' };
  const yaz = (R, g) => {
    root.querySelectorAll('[data-o]').forEach((el) => {
      const v = R ? R[el.dataset.o] : null;
      el.textContent = v === null || v === undefined ? '—' : bicim[el.dataset.f](v);
    });
    root.querySelector('[data-eski]').hidden = !(R && g.statu === 'isci' && g.olay === 'babalik' && g.olay_tarihi < '2026-05-01');
    root.querySelector('[data-ucretsiz]').hidden = !(R && R.ucretsiz);
    root.querySelector('[data-sunucu]').hidden = true;
    root.querySelector('[data-amir]').hidden = !(R && g.olay === 'amir_takdiri');
    const y = R ? +g.bas.slice(0, 4) : 0;
    root.querySelector('[data-bayram]').hidden = !(R && (!BAYRAM.includes(String(y)) || !BAYRAM.includes(String(y + 1))));
  };
  const calc = () => {
    C.clearErrors(f);
    const bas = f.bas.value;
    if (!bas) { yaz(null); return true; }
    let R, g;
    try {
      if (!tarihOk(bas)) throw new DH('İzin başlangıç tarihini 2016 ile 2100 yılları arasında geçerli bir tarih olarak seçin.', 'bas');
      const y = +bas.slice(0, 4);
      if (!TATIL[String(y)] || !TATIL[String(y + 1)]) {
        // Tatil verisi tarayıcıda yok: yıl doğrulaması formülde, hesap sunucuda
        if (y < 2016 || y > 2100) throw new DH('İzin başlangıç tarihini 2016 ile 2100 yılları arasında geçerli bir tarih olarak seçin.', 'bas');
        yaz(null); root.querySelector('[data-sunucu]').hidden = false; return false;
      }
      const ot = f.olay_tarihi.value;
      if (ot !== '' && !tarihOk(ot)) throw new DH('Olay tarihini (doğum ya da çocuğun teslimi) 2016 ile 2100 yılları arasında geçerli bir tarih olarak girin ya da boş bırakın.', 'olay_tarihi');
      const k = f.kullanilan.value.trim() === '' ? 0 : C.num(f.kullanilan.value);
      g = { statu: radio('statu') === 'memur' ? 'memur' : 'isci', olay: f.olay.value, bas, olay_tarihi: ot || bas, kip: radio('kip') === 'isgunu' ? 'isgunu' : 'takvim',
        cumartesi: f.cumartesi.checked ? 1 : 0, kullanilan: k !== null && Number.isFinite(k) && Math.abs(k) <= 1e18 ? k : -1,
        tatiller: TATIL[String(y)].concat(TATIL[String(y + 1)]).map((t) => ({ tarih: t })) };
      R = FR.hesapla(g);
    } catch (e) {
      if (!(e instanceof DH)) throw e;
      yaz(null); C.markErrors(f, (e.alan || 'bas').split(',').filter(Boolean), e.message); return true;
    }
    if (!R) { yaz(null); return false; }
    yaz(R, g);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
