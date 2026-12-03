/* Doğum izni planı — yayındaki formülle anında hesap (girdi eşlemesi Calculator::sorgu/formulGirdisi ile aynı).
   Formül yoksa / bozuksa / sunucuya bırakıldıysa form POST ile sunucuda hesaplanır (koddaki yedek hesap). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-dogumizni]');
  if (!root || !window.Calc || !window.Formul) return;
  const FR = window.Formul.arac('dogumizni');
  if (!FR) return;
  const C = window.Calc, f = root.querySelector('form'), DH = window.Formul.DogrulamaHatasi;
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const tarih = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s) && C.date(s) !== null && +s.slice(0, 4) >= 1900 && +s.slice(0, 4) <= 2200;
  const sn = (x) => (Number.isFinite(x) ? x : -1);
  const bicim = {
    tarih: (v) => v.slice(8, 10) + '.' + v.slice(5, 7) + '.' + v.slice(0, 4),
    gun: (v) => C.fmt(v, 0) + ' gün',
    tl: (v) => C.tl(v) + ' TL',
  };
  const yaz = (R) => {
    root.querySelectorAll('[data-o]').forEach((el) => {
      const v = R ? R[el.dataset.o] : null;
      el.textContent = v === null || v === undefined ? '—' : bicim[el.dataset.f || 'tl'](v);
    });
    const od = R && f.pek.value.trim() !== '';
    root.querySelector('[data-odenek]').hidden = !od;
    root.querySelector('[data-hak]').hidden = !(od && !R.odenekHakki);
    root.querySelector('[data-eski]').hidden = !(R && R.eskiKural);
  };
  const girdi = () => {
    const n = { sira: C.num(f.sira.value), pek: C.num(f.pek.value), prim: C.num(f.prim.value) };
    const bozuk = Object.keys(n).filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bozuk.length) throw new DH('Sayıları yalnızca rakamla girin (ondalık için virgül).', bozuk.join(','));
    const m = { tahmini: 'Tahmini doğum tarihini seçin.', gercek: 'Gerçekleşen doğum tarihini geçerli bir tarih olarak girin ya da boş bırakın.',
      baslama: 'İzne başlama tarihini geçerli bir tarih olarak girin ya da boş bırakın.' };
    Object.keys(m).forEach((k) => { if ((k === 'tahmini' || f[k].value !== '') && !tarih(f[k].value)) throw new DH(m[k], k); });
    const t = f.tahmini.value, gr = f.gercek.value, bs = f.baslama.value;
    return { tahmini: t, gercek_var: gr ? 1 : 0, gercek: gr || t, cogul: radio('cogul') === '1' ? 1 : 0, baslama_var: bs ? 1 : 0, baslama: bs || t,
      dogum_sirasi: sn(n.sira ?? 1), engelli: f.engelli.checked ? 1 : 0, odenek_var: n.pek === null ? 0 : 1, pek: n.pek === null ? 0 : sn(n.pek), prim_gun: sn(n.prim ?? 0) };
  };
  const calc = () => {
    C.clearErrors(f);
    if (!f.tahmini.value) { yaz(null); return true; }
    let R;
    try { R = FR.hesapla(girdi()); } catch (e) {
      if (!(e instanceof DH)) throw e;
      yaz(null); C.markErrors(f, (e.alan || '').split(',').filter(Boolean), e.message); return true;
    }
    if (!R) { yaz(null); return false; }
    yaz(R);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
