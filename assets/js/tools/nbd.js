/* nbd aracı istemci hesabı — app/tools/nbd/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/nbd/Calculator.php ile birebir aynı hesap (NBD, İVO ızgara + ikiye bölme + Newton yedeği, geri ödeme, kârlılık endeksi).
   Hata ve yorum metinleri PHP sabitlerinden JSON bloğuyla gelir. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-nbd]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('nbd-js').textContent);
  const C = window.Calc, f = root.querySelector('form'), E = J.E;
  const AZAMI = 1e13;
  const ok = (n, min, max) => n !== null && Number.isFinite(n) && n >= min && n <= max;
  const fail = (m) => { throw new Error(m); };

  // Calculator::sayi
  const sayi = (s) => {
    s = String(s).replace(/TL|₺|\s| /g, '').replace(/−/g, '-');
    const m = /^\((.+)\)$/.exec(s); if (m) s = '-' + m[1];
    return C.num(s);
  };
  // Calculator::akislar
  const akislar = (text) => {
    const out = []; let no = 0;
    for (const line of String(text).split(/\r\n|\r|\n/)) {
      if (line.trim() === '') continue;
      no++;
      const cells = line.split(/\t|;/).map((c) => c.trim()).filter((c) => c !== '');
      const cell = cells.length ? cells[cells.length - 1] : '';
      const x = sayi(cell);
      if (x === null || Number.isNaN(x)) fail(no + E.satir.replace('%s', () => Array.from(cell).slice(0, 30).join('')));
      out.push(x);
      if (out.length > J.AZAMI_DONEM) fail(E.fazla);
    }
    return out;
  };
  const nbdAt = (c, i) => { let s = 0; c.forEach((x, t) => { s += x / (1 + i) ** t; }); return s; };
  const isaretDegisimi = (c) => {
    let n = 0, once = 0;
    for (const x of c) { const s = x > 0 ? 1 : (x < 0 ? -1 : 0); if (s === 0) continue; if (once !== 0 && s !== once) n++; once = s; }
    return n;
  };
  const izgara = () => {
    const g = [];
    for (let k = 0; k < 49; k++) g.push(-0.99 + k * 0.01);
    for (let k = 0; k < 600; k++) g.push(-0.5 + k * 0.0025);
    for (let k = 0; k < 450; k++) g.push(1 + k * 0.02);
    for (let k = 0; k <= 180; k++) g.push(10 + k * 0.5);
    return g;
  };
  const IZGARA = izgara();
  const ikiyeBol = (c, lo, hi, flo) => {
    for (let k = 0; k < 200; k++) {
      const m = (lo + hi) / 2;
      if (m <= lo || m >= hi) break;
      const fm = nbdAt(c, m);
      if (fm === 0) return m;
      if ((flo < 0) === (fm < 0)) { lo = m; flo = fm; } else hi = m;
    }
    return (lo + hi) / 2;
  };
  const newton = (c, r, olcek) => {
    for (let k = 0; k < 100; k++) {
      let fv = 0, d = 0;
      c.forEach((x, t) => { fv += x / (1 + r) ** t; d -= t * x / (1 + r) ** (t + 1); });
      if (!Number.isFinite(fv) || !Number.isFinite(d) || d === 0) return null;
      const nr = r - fv / d;
      if (!Number.isFinite(nr) || nr <= -0.99 || nr > 100) return null;
      if (Math.abs(nr - r) < 1e-12) return Math.abs(nbdAt(c, nr)) <= 1e-9 * Math.max(1, olcek) ? nr : null;
      r = nr;
    }
    return null;
  };
  const ivo = (c) => {
    const kok = [];
    const ekle = (x) => { if (!kok.some((k) => Math.abs(k - x) < 1e-7)) kok.push(x); };
    let pr = null, pf = null;
    for (const r of IZGARA) {
      const fv = nbdAt(c, r);
      if (!Number.isFinite(fv)) { pr = null; continue; }
      if (fv === 0) ekle(r);
      else if (pr !== null && (pf < 0) !== (fv < 0) && pf !== 0) ekle(ikiyeBol(c, pr, r, pf));
      pr = r; pf = fv;
    }
    if (!kok.length) {
      const olcek = c.reduce((a, x) => a + Math.abs(x), 0);
      for (const g of [0.1, 0, -0.5, 1, 10]) { const x = newton(c, g, olcek); if (x !== null) ekle(x); }
    }
    return kok.sort((a, b) => a - b);
  };
  const geriOdeme = (v) => {
    let kum = v[0];
    if (kum >= 0) return 0;
    for (let t = 1; t < v.length; t++) {
      const once = kum; kum += v[t];
      if (kum >= 0 && v[t] > 0) return t - 1 + (-once) / v[t];
    }
    return null;
  };
  // Calculator::hesapla
  const hesapla = (yatirim, ak, oran, donem) => {
    if (!ok(yatirim, 0, AZAMI)) fail(E.yatirim);
    if (!ak.length) fail(E.yok);
    if (ak.length > J.AZAMI_DONEM) fail(E.fazla);
    if (ak.some((x) => !ok(x, -AZAMI, AZAMI))) fail(E.sinir);
    if (!ok(oran, 0, 1000)) fail(E.oran);
    const ay = donem === 'ay';
    const c = [yatirim === 0 ? 0 : -yatirim].concat(ak);
    if (c.every((x) => x === 0)) fail(E.sifir);
    const r = ay ? (1 + oran / 100) ** (1 / 12) - 1 : oran / 100;
    const rows = []; let kum = 0, kumBd = 0, bdGelecek = 0;
    c.forEach((x, t) => {
      const faktor = 1 / (1 + r) ** t, bd = x * faktor;
      kum += x; kumBd += bd; if (t > 0) bdGelecek += bd;
      rows.push({ t, akis: x, faktor, bd, kum, kumBd });
    });
    const nbd = kumBd, isaret = isaretDegisimi(c), kok = isaret > 0 ? ivo(c) : [];
    const ivoP = kok.map((i) => i * 100);
    return {
      oranDonem: r * 100, rows, nbd, bdGelecek, toplamAkis: kum,
      ke: yatirim > 0 ? bdGelecek / yatirim : null,
      geri: yatirim > 0 ? geriOdeme(rows.map((x) => x.akis)) : null,
      iGeri: yatirim > 0 ? geriOdeme(rows.map((x) => x.bd)) : null,
      isaret, ivoDurum: isaret === 0 ? 'isaret' : (!kok.length ? 'yok' : (isaret > 1 ? 'coklu' : 'tek')),
      ivo: ivoP, ivoYillik: ay ? kok.map((i) => ((1 + i) ** 12 - 1) * 100) : ivoP,
      yorum: Math.abs(nbd) < 0.005 ? 'sifir' : (nbd > 0 ? 'pozitif' : 'negatif'),
    };
  };

  const o = (k) => root.querySelector('[data-o="' + k + '"]');
  const set = (k, t) => { const el = o(k); if (el) el.textContent = t; };
  const tlx = (n) => C.tl(n) + ' TL';
  const pct = (n) => '%' + C.tl(n, 2);
  const ivoMetin = (l) => l.length ? l.map(pct).join(' ve ') : '—';
  const td = (t, cls) => { const x = document.createElement('td'); x.textContent = t; if (cls) x.className = cls; return x; };

  const KEYS = ['ana', 'nbd', 'bdGelecek', 'ivo', 'ivoYillik', 'ke', 'geri', 'iGeri', 'oranDonem'];
  const temizle = () => {
    KEYS.forEach((k) => set(k, '—'));
    set('yorum', ''); o('ivoMesaj').hidden = true; o('satirlar').replaceChildren();
  };
  const calc = () => {
    C.clearErrors(f);
    const donem = f.elements.donem.value === 'ay' ? 'ay' : 'yil';
    const birim = donem === 'ay' ? 'ay' : 'yıl';
    set('ivoEtiket', donem === 'ay' ? ', aylık' : '');
    o('ivoYillikSatir').hidden = donem !== 'ay';
    const ham = { yatirim: f.elements.yatirim.value.trim(), akislar: f.elements.akislar.value.trim(), oran: f.elements.oran.value.trim() };
    if (ham.yatirim === '' && ham.akislar === '' && ham.oran === '') return temizle();
    let v;
    try {
      const ak = akislar(ham.akislar);
      v = hesapla(sayi(ham.yatirim), ak, sayi(ham.oran), donem);
    } catch (e) {
      const k = Object.keys(J.HM).find((p) => e.message.startsWith(p));
      C.markErrors(f, k ? J.HM[k] : (/^\d+\. satırdaki/.test(e.message) ? ['akislar'] : []), e.message);
      return temizle();
    }
    const sure = (n) => n === null ? 'Süre içinde geri ödenmiyor' : C.tl(n, 2) + ' ' + birim;
    set('ana', tlx(v.nbd)); set('nbd', tlx(v.nbd)); set('bdGelecek', tlx(v.bdGelecek));
    set('ivo', ivoMetin(v.ivo)); set('ivoYillik', ivoMetin(v.ivoYillik));
    set('ke', v.ke === null ? '—' : C.tl(v.ke, 4));
    set('geri', sure(v.geri)); set('iGeri', sure(v.iGeri)); set('oranDonem', '%' + C.tl(v.oranDonem, 4));
    set('yorum', J.YORUM[v.yorum]);
    const m = o('ivoMesaj'); m.hidden = v.ivoDurum === 'tek'; m.textContent = v.ivoDurum === 'tek' ? '' : J.IVO[v.ivoDurum];
    const frag = document.createDocumentFragment();
    v.rows.forEach((r) => {
      const tr = document.createElement('tr');
      tr.append(td(String(r.t)), td(C.tl(r.akis), 'r'), td(C.tl(r.faktor, 6), 'r'), td(C.tl(r.bd), 'r'), td(C.tl(r.kum), 'r'), td(C.tl(r.kumBd), 'r'));
      frag.append(tr);
    });
    o('satirlar').replaceChildren(frag);
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
