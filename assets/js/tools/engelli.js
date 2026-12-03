/* engelli aracı istemci hesabı — app/tools/engelli/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/engelli/Calculator.php ile birebir aynı hesap ve hata metinleri. Parametreler #calc-params paketinden okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-engelli]'); if (!root || !window.Calc) return;
  const J = JSON.parse(document.getElementById('engelli-data').textContent);
  const C = window.Calc, f = root.querySelector('form');
  const HM = J.HM, AYLAR = J.AYLAR, AZAMI = J.AZAMI;
  const E = {
    bicim: 'Brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).',
    brut: 'Aylık brüt ücreti girin (0\'dan büyük, 1 milyar TL\'den küçük olmalı).',
    ay: 'En az bir ay için brüt ücret girin; her ay 0 ile 1 milyar TL arasında olmalı.',
    derece: 'Engellilik derecesini seçin (1, 2 veya 3).',
    baslangic: 'İndirimin başladığı ay Ocak ile Aralık arasında olmalıdır.',
  };
  const AY = Array.from({ length: 12 }, (_, i) => 'b' + (i + 1));
  const r2 = C.round2, tl = (n) => C.tl(n) + ' TL';
  const set = (sel, t) => { const el = root.querySelector(sel); if (el) el.textContent = t; };
  const radio = (n) => { const x = f.querySelector('[name="' + n + '"]:checked'); return x ? x.value : ''; };

  // Tax::sgkCeiling, Calculator::tutarlar ve Calculator::params karşılığı
  const tutarlar = () => {
    const out = Object.assign({}, J.VARSAYILAN);
    let d = null;
    try { d = JSON.parse(String(C.params.engelli_indirim_tutarlari || '')); } catch (_) { d = null; }
    if (d && typeof d === 'object' && !Array.isArray(d)) {
      Object.keys(d).forEach((k) => {
        const v = d[k], n = typeof v === 'number' ? v : (typeof v === 'string' && /^\s*\d+(\.\d+)?\s*$/.test(v) ? parseFloat(v) : NaN);
        if (Object.prototype.hasOwnProperty.call(out, k) && Number.isFinite(n) && n >= 0) out[k] = n;
      });
    }
    return out;
  };
  const params = () => ({
    asgari: C.f('asgari_ucret_brut'), sgkIsci: C.f('sgk_isci_orani'), issizlikIsci: C.f('issizlik_isci_orani'),
    tavan: C.f('asgari_ucret_brut') * C.f('sgk_tavan_katsayi'), tutarlar: tutarlar(),
  });
  const asgariMatrah = (p) => p.asgari - r2(p.asgari * p.sgkIsci / 100) - r2(p.asgari * p.issizlikIsci / 100);

  // Yayındaki formül (Yönetim → Hesaplama formülleri; Formulden::engelli ile aynı girdiler) varsa doğrulama ve hesap onunla; yoksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('engelli') : null;
  const SATIR = ['ay', 'brut', 'gvMatrah', 'indirim', 'indirimliMatrah', 'kumA', 'kumB', 'hesA', 'hesB', 'istisna', 'gvA', 'gvB', 'avantaj'];
  const TOPLAM = ['brut', 'gvMatrah', 'indirim', 'indirimliMatrah', 'gvA', 'gvB', 'avantaj'];
  const formulden = (brutler, derece, bas, p) => {
    const R = FR.hesapla({ aylik_brutler: brutler.map((b) => ({ brut: b })), derece, baslangic: bas, tutar_1: p.tutarlar['1'], tutar_2: p.tutarlar['2'],
      tutar_3: p.tutarlar['3'], asgari: p.asgari, sgk_isci_orani: p.sgkIsci, issizlik_isci_orani: p.issizlikIsci, sgk_tavani: p.tavan }, C.params);
    if (R === null && FR.sunucuda) return null; // süre sınırı: hesap sunucuda (form gönderilir)
    const pl = R && R.aylar;
    if (!pl || !Array.isArray(pl.satirlar) || !pl.satirlar.every((r) => r && SATIR.every((k) => typeof r[k] === 'number'))
      || !['tutar', 'ortalama', 'indirimliAy'].concat(TOPLAM.map((k) => 'toplam_' + k)).every((k) => typeof R[k] === 'number')) return undefined;
    return { tutar: R.tutar, rows: pl.satirlar.map((r) => Object.fromEntries(SATIR.map((k) => [k, r[k]]))),
      toplam: Object.fromEntries(TOPLAM.map((k) => [k, R['toplam_' + k]])), ortalama: R.ortalama, indirimliAy: R.indirimliAy };
  };
  const hesapla = (brutler, derece, bas, p) => {
    if (FR && brutler.every((b) => Number.isFinite(b))) { const v = formulden(brutler, derece, bas, p); if (v !== undefined) return v; }
    if (brutler.length !== 12) throw new Error(E.ay);
    let poz = false;
    brutler.forEach((b) => { if (!Number.isFinite(b) || b < 0 || b >= AZAMI) throw new Error(E.ay); poz = poz || b > 0; });
    if (!poz) throw new Error(E.ay);
    if (!Object.prototype.hasOwnProperty.call(p.tutarlar, String(derece))) throw new Error(E.derece);
    if (bas < 1 || bas > 12) throw new Error(E.baslangic);
    const tutar = p.tutarlar[String(derece)], am = asgariMatrah(p);
    let kumA = 0, kumB = 0;
    const top = { brut: 0, gvMatrah: 0, indirim: 0, indirimliMatrah: 0, gvA: 0, gvB: 0, avantaj: 0 };
    const rows = brutler.map((b, i) => {
      const ay = i + 1, sgkM = Math.min(b, p.tavan);
      const sgk = r2(sgkM * p.sgkIsci / 100), iss = r2(sgkM * p.issizlikIsci / 100);
      const matrah = r2(b - sgk - iss);
      const indirim = ay >= bas ? r2(Math.min(tutar, Math.max(0, matrah))) : 0;
      const matrahB = r2(matrah - indirim);
      const ist = r2(C.incomeTaxCumulative(am * (ay - 1), am, 'ucret'));
      const hesA = r2(C.incomeTaxCumulative(kumA, matrah, 'ucret')), hesB = r2(C.incomeTaxCumulative(kumB, matrahB, 'ucret'));
      const gvA = r2(hesA - Math.min(hesA, ist)), gvB = r2(hesB - Math.min(hesB, ist));
      kumA = r2(kumA + matrah); kumB = r2(kumB + matrahB);
      const r = { ay, brut: b, gvMatrah: matrah, indirim, indirimliMatrah: matrahB, gvA, gvB, avantaj: r2(gvA - gvB) };
      Object.keys(top).forEach((k) => { top[k] = r2(top[k] + r[k]); });
      return r;
    });
    const aySay = rows.filter((r) => r.indirim > 0).length;
    return { tutar, rows, toplam: top, ortalama: aySay > 0 ? r2(top.avantaj / aySay) : 0, indirimliAy: aySay };
  };

  const wrap = document.querySelector('[data-plan-wrap]');
  const body = wrap.querySelector('[data-plan]'), foot = wrap.querySelector('[data-plan-foot]');
  const cell = (tr, t, r) => { const td = document.createElement('td'); if (r) td.className = 'r'; td.textContent = t; tr.appendChild(td); };
  const KOL = ['brut', 'gvMatrah', 'indirim', 'indirimliMatrah', 'gvA', 'gvB', 'avantaj'];
  const OZET = ['gvMatrah', 'indirim', 'gvA', 'gvB'];
  let son = null;

  const temizle = () => {
    son = null;
    ['avantaj', 'tutar', 'ortalama'].concat(OZET).forEach((k) => set('[data-o="' + k + '"]', '—'));
    body.textContent = ''; foot.textContent = ''; wrap.hidden = true;
  };
  const goster = (v) => {
    son = v;
    set('[data-o="avantaj"]', tl(v.toplam.avantaj)); set('[data-o="tutar"]', tl(v.tutar)); set('[data-o="ortalama"]', tl(v.ortalama));
    OZET.forEach((k) => set('[data-o="' + k + '"]', tl(v.toplam[k])));
    body.textContent = ''; foot.textContent = '';
    v.rows.forEach((r) => { const tr = document.createElement('tr'); cell(tr, AYLAR[r.ay - 1]); KOL.forEach((k) => cell(tr, C.tl(r[k]), true)); body.appendChild(tr); });
    const tr = document.createElement('tr'); tr.className = 'total'; cell(tr, 'Toplam'); KOL.forEach((k) => cell(tr, C.tl(v.toplam[k]), true)); foot.appendChild(tr);
    wrap.hidden = false;
  };

  const calc = () => {
    const mod = radio('mod') === 'aylik' ? 'aylik' : 'tek';
    root.querySelector('[data-mod-tek]').hidden = mod !== 'tek';
    root.querySelector('[data-mod-aylik]').hidden = mod !== 'aylik';
    C.clearErrors(f);
    const fail = (m) => {
      let alan = [];
      const k = Object.keys(HM).find((p) => m.startsWith(p));
      if (k === 'Brüt ücreti yalnızca') {
        alan = (mod === 'tek' ? ['brut'] : AY).filter((n) => { const x = C.num(f.elements[n].value); return x === null ? n === 'brut' : Number.isNaN(x); });
      } else if (k) alan = HM[k];
      C.markErrors(f, alan, m); temizle();
    };
    const girdi = mod === 'aylik' ? AY.some((n) => f.elements[n].value.trim() !== '') : f.brut.value.trim() !== '';
    if (!girdi) return temizle();
    let v;
    try {
      let brutler;
      if (mod === 'aylik') {
        brutler = AY.map((n) => { const x = C.num(f.elements[n].value); if (x !== null && Number.isNaN(x)) throw new Error(E.bicim); return x === null ? 0 : x; });
      } else {
        const x = C.num(f.brut.value);
        if (x === null || Number.isNaN(x)) throw new Error(E.bicim);
        if (x <= 0 || x >= AZAMI) throw new Error(E.brut);
        brutler = Array(12).fill(x);
      }
      const d = radio('derece'), b = f.baslangic.value;
      if (!/^[123]$/.test(d)) throw new Error(E.derece);
      if (!/^(?:[1-9]|1[0-2])$/.test(b)) throw new Error(E.baslangic);
      v = hesapla(brutler, parseInt(d, 10), parseInt(b, 10), params());
    } catch (e) { return fail(e.message); }
    if (v === null) return; // süre sınırı: hesap sunucuda
    goster(v);
  };

  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!son) return;
    const rows = [['Ay', 'Brüt ücret', 'GV matrahı', 'İndirim', 'İndirimli matrah', 'GV (indirimsiz)', 'GV (indirimli)', 'Avantaj']];
    son.rows.forEach((r) => rows.push([AYLAR[r.ay - 1]].concat(KOL.map((k) => C.tl(r[k])))));
    rows.push(['Toplam'].concat(KOL.map((k) => C.tl(son.toplam[k]))));
    C.csv('engellilik-indirimi.csv', rows);
  });
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
