/* veraset aracı istemci hesabı — app/tools/veraset/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/veraset/Calculator.php (hesapla, form) ile birebir aynı hesap; parametreler ve hata metinleri #veraset-data JSON
   bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-veraset]'); if (!root || !window.Calc) return;
  const C = window.Calc;
  let J = {}; try { J = JSON.parse(document.getElementById('veraset-data').textContent || '{}'); } catch (_) { return; }
  const P = J.P, E = J.E, N = J.N;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const T = (n) => C.tl(n) + '\u00a0TL';
  const fmt = (n, d = 2) => { const s = C.tl(n, d); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulama ve hesap onunla (Calculator::formul ile aynı girdiler);
  // yoksa/bozuksa aşağıdaki yedek hesap. Doğrulama hatası (DogrulamaHatasi) çağırana gider ve ileti olarak gösterilir.
  const FR = window.Formul ? window.Formul.arac('veraset') : null;
  const CIKTI = ['net', 'istisna_haddi', 'istisna', 'matrah', 'vergi', 'taksit', 'son_taksit', 'efektif'];
  const formul = (tur, yakinlik, deger, borc, gvk20d) => {
    if (!FR) return null;
    const R = FR.hesapla({ tur, yakinlik, deger, borc, gvk20d: gvk20d ? 1 : 0, istisna_fer: P.fer, istisna_es: P.es, istisna_ivazsiz: P.ivazsiz,
      tarife: P.tarife.map(([g, v, i]) => ({ genislik: g, veraset_orani: v, ivazsiz_orani: i })) });
    if (!R || !CIKTI.every((k) => typeof R[k] === 'number') || !(R.dilimler instanceof window.Formul.Plan)) return null;
    return { deger, borc: Math.min(borc, deger), net: R.net, istisna: R.istisna, matrah: R.matrah, vergi: R.vergi, taksit: R.taksit, efektif: R.efektif,
      dilimler: R.dilimler.satirlar.map((d) => ({ alt: d.alt, ust: d.ust, oran: d.oran, vergi: d.dilim_vergisi })) };
  };
  const hesapla = (tur, yakinlik, deger, borc, gvk20d) => {
    const FS = Number.isFinite(deger) && Number.isFinite(borc) ? formul(tur, yakinlik, deger, borc, gvk20d) : null;
    if (FS) return FS;
    if (tur !== 'veraset' && tur !== 'ivazsiz') throw new Error(E.tur);
    if (!(tur === 'veraset' ? J.YV : J.YI).includes(yakinlik)) throw new Error(E.yakinlik);
    if (!(deger !== null && Number.isFinite(deger) && deger >= 1e-9 && deger <= 1e13)) throw new Error(E.deger);
    if (!Number.isFinite(borc) || borc < 0 || borc > 1e13) throw new Error(E.borc);
    const net = Math.max(0, deger - borc);
    const had = tur === 'veraset' ? ({ fer: P.fer, es: P.fer, es_tek: P.es }[yakinlik] || 0) : P.ivazsiz;
    const istisna = Math.min(net, had), matrah = net - istisna;
    const yari = tur === 'ivazsiz' && yakinlik === 'aile', sabit = tur === 'veraset' && gvk20d;
    const dilimler = [];
    let vergi = 0;
    if (sabit) {
      vergi = matrah * ((J.SO ?? 1) / 100); dilimler.push({ alt: 0, ust: null, oran: J.SO ?? 1, vergi });
    } else {
      let alt = 0;
      for (const [gen, ov, oi] of P.tarife) {
        const oran = (tur === 'veraset' ? ov : oi) * (yari ? 0.5 : 1);
        const ust = gen === null ? null : alt + gen;
        const parca = Math.max(0, (ust === null ? matrah : Math.min(matrah, ust)) - alt);
        dilimler.push({ alt, ust, oran, vergi: parca * oran / 100 });
        vergi += parca * oran / 100;
        if (ust === null || matrah <= ust) break;
        alt = ust;
      }
    }
    vergi = C.round2(vergi);
    const taksit = Math.floor(vergi * 100 / N + 1e-6) / 100;
    return { deger, borc: Math.min(borc, deger), net, istisna, matrah, dilimler, vergi, taksit, efektif: net > 0 ? vergi / net * 100 : 0 };
  };

  const turGoster = () => {
    const t = radio('tur') === 'ivazsiz' ? 'ivazsiz' : 'veraset';
    root.querySelectorAll('[data-tur]').forEach((el) => { el.hidden = el.getAttribute('data-tur') !== t; });
    return t;
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('veraset-hata'));
  const inv = (n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['veraset-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const tbody = root.querySelector('[data-o-dilimler]');
  const KEYS = ['deger', 'borc', 'istisna', 'matrah', 'vergi2', 'taksit', 'efektif'];
  const temizle = (bos) => { set('vergi', bos ? T(0) : '—'); KEYS.forEach((k) => set(k, '—')); tbody.replaceChildren(); root.querySelector('[data-not-sifir]').hidden = true; };
  const dilimAd = (d) => d.ust === null ? (d.alt > 0 ? C.tl(d.alt, 0) + '\u00a0TL\'yi aşan kısım' : 'Matrahın tamamı') : C.tl(d.alt, 0) + ' – ' + C.tl(d.ust, 0) + '\u00a0TL';

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül tarayıcıda süre sınırını aştı: hesap sunucuda (form gönderilir)
    const tur = turGoster();
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const fail = (m, alan) => { err.textContent = m; err.hidden = false; if (alan) inv(alan); temizle(false); };
    if (f.deger.value.trim() === '') return temizle(true);
    const n = { deger: C.num(f.deger.value), borc: C.num(f.borc.value) };
    for (const k of ['deger', 'borc']) if (Number.isNaN(n[k])) return fail(E.bicim, k);
    let r;
    try {
      r = hesapla(tur, tur === 'veraset' ? f.yakinlik_v.value : f.yakinlik_i.value, n.deger, n.borc ?? 0, f.gvk20d.checked);
    } catch (e) { return fail(e.message, e.message === E.deger ? 'deger' : (e.message === E.borc ? 'borc' : null)); }
    set('vergi', T(r.vergi)); set('vergi2', T(r.vergi));
    ['deger', 'borc', 'istisna', 'matrah', 'taksit'].forEach((k) => set(k, T(r[k])));
    set('efektif', '%' + C.tl(r.efektif));
    tbody.replaceChildren(...r.dilimler.map((d) => {
      const tr = document.createElement('tr'), a = document.createElement('td'), b = document.createElement('td');
      a.textContent = dilimAd(d) + ' × %' + fmt(d.oran); b.className = 'r'; b.textContent = T(d.vergi);
      tr.append(a, b); return tr;
    }));
    root.querySelector('[data-not-sifir]').hidden = r.matrah > 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
