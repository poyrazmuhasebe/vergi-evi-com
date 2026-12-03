/* degerlikonut aracı istemci hesabı — app/tools/degerlikonut/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/degerlikonut/Calculator.php (vergi, hisse, hesapla, form) ile birebir aynı hesap; parametreler ve hata metinleri
   #degerlikonut-data JSON bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-degerlikonut]'); if (!root || !window.Calc) return;
  const C = window.Calc;
  let J = {}; try { J = JSON.parse(document.getElementById('degerlikonut-data').textContent || '{}'); } catch (_) { return; }
  const P = J.P, E = J.E, N = J.N;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const T = (n) => C.tl(n) + '\u00a0TL';
  const fmt = (n, d) => { const s = C.tl(n, d); return s.includes(',') ? s.replace(/0+$/, '').replace(/,$/, '') : s; };
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };

  const vergi = (d) => {
    if (d <= P.alt) return 0;
    const v1 = (P.s2 - P.alt) * P.o1 / 1000, v2 = v1 + (P.s3 - P.s2) * P.o2 / 1000;
    if (d <= P.s2) return (d - P.alt) * P.o1 / 1000;
    if (d <= P.s3) return v1 + (d - P.s2) * P.o2 / 1000;
    return v2 + (d - P.s3) * P.o3 / 1000;
  };
  const hisse = (raw) => {
    const s = String(raw || '').replace(/%/g, '').trim();
    if (s === '') return 100;
    const m = s.match(/^(\d+)\s*\/\s*(\d+)$/);
    if (m) return parseInt(m[2], 10) > 0 ? parseInt(m[1], 10) / parseInt(m[2], 10) * 100 : NaN;
    const v = C.num(s); return v === null ? NaN : v;
  };
  const valid = (n, min, max) => n !== null && Number.isFinite(n) && n >= min && n <= max;

  const hesapla = (konutlar, muafiyet) => {
    // md. 45/3-a: önceki yıl değeri önceki yıl eşiğini aşmadıysa mükellefiyet bu yıl başlamaz (girilmemişse aşıldı sayılır)
    const tabiMi = (k) => k.d > P.alt && (k.o === null || k.o > P.oncekiAlt);
    let muafIndex = null;
    if (muafiyet) konutlar.forEach((k, i) => { if (tabiMi(k) && (muafIndex === null || k.d < konutlar[muafIndex].d)) muafIndex = i; });
    let toplam = 0, tabi = 0;
    const satirlar = konutlar.map((k, i) => {
      const t = tabiMi(k), vg = t ? vergi(k.d) : 0, pay = vg * k.h / 100, muaf = i === muafIndex, odenecek = muaf ? 0 : C.round2(pay);
      if (t) tabi++;
      toplam += odenecek;
      return { no: k.no, deger: k.d, hisse: k.h, tabi: t, baslamadi: k.d > P.alt && !t, vergi: C.round2(vg), odenecek, muaf };
    });
    toplam = C.round2(toplam);
    const t1 = Math.floor(toplam * 100 / 2 + 1e-6) / 100;
    return { satirlar, toplam, taksit1: t1, taksit2: C.round2(toplam - t1), tabiSayisi: tabi, muafIndex };
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse yukarıdaki yedek hesap çalışır (Calculator::formul ile aynı girdiler).
  const FR = window.Formul ? window.Formul.arac('degerlikonut') : null;
  const formulHesap = (konutlar, muafiyet) => {
    if (!FR || konutlar.some((k) => !Number.isFinite(k.d) || !Number.isFinite(k.h) || (k.o !== null && !Number.isFinite(k.o)))) return null;
    const c = FR.hesapla({ konutlar: konutlar.map((k) => ({ deger: k.d, hisse: k.h, onceki: k.o })), muafiyet: muafiyet ? 1 : 0,
      alt_sinir: P.alt, sinir_2: P.s2, sinir_3: P.s3, oran_1: P.o1, oran_2: P.o2, oran_3: P.o3, onceki_alt_sinir: P.oncekiAlt }, C.params);
    if (!c || !c.satirlar || !Array.isArray(c.satirlar.satirlar) || c.satirlar.satirlar.length !== konutlar.length) return null;
    return {
      satirlar: c.satirlar.satirlar.map((s, i) => ({ no: konutlar[i].no, deger: konutlar[i].d, hisse: konutlar[i].h, tabi: s.tabi, baslamadi: s.baslamadi,
        vergi: s.vergi, odenecek: s.odenecek, muaf: s.muaf })),
      toplam: c.toplam, taksit1: c.taksit1, taksit2: c.taksit2, tabiSayisi: c.tabiSayisi, muafIndex: c.muafSatir > 0 ? c.muafSatir - 1 : null,
    };
  };

  // Satır görünürlüğü: dolu son satıra kadar + "Konut ekle"
  const rows = [...root.querySelectorAll('[data-satir]')], ekle = root.querySelector('[data-ekle]');
  const gorunur = () => rows.filter((r) => !r.hidden).length;
  rows.forEach((r) => { if (r.hasAttribute('data-bos')) r.hidden = true; });
  const ekleGoster = () => { ekle.hidden = gorunur() >= N; };
  ekle.addEventListener('click', () => { const r = rows.find((x) => x.hidden); if (r) { r.hidden = false; r.querySelector('input').focus(); } ekleGoster(); });
  ekleGoster();

  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('degerlikonut-hata'));
  const inv = (n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['degerlikonut-hata-js'].concat(strip(x)).join(' ')); };
  const clearInv = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const tbody = root.querySelector('[data-o-satirlar]');
  const temizle = (bos) => {
    ['toplam', 'toplam2', 'taksit1', 'taksit2'].forEach((k) => set(k, bos && k === 'toplam' ? T(0) : '—'));
    tbody.replaceChildren(); root.querySelector('[data-not-muaf]').hidden = true; root.querySelector('[data-not-yok]').hidden = true;
  };

  const calc = () => {
    err.hidden = true; clearInv();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const fail = (m, alan) => { err.textContent = m; err.hidden = false; inv(alan); temizle(false); };
    const konutlar = [];
    let girdi = false;
    for (let i = 1; i <= N; i++) if (f.elements['deger_' + i].value.trim() !== '') girdi = true;
    if (!girdi) return temizle(true);
    for (let i = 1; i <= N; i++) {
      const ds = f.elements['deger_' + i].value.trim(), hs = f.elements['hisse_' + i].value.trim(), os = f.elements['onceki_' + i].value.trim();
      if (ds === '') { if (hs !== '' || os !== '') return fail(E.hissesiz, 'deger_' + i); continue; }
      const d = C.num(ds);
      if (Number.isNaN(d)) return fail(E.bicim, 'deger_' + i);
      const h = hisse(hs);
      if (Number.isNaN(h)) return fail(E.hisse, 'hisse_' + i);
      if (!valid(d, 1e-9, 1e12)) return fail(E.deger, 'deger_' + i);
      if (h <= 0 || h > 100) return fail(E.hisse, 'hisse_' + i);
      const o = C.num(os);
      if (Number.isNaN(o)) return fail(E.bicim, 'onceki_' + i);
      if (o !== null && !valid(o, 1e-9, 1e12)) return fail(E.onceki, 'onceki_' + i);
      konutlar.push({ no: i, d, h, o });
    }
    const muafEl = f.querySelector('[name="muafiyet"]:checked');
    const muaf = !muafEl || muafEl.value !== '0';
    let r;
    try { r = formulHesap(konutlar, muaf) || hesapla(konutlar, muaf); } catch (e) { return fail(e.message, e && e.alan ? e.alan : ''); }
    set('toplam', T(r.toplam)); set('toplam2', T(r.toplam)); set('taksit1', T(r.taksit1)); set('taksit2', T(r.taksit2));
    tbody.replaceChildren(...r.satirlar.map((s) => {
      const tr = document.createElement('tr');
      const cells = [s.no + '. konut' + (s.muaf ? ' (muaf)' : (s.baslamadi ? ' (mükellefiyet başlamadı)' : (!s.tabi ? ' (sınırın altında)' : ''))), T(s.deger), T(s.vergi), '%' + fmt(s.hisse, 4), T(s.odenecek)];
      cells.forEach((t, j) => { const td = document.createElement('td'); td.textContent = t; if (j > 0) td.className = 'r'; tr.appendChild(td); });
      return tr;
    }));
    const nm = root.querySelector('[data-not-muaf]');
    nm.hidden = r.muafIndex === null;
    if (r.muafIndex !== null) root.querySelector('[data-o-muaf]').textContent = r.satirlar[r.muafIndex].no + '. konut';
    root.querySelector('[data-not-yok]').hidden = r.tabiSayisi !== 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
