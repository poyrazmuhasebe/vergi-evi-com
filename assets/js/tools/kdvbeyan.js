/* KDV Beyannamesi Hesaplama — app/tools/kdvbeyan/Calculator.php ile birebir aynı hesap. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-kdvbeyan]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = {}; try { J = JSON.parse(document.getElementById('kdvbeyan-js').textContent); } catch (_) { J = {}; }
  const ALANLAR = J.ALANLAR || {}, MESAJ = J.MESAJ || {}, HATA_ALAN = J.HATA_ALAN || {}, SATIR = J.SATIR || 4;
  const TEK = Object.keys(ALANLAR), AZAMI = 1e13;
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const show = (k, on) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.hidden = !on; };
  const tlx = (n) => C.tl(n) + '\u00a0TL';
  const oranAd = (o) => '%' + C.fmt(o, 2);
  const alanAdi = (o) => 'm_' + String(o).replace('.', '_').replace('-', '');
  const hata = (k) => { const e = new Error(MESAJ[k]); e.alan = HATA_ALAN[k]; return e; };
  const tutar = (s) => { s = String(s || '').trim(); if (s === '') return 0; const v = C.num(s); return v !== null && Number.isFinite(v) && Math.abs(v) <= 1e18 ? v : -1; };
  const altSinir = () => { const v = C.num(String(C.params.kdvtevkifat_alt_sinir ?? '12000')); return v !== null && Number.isFinite(v) && v >= 0 ? v : 12000; };

  // Calculator::kod karşılığı (yedek hesap)
  const kod = (g) => {
    const ok = (x) => x >= 0 && x <= AZAMI;
    g.matrahlar.forEach((r) => { if (!ok(r.matrah)) throw hata(1); });
    [[2, (r) => ok(r.matrah)], [3, (r) => r.oran >= 0 && r.oran <= 100], [4, (r) => r.pay >= 1 && r.pay <= 10]].forEach(([k, fn]) => {
      g.tevkifatli.forEach((r) => { if (!fn(r)) throw hata(k); });
    });
    TEK.forEach((k, i) => { if (!ok(g[k])) throw hata(5 + i); });
    let top = g.matrahlar.reduce((a, r) => a + r.matrah, 0) + g.tevkifatli.reduce((a, r) => a + r.matrah, 0);
    TEK.forEach((k) => { top += g[k]; });
    if (!(top > 0)) throw hata(11);
    const satirlar = []; let h1 = 0, mt = 0;
    g.matrahlar.forEach((r) => { const kdv = C.round2(r.matrah * r.oran / 100); satirlar.push({ oran: r.oran, matrah: r.matrah, kdv }); h1 += kdv; mt += r.matrah; });
    const ts = []; let h2 = 0, tev = 0, mt2 = 0, sinir = 0;
    g.tevkifatli.forEach((r) => {
      const kdv = C.round2(r.matrah * r.oran / 100), t = C.round2(kdv * r.pay / 10), alti = r.pay < 10 && r.matrah + kdv <= g.alt_sinir ? 1 : 0;
      ts.push({ matrah: r.matrah, oran: r.oran, pay: r.pay, kdv, tevkif: t, beyan: kdv - t, sinirAlti: alti });
      h2 += kdv - t; tev += t; mt2 += r.matrah; sinir += alti;
    });
    h1 = C.round2(h1); h2 = C.round2(h2);
    const hes = C.round2(h1 + h2), toplam = C.round2(hes + g.ilave);
    const ind = C.round2(g.devreden + g.indirilecek + g.sorumlu + g.ithalat + g.diger), fark = C.round2(toplam - ind);
    return { satirlar, tevkifatSatirlari: ts, tevkifatsizKdv: h1, tevkifatliKdv: h2, tevkifEdilen: C.round2(tev), matrahToplami: C.round2(mt + mt2),
      hesaplanan: hes, toplamKdv: toplam, indirimler: ind, fark, odenecek: Math.max(0, fark), devredenSonraki: Math.max(0, -fark), sinirAlti: sinir };
  };
  const FR = window.Formul ? window.Formul.arac('kdvbeyan') : null;
  const SAYI = ['tevkifatsizKdv', 'tevkifatliKdv', 'tevkifEdilen', 'matrahToplami', 'hesaplanan', 'toplamKdv', 'indirimler', 'fark', 'odenecek', 'devredenSonraki', 'sinirAlti'];
  const hesapla = (g) => {
    if (FR) {
      let R;
      try { R = FR.hesapla(g); } catch (e) {
        const k = Object.keys(MESAJ).find((x) => MESAJ[x] === e.message);
        const x = new Error(e.message); x.alan = e.alan || (k ? HATA_ALAN[k] : 'matrah'); throw x;
      }
      const planOk = (p, n) => p && Array.isArray(p.satirlar) && p.satirlar.length === n;
      if (R && SAYI.every((k) => typeof R[k] === 'number') && planOk(R.satirlar, g.matrahlar.length) && planOk(R.tevkifatSatirlari, g.tevkifatli.length)) {
        return Object.assign({}, R, { satirlar: R.satirlar.satirlar, tevkifatSatirlari: R.tevkifatSatirlari.satirlar });
      }
    }
    return kod(g);
  };

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  };
  const fail = (e) => {
    err.textContent = e.message; err.hidden = false;
    const sec = e.alan === 'matrah' ? '[data-matrah]' : (['tm', 'to', 'tp'].includes(e.alan) ? '[name="' + e.alan + '[]"]' : '[name="' + e.alan + '"]');
    f.querySelectorAll(sec).forEach((x) => { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'kdvbeyan-hata-js'); });
  };
  const tbody = root.querySelector('[data-o="ozet"]');
  const satir = (etiket, matrah, kdv, top) => {
    const tr = document.createElement('tr'); if (top) tr.className = 'total';
    [etiket, matrah === null ? '' : tlx(matrah), tlx(kdv)].forEach((v, i) => { const td = document.createElement('td'); if (i) td.className = 'r'; td.textContent = v; tr.appendChild(td); });
    tbody.appendChild(tr);
  };
  const bos = (metin) => {
    tbody.textContent = ''; const tr = document.createElement('tr'), td = document.createElement('td'); td.colSpan = 3; td.textContent = metin; tr.appendChild(td); tbody.appendChild(tr);
    out('ana', '—'); out('baslik', 'Bu dönemde ödenecek KDV'); ['sinir', 'sorumluNot', 'ithalatNot'].forEach((k) => show(k, false));
  };

  const calc = () => {
    if (FR && FR.sunucuda) return;
    clear();
    const oranlar = C.kdvOranlari();
    const m = oranlar.map((o) => (f.elements[alanAdi(o)] || {}).value || '');
    const tm = [...f.querySelectorAll('[name="tm[]"]')].map((x) => x.value.trim());
    const to = [...f.querySelectorAll('[name="to[]"]')].map((x) => x.value.trim());
    const tp = [...f.querySelectorAll('[name="tp[]"]')].map((x) => x.value.trim());
    const tekHam = TEK.map((k) => f.elements[k].value.trim());
    if (![...m.map((x) => x.trim()), ...tm, ...tekHam].some((x) => x !== '')) return bos('Matrah ve indirim tutarlarını girin.');
    const g = { matrahlar: oranlar.map((o, i) => ({ oran: o, matrah: tutar(m[i]) })), tevkifatli: [] };
    for (let i = 0; i < SATIR; i++) {
      if (!tm[i]) continue;
      const ov = to[i] !== '' ? C.num(to[i]) : null, oran = oranlar.find((o) => ov === o);
      g.tevkifatli.push({ matrah: tutar(tm[i]), oran: oran === undefined ? -1 : oran, pay: /^\d{1,2}$/.test(tp[i]) ? parseInt(tp[i], 10) : -1 });
    }
    TEK.forEach((k, i) => { g[k] = tutar(tekHam[i]); });
    g.alt_sinir = altSinir();
    let r;
    try { r = hesapla(g); } catch (e) { if (!e.alan) throw e; bos('—'); fail(e); return; }
    tbody.textContent = '';
    r.satirlar.forEach((x) => { if (x.matrah !== 0) satir(oranAd(x.oran) + ' oranlı işlemler', x.matrah, x.kdv, false); });
    r.tevkifatSatirlari.forEach((x) => satir(oranAd(x.oran) + ', ' + x.pay + '/10 tevkifatlı satış (KDV ' + C.tl(x.kdv) + ' − tevkif ' + C.tl(x.tevkif) + ')', x.matrah, x.beyan, false));
    satir('Matrah toplamı ve hesaplanan KDV', r.matrahToplami, r.hesaplanan, true);
    if (g.ilave > 0) satir('İlave edilecek KDV', null, g.ilave, false);
    satir('Toplam KDV', null, r.toplamKdv, true);
    ['devreden', 'indirilecek', 'sorumlu', 'ithalat', 'diger'].forEach((k) => { if (g[k] > 0) satir(ALANLAR[k], null, g[k], false); });
    satir('İndirimler toplamı', null, r.indirimler, true);
    satir('Bu dönemde ödenecek KDV', null, r.odenecek, true);
    satir('Sonraki döneme devreden KDV', null, r.devredenSonraki, true);
    if (r.tevkifEdilen > 0) satir('Alıcının tevkif edeceği KDV (bilgi, 2 No.lu)', null, r.tevkifEdilen, false);
    const dev = r.devredenSonraki > 0;
    out('baslik', dev ? 'Sonraki döneme devreden KDV' : 'Bu dönemde ödenecek KDV'); out('ana', tlx(dev ? r.devredenSonraki : r.odenecek));
    show('sinir', r.sinirAlti > 0); out('sinirSayi', String(r.sinirAlti));
    show('sorumluNot', g.sorumlu > 0); show('ithalatNot', g.ithalat > 0 && g.indirilecek > 0);
  };
  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
