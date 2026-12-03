/* Zam ve İndirim Hesaplama — app/tools/zam/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-zam]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const wrap = document.querySelector('[data-adim-wrap]'), body = document.querySelector('[data-adim]');
  const ADIM = 5, AZAMI_ORAN = 1000, AZAMI_TUTAR = 1e13;
  const ETIKET = { zam: 'Zamlı tutar', indirim: 'İndirimli tutar', oran: 'Değişim oranı', eski: 'Eski fiyat' };
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const money = (n) => C.tl(C.round2(n)) + '\u00a0TL';
  const fmt = (n) => C.tl(n, 2).replace(/0+$/, '').replace(/,$/, '');
  const pct = (n) => '%' + fmt(n);
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const tutarGecerli = (n) => n !== null && !Number.isNaN(n) && n > 0 && n <= AZAMI_TUTAR;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa hesap ve doğrulama onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('zam') : null;
  const CIKTI = ['c1', 'c2', 'c3', 'c4', 'c5', 'zamli', 'fark', 'toplamOran', 'degisim', 'kat', 'eskiFiyat'];
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) ? x : -1);
  // Formül girdisi (Calculator::formul ile aynı): kullanılmayan alanlar 0; doğrulama hatası alan adıyla fırlar.
  const formul = (g, alan) => {
    if (!FR) return null;
    const girdi = { mod: 'zam', tutar: 0 };
    for (let i = 1; i <= ADIM; i++) girdi['o' + i] = 0;
    for (let i = 1; i <= ADIM; i++) girdi['d' + i] = 0;
    Object.assign(girdi, { eski: 0, yeni: 0, son: 0, oran: 0, yon: 'zam' }, g);
    let R;
    try { R = FR.hesapla(girdi); } catch (e) { throw hata(e.message, alan(e.message)); }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  const uygula = (tutar, oranlar, mod) => {
    const g = { mod, tutar: sn(tutar) };
    for (let i = 0; i < ADIM; i++) {
      const o = i < oranlar.length ? oranlar[i] : null;
      g['d' + (i + 1)] = o === null ? 0 : (Number.isNaN(o) ? 2 : 1);
      g['o' + (i + 1)] = o === null || Number.isNaN(o) ? 0 : (Number.isFinite(o) ? o : (o > 0 ? 1e6 : -1));
    }
    const F = oranlar.length <= ADIM ? formul(g, (m) => { const x = /^(\d)\. /.exec(m); return x ? 'o' + x[1] : (m.startsWith('En az bir') ? 'o1' : 'tutar'); }) : null;
    if (F) {
      const rows = []; let once = tutar;
      oranlar.forEach((o, i) => { if (o === null) return; const sonra = F['c' + (i + 1)]; rows.push({ no: rows.length + 1, oran: o, once, fark: sonra - once, sonra }); once = sonra; });
      return { mod, tutar, son: F.zamli, fark: F.fark, toplamOran: F.toplamOran, rows };
    }
    if (!tutarGecerli(tutar)) throw hata('Tutarı girin (0\'dan büyük, ondalık için virgül: 12.500,00).', 'tutar');
    const rows = []; let cur = tutar;
    oranlar.forEach((o, i) => {
      if (o === null) return;
      if (Number.isNaN(o)) throw hata((i + 1) + '. ' + (mod === 'indirim' ? 'indirim' : 'zam') + ' oranını sayı olarak girin (ör. 7,25).', 'o' + (i + 1));
      const ust = mod === 'indirim' ? 100 : AZAMI_ORAN;
      if (Number.isNaN(o) || o < 0 || o > ust) throw hata((i + 1) + '. ' + (mod === 'indirim' ? 'indirim' : 'zam') + ' oranı 0 ile ' + fmt(ust) + ' arasında olmalıdır.', 'o' + (i + 1));
      const yeni = cur * (1 + (mod === 'indirim' ? -o : o) / 100);
      rows.push({ no: rows.length + 1, oran: o, once: cur, fark: yeni - cur, sonra: yeni }); cur = yeni;
    });
    if (!rows.length) throw hata('En az bir ' + (mod === 'indirim' ? 'indirim' : 'zam') + ' oranı girin.', 'o1');
    return { mod, tutar, son: cur, fark: cur - tutar, toplamOran: (cur / tutar - 1) * 100, rows };
  };
  const oran = (eski, yeni) => {
    const F = formul({ mod: 'oran', eski: sn(eski), yeni: sn(yeni) }, (m) => (m.startsWith('Yeni') ? 'yeni' : 'eski'));
    if (F) return { eski, yeni, fark: F.fark, oran: F.degisim, kat: F.kat };
    if (!tutarGecerli(eski)) throw hata('Eski fiyatı girin (0\'dan büyük olmalı).', 'eski');
    if (yeni === null || Number.isNaN(yeni) || yeni < 0 || yeni > AZAMI_TUTAR) throw hata('Yeni fiyatı girin (0 veya daha büyük olmalı).', 'yeni');
    return { eski, yeni, fark: yeni - eski, oran: (yeni - eski) / eski * 100, kat: yeni / eski };
  };
  const eski = (son, o, yon) => {
    const F = formul({ mod: 'eski', son: sn(son), oran: sn(o), yon }, (m) => (m.includes('fiyatı') ? 'son' : 'oran'));
    if (F) return { yon, son, oran: o, eski: F.eskiFiyat, fark: F.fark };
    if (!tutarGecerli(son)) throw hata((yon === 'indirim' ? 'İndirimli' : 'Zamlı') + ' fiyatı girin (0\'dan büyük olmalı).', 'son');
    const ust = yon === 'indirim' ? 100 : AZAMI_ORAN;
    if (o === null || Number.isNaN(o) || o < 0 || o > ust || (yon === 'indirim' && o >= 100)) throw hata(yon === 'indirim' ? 'İndirim oranı 0 ile 100 arasında olmalıdır (%100 hariç).' : 'Zam oranı 0 ile 1.000 arasında olmalıdır.', 'oran');
    const e = son / (1 + (yon === 'indirim' ? -o : o) / 100);
    return { yon, son, oran: o, eski: e, fark: son - e };
  };

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e) => {
    sifirla(); // hata sırasında önceki sonuç ve döküm ekranda kalmaz (sunucu görünümüyle aynı)
    err.textContent = e.message; err.hidden = false;
    const x = e.alan && f.elements[e.alan];
    if (x) { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'zam-hata-js'); }
  };
  const sifirla = () => {
    out('ana', '—');
    ['tutar', 'fark', 'toplamOran', 'son', 'oFark', 'oOran', 'oKat', 'eSon', 'eFark', 'eEski'].forEach((k) => out(k, '—'));
    out('oEtiket', 'Zam oranı');
    body.replaceChildren(); wrap.hidden = true;
  };

  // Boş form kuralı Calculator::sorgu ile aynı ("dolu"): zam/indirim tutar, oran eski ya da yeni, eski kipinde bugünkü fiyat girilmişse
  // hesaplanır ve eksik alan için hata gösterilir; aksi hâlde sessiz kalınır.
  const calc = () => {
    clear();
    const mod = ETIKET[radio('mod')] ? radio('mod') : 'zam', yon = radio('yon') === 'indirim' ? 'indirim' : 'zam';
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = !el.dataset.only.split(' ').includes(mod); });
    root.querySelectorAll('[data-kelime]').forEach((el) => { el.textContent = mod === 'indirim' ? 'indirim' : 'zam'; });
    out('anaEtiket', ETIKET[mod]);
    out('farkEtiket', mod === 'indirim' ? 'Toplam indirim tutarı' : 'Toplam zam tutarı');
    out('oranEtiket', mod === 'indirim' ? 'Toplam indirim oranı' : 'Toplam zam oranı');
    out('sonEtiket', mod === 'indirim' ? 'İndirimli tutar' : 'Zamlı tutar');
    out('eFarkEtiket', yon === 'indirim' ? 'Yapılan indirim' : 'Yapılan zam');
    try {
      if (mod === 'zam' || mod === 'indirim') {
        out('not', 'Ardışık oranlar toplanmaz, bir önceki sonucun üzerine uygulanır.');
        if (!f.tutar.value.trim()) return sifirla();
        const ors = []; for (let i = 1; i <= ADIM; i++) ors.push(C.num(f['o' + i].value));
        const r = uygula(C.num(f.tutar.value), ors, mod);
        out('ana', money(r.son)); out('tutar', money(r.tutar)); out('fark', money(Math.abs(r.fark)));
        out('toplamOran', pct(Math.abs(r.toplamOran))); out('son', money(r.son));
        const isaret = mod === 'indirim' ? '−' : '+';
        body.replaceChildren(...r.rows.map((x) => {
          const tr = document.createElement('tr');
          tr.append(C.td(String(x.no)), C.td(isaret + pct(x.oran), 'r'), C.td(C.tl(C.round2(x.once)), 'r'), C.td((x.fark < 0 ? '−' : '+') + C.tl(C.round2(Math.abs(x.fark))), 'r'), C.td(C.tl(C.round2(x.sonra)), 'r'));
          return tr;
        }));
        wrap.hidden = r.rows.length < 2;
      } else if (mod === 'oran') {
        body.replaceChildren(); wrap.hidden = true;
        out('not', 'Oran eski fiyata göre hesaplanır: (yeni − eski) / eski × 100.');
        if (!f.eski.value.trim() && !f.yeni.value.trim()) return sifirla();
        const r = oran(C.num(f.eski.value), C.num(f.yeni.value));
        out('ana', (r.oran >= 0 ? '+' : '−') + pct(Math.abs(r.oran)));
        out('oFark', (r.fark < 0 ? '−' : '') + money(Math.abs(r.fark))); out('oOran', pct(Math.abs(r.oran)));
        out('oEtiket', r.oran < 0 ? 'İndirim oranı' : 'Zam oranı'); out('oKat', C.tl(r.kat, 4).replace(/0+$/, '').replace(/,$/, '') + ' kat');
        if (r.oran < 0) out('not', 'Fiyat düşmüş; oran eski fiyata göre indirim oranıdır.');
      } else {
        body.replaceChildren(); wrap.hidden = true;
        out('not', 'Eski fiyat = bugünkü fiyat / (1 ' + (yon === 'indirim' ? '−' : '+') + ' oran / 100). Bugünkü fiyattan oranı düşmek eski fiyatı vermez.');
        if (!f.son.value.trim()) return sifirla();
        const r = eski(C.num(f.son.value), C.num(f.oran.value), yon);
        out('ana', money(r.eski)); out('eSon', money(r.son)); out('eFark', money(Math.abs(r.fark))); out('eEski', money(r.eski));
      }
    } catch (e) { if (e.alan) fail(e); else throw e; }
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
