/* Leasing mi kredi mi — yayındaki formülle anında hesap (girdi eşlemesi App\Tools\Leasing\Calculator::sorgu/formulGirdisi ile aynı).
   Formül yoksa / bozuksa / sunucuya bırakıldıysa form POST ile sunucuda hesaplanır (koddaki yedek hesap; kredi planı kredi aracının motoru). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-leasing]');
  if (!root || !window.Calc || !window.Formul) return;
  const FR = window.Formul.arac('leasing');
  if (!FR) return;
  const C = window.Calc, f = root.querySelector('form'), DH = window.Formul.DogrulamaHatasi;
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const sn = (x, bos) => (x === null ? bos : (Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1));
  const v = (n, bos) => sn(C.num(f[n].value), bos === undefined ? -1 : bos);
  const tlx = (n) => C.tl(n) + ' TL';
  const out = (k, x) => root.querySelectorAll('[data-o="' + k + '"]').forEach((el) => { el.textContent = x; });
  const NOT = 'Nakit çıkışları aylık iskonto oranıyla bugüne indirgenir; düşük net bugünkü değer daha ucuzdur. Amortisman iki yolda da aynı kabul edilir, vergi kalkanı dahil değildir. Bilgilendirme amaçlıdır.';
  const akis = (R) => {
    const wrap = document.querySelector('[data-akis-wrap]'), kutu = document.querySelector('[data-akis]');
    if (!wrap || !kutu) return;
    kutu.textContent = '';
    wrap.hidden = !R;
    if (!R) return;
    const t = document.createElement('table'); t.className = 'tbl';
    const th = t.createTHead().insertRow();
    ['Ay', 'Kredi nakit çıkışı', 'Leasing nakit çıkışı'].forEach((h) => { const c = document.createElement('th'); c.scope = 'col'; c.textContent = h; th.appendChild(c); });
    const tb = t.createTBody();
    R.rows.satirlar.forEach((r) => { const tr = tb.insertRow(); [String(r.ay), tlx(r.kredi_cikis), tlx(r.leasing_cikis)].forEach((x) => { tr.insertCell().textContent = x; }); });
    kutu.appendChild(t);
  };
  const yaz = (R, kira) => {
    const K = ['ana', 'krediNbd', 'leasingNbd', 'krediNakit', 'leasingNakit', 'taksit', 'kira', 'krediToplamTaksit', 'leasingToplamKira', 'krediKdv', 'leasingKdv', 'krediFaiz', 'krediVergi', 'tahsisOdenen'];
    if (!R) { K.forEach((k) => out(k, '—')); out('tahsisOran', ''); root.querySelector('[data-kiraaz]').hidden = true; out('not', NOT); akis(null); return; }
    out('ana', R.fark === 0 ? 'Eşit maliyet' : (R.fark > 0 ? 'Leasing' : 'Kredi') + ' ' + tlx(Math.abs(R.fark)) + ' ucuz');
    ['krediNbd', 'leasingNbd', 'krediNakit', 'leasingNakit', 'taksit', 'krediToplamTaksit', 'leasingToplamKira', 'krediKdv', 'leasingKdv', 'krediFaiz', 'tahsisOdenen'].forEach((k) => out(k, tlx(R[k])));
    out('kira', tlx(kira));
    out('krediVergi', tlx(R.krediBsmv) + ' / ' + tlx(R.krediKkdf));
    out('tahsisOran', ', %' + C.fmt(R.tahsisBsmvOrani, 2));
    root.querySelector('[data-kiraaz]').hidden = !R.kiraAz;
    out('not', 'Kredi: vergili aylık oran %' + C.fmt(R.vergiliOran, 4) + ' (KKDF %' + C.fmt(R.kkdfOrani, 2) + ', BSMV %' + C.fmt(R.bsmvOrani, 2) + '). ' + NOT);
    akis(R);
  };
  const calc = () => {
    C.clearErrors(f);
    if (!f.bedel.value.trim()) { yaz(null); return true; }
    const g = { bedel: v('bedel'), kdv_orani: v('kdv'), kredi_tur: radio('kredi_tur') === 'tuketici' ? 'tuketici' : 'ticari', faiz: v('faiz'), vade: v('vade'),
      tahsis: v('tahsis', 0), kira: v('kira'), pesinat: v('pesinat', 0), dosya: v('dosya', 0), opsiyon: v('opsiyon', 0), leasing_kdv_orani: v('leasing_kdv'),
      iskonto: v('iskonto'), kdv_indirim: radio('kdv_indirim') === '0' ? 0 : 1 };
    let R;
    try { R = FR.hesapla(g); } catch (e) {
      if (!(e instanceof DH)) throw e;
      yaz(null); C.markErrors(f, (e.alan || 'bedel').split(',').filter(Boolean), e.message); return true;
    }
    if (!R || !R.rows || !R.rows.satirlar) { yaz(null); return false; }
    yaz(R, g.kira);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
