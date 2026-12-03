/* İşten çıkış hakları — yayındaki formülle anında hesap (girdi eşlemesi Calculator::sorgu/formulGirdisi ile aynı).
   Formül yoksa / bozuksa / sunucuya bırakıldıysa form POST ile sunucuda hesaplanır (kıdem/ihbar/bordro motorlarıyla yedek hesap). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-istencikis]');
  if (!root || !window.Calc || !window.Formul) return;
  const FR = window.Formul.arac('istencikis');
  if (!FR) return;
  const C = window.Calc, f = root.querySelector('form'), DH = window.Formul.DogrulamaHatasi;
  const J = JSON.parse(document.getElementById('istencikis-js').textContent);
  const tarih = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s) && C.date(s) !== null && +s.slice(0, 4) >= 1900 && +s.slice(0, 4) <= 2200;
  const sn = (x) => (Number.isFinite(x) ? x : -1e6);
  // Tax::severanceCeiling: başlangıcı ≤ çıkış olan son satır
  const tavan = (iso) => { let v = J.tavan[0][1]; J.tavan.forEach((r) => { if (r[0] <= iso) v = r[1]; }); return v; };
  const bicim = { n: (v) => C.fmt(v, 0), tl: (v) => C.tl(v) + ' TL', eksi: (v) => (v > 0 ? '−' : '') + C.tl(v) + ' TL' };
  const yaz = (R) => {
    root.querySelectorAll('[data-o]').forEach((el) => {
      const v = R ? R[el.dataset.o] : null;
      el.textContent = typeof v !== 'number' ? '—' : bicim[el.dataset.f || 'tl'](v);
    });
    root.querySelector('[data-hak]').hidden = !(R && !R.kidemHak);
  };
  const girdi = () => {
    const n = {};
    ['brut', 'ekler', 'izin', 'gun', 'sonek', 'kum', 'tavan'].forEach((k) => { n[k] = C.num(f[k].value); });
    const bozuk = Object.keys(n).filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bozuk.length) throw new DH('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).', bozuk.join(','));
    const bt = ['giris', 'cikis'].filter((k) => !tarih(f[k].value));
    if (bt.length) throw new DH('Giriş ve çıkış tarihlerini seçin.', bt.join(','));
    const nd = J.nedenler[f.neden.value];
    if (!nd) throw new DH('Geçerli bir çıkış nedeni seçin.', 'neden');
    return { giris: f.giris.value, cikis: f.cikis.value, neden_kidem_hakki: nd[0] ? 1 : 0, neden_ihbar_hakki: nd[1] ? 1 : 0,
      brut_ucret: sn(n.brut), ekler: sn(n.ekler ?? 0), izin_gun: sn(n.izin ?? 0), calisilan_var: n.gun === null ? 0 : 1, calisilan_gun: n.gun === null ? 0 : sn(n.gun),
      son_ek: sn(n.sonek ?? 0), kum_var: n.kum === null ? 0 : 1, kumulatif_matrah: n.kum === null ? 0 : sn(n.kum),
      tavan_elle_var: n.tavan === null ? 0 : 1, tavan_elle: n.tavan === null ? 0 : sn(n.tavan), cikis_tavani: n.tavan === null ? tavan(f.cikis.value) : 0 };
  };
  const calc = () => {
    C.clearErrors(f);
    if (!f.brut.value.trim()) { yaz(null); return true; }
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
