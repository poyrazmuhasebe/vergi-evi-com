/* GSS primi — yayındaki formülle anında hesap (girdi eşlemesi App\Tools\Gssprimi\Calculator::sorgu/formulGirdisi ile aynı; ay ve asgari
   ücret tablosu sunucudan #gssprimi-js). Formül yoksa / bozuksa / sunucuya bırakıldıysa form POST ile sunucuda hesaplanır. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-gssprimi]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  const gelirKutu = root.querySelector('[data-gelir]');
  const gelirGoster = () => { gelirKutu.hidden = !f.gelir_testi.checked; };
  f.gelir_testi.addEventListener('change', gelirGoster);
  gelirGoster();
  if (!window.Formul) return;
  const FR = window.Formul.arac('gssprimi');
  if (!FR) return;
  const DH = window.Formul.DogrulamaHatasi;
  let J = {}; try { J = JSON.parse(document.getElementById('gssprimi-js').textContent); } catch (_) { J = {}; }
  const TABLO = J.TABLO || {}, AYLAR = J.AYLAR || [];
  const sn = (x) => (x !== null && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const tlx = (n) => C.tl(n) + ' TL';
  const ayAd = (a) => AYLAR[+a.slice(5, 7) - 1] + ' ' + a.slice(0, 4);
  const ayEkle = (a, n) => { const k = +a.slice(0, 4) * 12 + +a.slice(5, 7) - 1 + n; return String(Math.floor(k / 12)).padStart(4, '0') + '-' + String(k % 12 + 1).padStart(2, '0') + '-01'; };
  const out = (k, v) => root.querySelectorAll('[data-o="' + k + '"]').forEach((el) => { el.textContent = v; });
  const girdi = () => {
    const y = f.bas_yil.value, m = f.bas_ay.value;
    if (!/^\d{4}$/.test(y) || !/^(1[0-2]|[1-9])$/.test(m)) throw new DH('Başlangıç ayını ve yılını listeden seçin.', 'bas_ay,bas_yil');
    const bas = y + '-' + String(m).padStart(2, '0') + '-01', gt = f.gelir_testi.checked;
    const n = sn(C.num(f.ay_sayisi.value.trim() || '1'));
    const aylar = []; let disi = 0;
    if (n >= 1 && n <= 120 && Math.floor(n) === n) {
      for (let i = 0; i < n; i++) { const a = ayEkle(bas, i); if (Object.prototype.hasOwnProperty.call(TABLO, a)) aylar.push({ ay: a, asgari: TABLO[a] }); else disi++; }
    }
    return { ay_sayisi: n, aylar, kapsam_disi: disi, gelir_testi: gt ? 1 : 0, hane_kisi: gt ? sn(C.num(f.hane_kisi.value)) : 0, hane_gelir: gt ? sn(C.num(f.hane_gelir.value)) : 0 };
  };
  const dokum = (R) => {
    const wrap = root.parentElement.querySelector('[data-dokum-wrap]') || document.querySelector('[data-dokum-wrap]');
    const kutu = document.querySelector('[data-dokum]');
    if (!wrap || !kutu) return;
    kutu.textContent = '';
    wrap.hidden = !(R && R.aySayisi > 1);
    if (wrap.hidden) return;
    const t = document.createElement('table'); t.className = 'tbl';
    const th = t.createTHead().insertRow();
    ['Ay', 'Brüt asgari ücret', 'Oran', 'Prim', 'Ödeyen'].forEach((h) => { const c = document.createElement('th'); c.scope = 'col'; c.textContent = h; th.appendChild(c); });
    const tb = t.createTBody();
    const sat = R.rows && R.rows.satirlar ? R.rows.satirlar : [];
    sat.forEach((r) => {
      const tr = tb.insertRow();
      [ayAd(r.ay), tlx(r.asgari), C.pct(r.oran), tlx(r.prim), r.devlet === 1 ? 'Devlet öder (60/1-c-1)' : 'Kişi öder'].forEach((v) => { tr.insertCell().textContent = v; });
    });
    kutu.appendChild(t);
  };
  const yaz = (R, gt) => {
    if (!R) {
      ['ana', 'donem', 'ilkPrim', 'sonPrim', 'kisiBasi', 'ilkEsik', 'toplam'].forEach((k) => out(k, '—'));
      root.querySelectorAll('[data-gt]').forEach((x) => { x.hidden = true; });
      root.querySelector('[data-devlet]').hidden = true; dokum(null); return;
    }
    const sat = R.rows.satirlar;
    out('anaEtiket', R.aySayisi > 1 ? 'Dönem toplamı' : 'Aylık GSS primi');
    out('ana', tlx(R.aySayisi > 1 ? R.toplam : R.ilkPrim));
    out('donem', ayAd(sat[0].ay) + (R.aySayisi > 1 ? ' – ' + ayAd(sat[sat.length - 1].ay) : ''));
    out('ilkPrim', tlx(R.ilkPrim)); out('sonPrim', tlx(R.sonPrim)); out('toplam', tlx(R.toplam)); out('aySayisi', C.fmt(R.aySayisi, 0));
    root.querySelectorAll('[data-gt]').forEach((x) => { x.hidden = !gt; });
    out('kisiBasi', gt ? tlx(R.kisiBasi) : '—'); out('ilkEsik', gt ? tlx(R.ilkEsik) : '—');
    root.querySelector('[data-devlet]').hidden = !(R.devletAy > 0);
    dokum(R);
  };
  const calc = () => {
    C.clearErrors(f);
    let R, g;
    try { g = girdi(); R = FR.hesapla(g); } catch (e) {
      if (!(e instanceof DH)) throw e;
      yaz(null); C.markErrors(f, (e.alan || 'ay_sayisi').split(',').filter(Boolean), e.message); return true;
    }
    if (!R || !R.rows || !R.rows.satirlar || !R.rows.satirlar.length) { yaz(null); return false; }
    yaz(R, g.gelir_testi === 1);
    return true;
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { if (calc()) e.preventDefault(); });
});
