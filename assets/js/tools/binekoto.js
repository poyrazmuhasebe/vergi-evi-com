/* binekoto aracı istemci hesabı — app/tools/binekoto/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/binekoto/Calculator.php (kira, plan, amortisman, cari, hesapla, form) ile birebir aynı hesap ve aynı metinler.
  const root = document.querySelector('[data-binekoto]'); if (!root || !window.Calc) return;
  const { num, tl, round2 } = window.Calc;
  let P = {}; try { P = JSON.parse(document.getElementById('bo-params').textContent || '{}'); } catch (_) { P = {}; }
  const TAB = P.sinirlar || {}, YIL = Array.isArray(P.yillar) ? P.yillar : [], ORAN = Number(P.oran);
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const PARA = ['kira', 'maliyet', 'otv', 'kdv', 'yakit', 'bakim', 'sigorta', 'otopark', 'otoyol', 'faiz', 'diger', 'mtv'];
  const CARI = ['yakit', 'bakim', 'sigorta', 'otopark', 'otoyol', 'faiz', 'diger', 'mtv'];
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const M = (n) => tl(round2(n)) + '\u00a0TL';
  const T = (n) => tl(n) + '\u00a0TL';
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const floor2 = (n) => Math.floor(n * 100 + 1e-6) / 100;
  const ayGun = (y, m) => new Date(Date.UTC(y, m, 0)).getUTCDate();
  const tam = (s) => (/^\d{1,4}$/.test(s) ? parseInt(s, 10) : null);
  const sum = (a) => a.reduce((x, y) => x + y, 0);

  const kira = (g, s) => {
    const birim = g.kdvIstisna ? g.tutar * (1 + g.kdv / 100) : g.tutar;
    let adet, sinirGunluk, sinir;
    if (g.tur === 'gunluk') { adet = g.gun; sinirGunluk = floor2(s.kira / g.ayGun); sinir = floor2(s.kira * g.gun / g.ayGun); }
    else { adet = g.ay; sinirGunluk = 0; sinir = s.kira * g.ay; }
    const toplam = birim * adet, gider = g.muaf ? toplam : Math.min(toplam, sinir), asan = toplam - gider;
    const indKdv = g.kdvIstisna ? 0 : gider * g.kdv / 100, kdvKkeg = g.kdvIstisna ? 0 : asan * g.kdv / 100;
    return { tur: g.tur, adet, aylikSinir: s.kira, sinirGunluk, ayGun: g.ayGun, toplam, sinir: g.muaf ? 0 : sinir, gider, asan, indKdv, kdvKkeg, kkeg: asan + kdvKkeg };
  };
  const plan = (esas, omur, yontem, yil, kistAy) => {
    const kurus = Math.round(esas * 100), normalOran = 1 / omur, oran = yontem === 'azalan' ? Math.min(2 * normalOran, P.azalanAzami ?? 0.5) : normalOran;
    const yillik = Math.round(kurus * normalOran); let kalan = kurus; const rows = [];
    for (let i = 0; i < omur; i++) {
      let a;
      if (i === omur - 1) a = kalan;
      else { const t = yontem === 'azalan' ? Math.round(kalan * oran) : yillik; a = i === 0 && kistAy < 12 ? Math.round(t * kistAy / 12) : t; }
      a = Math.min(a, kalan); kalan -= a; rows.push({ yil: yil + i, kurus: a });
    }
    return rows;
  };
  const amortisman = (g, s, hy) => {
    const vergiTop = g.otv + g.kdv, maliyeteEkle = g.vergi === 'maliyet', esas = g.maliyet + (maliyeteEkle ? vergiTop : 0);
    const vergili = maliyeteEkle || g.ikinciEl, sinirTutar = vergili ? s.amortVergili : s.amort;
    const sinirEsas = g.muaf ? esas : Math.min(esas, sinirTutar), kistAy = g.muaf ? 12 : 13 - g.ay;
    const tm = plan(esas, g.omur, g.yontem, g.yil, kistAy), sn = plan(sinirEsas, g.omur, g.yontem, g.yil, kistAy);
    let hesap = null;
    const rows = tm.map((r, i) => { const row = { yil: r.yil, amortisman: r.kurus / 100, gider: sn[i].kurus / 100, kkeg: (r.kurus - sn[i].kurus) / 100 }; if (r.yil === hy) hesap = row; return row; });
    const vergiGider = maliyeteEkle ? 0 : (g.muaf ? vergiTop : Math.min(vergiTop, s.otvkdv));
    const tA = sum(tm.map((r) => r.kurus)), tG = sum(sn.map((r) => r.kurus));
    return { edinimYili: g.yil, vergiTop, maliyeteEkle, esas, sinirTutar: g.muaf ? 0 : sinirTutar, vergili, sinirEsas, kistAy,
      oran: (g.yontem === 'azalan' ? Math.min(2 / g.omur, P.azalanAzami ?? 0.5) : 1 / g.omur) * 100, rows, toplamAmortisman: tA / 100, toplamGider: tG / 100, toplamKkeg: (tA - tG) / 100,
      hesap, otvkdvSinir: s.otvkdv, vergiGider, vergiKkeg: maliyeteEkle ? 0 : vergiTop - vergiGider };
  };
  const cari = (c, oran, muaf, kiraya) => {
    const satirlar = {}; const t = { tutar: 0, gider: 0, kkeg: 0 };
    CARI.forEach((k) => { const x = c[k] ?? 0, gider = k === 'mtv' ? (kiraya ? x : 0) : (muaf ? x : x * oran / 100); satirlar[k] = { tutar: x, gider, kkeg: x - gider }; t.tutar += x; t.gider += gider; t.kkeg += x - gider; });
    return Object.assign({ satirlar }, t);
  };
  // Sonuç notları (Calculator::notlar ile aynı; formül ve yedek hesap ortak)
  const notlarYap = (g, muaf, kiraya, k, a, c) => {
    const hy = g.yil, notlar = [];
    if (muaf) notlar.push('Faaliyeti binek otomobil kiralama veya işletme olan işletmenin bu amaçla kullandığı araç seçildi: kira, ÖTV ve KDV, amortisman ve cari gider kısıtlamaları ile kıst amortisman uygulanmadı.');
    if (k && k.asan > 0) notlar.push(g.kira.kdvIstisna
      ? 'KDV indirimi yapılamadığı için kira sınırı KDV dahil bedele uygulandı; sınırı aşan ' + T(k.asan) + ' kanunen kabul edilmeyen giderdir.'
      : 'Kira sınırını aşan ' + T(k.asan) + ' ile buna ait ' + T(k.kdvKkeg) + ' KDV kanunen kabul edilmeyen gidere eklendi; bu KDV indirim konusu yapılamaz.');
    if (a) {
      const ey = g.amort.yil;
      if (!muaf && a.sinirEsas < a.esas) notlar.push('Amortismana esas tutar ' + T(a.esas) + ', ' + ey + ' yılı sınırı ' + T(a.sinirTutar) + ': her yıl ayrılan amortismanın sınıra isabet eden kısmı gider yazılır, kalanı kanunen kabul edilmeyen giderdir.');
      if (a.vergiKkeg > 0) notlar.push('ÖTV ve KDV toplamı ' + T(a.vergiTop) + ' ' + ey + ' yılı sınırını (' + T(a.otvkdvSinir) + ') aştı; aşan ' + T(a.vergiKkeg) + ' kanunen kabul edilmeyen giderdir.');
      if (!a.maliyeteEkle && a.vergiTop > 0 && ey !== hy) notlar.push('ÖTV ve KDV gideri edinim yılı olan ' + ey + ' hesap döneminde dikkate alınır; ' + hy + ' özetine eklenmedi.');
      const son = a.rows[a.rows.length - 1].yil;
      if (a.hesap === null) notlar.push(hy < ey ? 'Araç ' + ey + ' yılında edinildiği için ' + hy + ' hesap döneminde amortisman yok.' : 'Amortisman ' + son + ' yılında tamamlandı; ' + hy + ' hesap döneminde amortisman yok.');
      if (a.kistAy < 12 && a.rows.length > 1) notlar.push('Kıst amortisman: ' + ey + ' yılında ' + a.kistAy + '/12 ay ayrıldı; ayrılamayan kısım faydalı ömrün son yılı olan ' + son + ' yılında gider yazılır.');
    }
    if (c && c.satirlar.mtv.tutar > 0) notlar.push(kiraya
      ? 'Araç kiralama işletmesinin kiraya verdiği araç seçildi: motorlu taşıtlar vergisi gider yazıldı (197 sayılı Kanun md. 14).'
      : (muaf
        ? 'Kısıtlama uygulanmayan faaliyette de motorlu taşıtlar vergisi gider yazılamaz; tamamı kanunen kabul edilmeyen giderdir. Yalnız araç kiralama işletmesinin kiraya verdiği araçların vergisi gider yazılır.'
        : 'Motorlu taşıtlar vergisi binek otomobillerde gider yazılamaz; tamamı kanunen kabul edilmeyen giderdir.'));
    return notlar;
  };
  const hesapla = (g, table, oran) => {
    const hy = g.yil, kiraya = !!g.kiraya, muaf = g.muaf || kiraya;
    const k = g.kira ? kira(Object.assign({}, g.kira, { muaf }), table[hy]) : null;
    const a = g.amort ? amortisman(Object.assign({}, g.amort, { muaf }), table[g.amort.yil], hy) : null;
    const c = g.cari ? cari(g.cari, oran, muaf, kiraya) : null;
    const vergiYilda = a !== null && !a.maliyeteEkle && a.edinimYili === hy;
    const ozet = {
      kira: { gider: k ? k.gider : 0, kkeg: k ? k.kkeg : 0 },
      vergi: { gider: vergiYilda ? a.vergiGider : 0, kkeg: vergiYilda ? a.vergiKkeg : 0 },
      amort: { gider: a && a.hesap ? a.hesap.gider : 0, kkeg: a && a.hesap ? a.hesap.kkeg : 0 },
      cari: { gider: c ? c.gider : 0, kkeg: c ? c.kkeg : 0 },
    };
    ozet.toplam = { gider: ozet.kira.gider + ozet.vergi.gider + ozet.amort.gider + ozet.cari.gider, kkeg: ozet.kira.kkeg + ozet.vergi.kkeg + ozet.amort.kkeg + ozet.cari.kkeg };
    return { yil: hy, muaf, kiraya, kira: k, amort: a, cari: c, ozet, notlar: notlarYap(g, muaf, kiraya, k, a, c) };
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler). Formül yoksa/hata verirse null (yedek hesap).
  const FR = window.Formul ? window.Formul.arac('binekoto') : null;
  const formulHesap = (g, table, oran) => {
    const hy = g.yil, kiraya = !!g.kiraya, muaf = g.muaf || kiraya, kg = g.kira, ag = g.amort, cg = g.cari;
    if (!FR || (kg && !(table[hy] && table[hy].kira)) || (ag && (!(table[ag.yil] && table[ag.yil].amort) || ag.omur < 1))) return null;
    const s = ag ? table[ag.yil] : null;
    const cariListe = cg ? CARI.map((key) => ({ kalem: key, tutar: cg[key] ?? 0 })) : [];
    const girdi = { hesap_yili: hy, muaf: g.muaf ? 1 : 0, kiraya: kiraya ? 1 : 0,
      kira_var: kg ? 1 : 0, kira_gunluk: kg && kg.tur === 'gunluk' ? 1 : 0, kira_tutari: kg ? kg.tutar : 0, kira_ay_sayisi: kg ? kg.ay : 0, kira_gun: kg ? kg.gun : 0,
      kira_ay_gunu: kg ? kg.ayGun : 0, kira_kdv: kg ? kg.kdv : 0, kdv_istisna: kg && kg.kdvIstisna ? 1 : 0, kira_siniri: kg ? table[hy].kira : 0,
      amort_var: ag ? 1 : 0, edinim_yili: ag ? ag.yil : 0, edinim_ayi: ag ? ag.ay : 0, maliyet: ag ? ag.maliyet : 0, otv: ag ? ag.otv : 0, kdv: ag ? ag.kdv : 0,
      vergi_maliyete: !ag || ag.vergi === 'maliyet' ? 1 : 0, ikinci_el: ag && ag.ikinciEl ? 1 : 0, omur: ag ? ag.omur : 0, yontem: ag && ag.yontem === 'azalan' ? 'azalan' : 'normal',
      otvkdv_siniri: s ? s.otvkdv : 0, amort_siniri: s ? s.amort : 0, amort_vergili_siniri: s ? s.amortVergili : 0,
      cari_var: cg ? 1 : 0, cari_giderler: cariListe, gider_orani: oran };
    const r = FR.hesapla(girdi, window.Calc.params);
    if (!r || !r.amortRows || !Array.isArray(r.amortRows.satirlar) || !r.cariRows || !Array.isArray(r.cariRows.satirlar)) return null;
    const k = kg ? { tur: kg.tur, adet: kg.tur === 'gunluk' ? kg.gun : kg.ay, aylikSinir: table[hy].kira, sinirGunluk: r.kiraSinirGunluk, ayGun: kg.ayGun, toplam: r.kiraToplam,
      sinir: r.kiraSinir, gider: r.kiraGider, asan: r.kiraAsan, indKdv: r.kiraIndKdv, kdvKkeg: r.kiraKdvKkeg, kkeg: r.kiraKkeg } : null;
    let a = null;
    if (ag) {
      if (r.amortRows.satirlar.length !== ag.omur) return null;
      let hesap = null;
      const rows = r.amortRows.satirlar.map((x) => { const row = { yil: x.yil, amortisman: x.amortisman, gider: x.gider, kkeg: x.kkeg }; if (x.yil === hy) hesap = row; return row; });
      a = { edinimYili: ag.yil, vergiTop: r.vergiTop, maliyeteEkle: ag.vergi === 'maliyet', esas: r.esas, sinirTutar: r.sinirTutar, vergili: r.vergili, sinirEsas: r.sinirEsas,
        kistAy: r.kistAy, oran: r.amortOran, rows, toplamAmortisman: r.toplamAmortisman, toplamGider: r.toplamGider, toplamKkeg: r.toplamKkeg, hesap, otvkdvSinir: s.otvkdv,
        vergiGider: r.vergiGider, vergiKkeg: r.vergiKkeg };
    }
    let c = null;
    if (cg) {
      if (r.cariRows.satirlar.length !== CARI.length) return null;
      const satirlar = {};
      CARI.forEach((key, i) => { const x = r.cariRows.satirlar[i]; satirlar[key] = { tutar: cg[key] ?? 0, gider: x.gider, kkeg: x.kkeg }; });
      c = { satirlar, tutar: r.cariTutar, gider: r.cariGider, kkeg: r.cariKkeg };
    }
    const ozet = {
      kira: { gider: k ? k.gider : 0, kkeg: k ? k.kkeg : 0 }, vergi: { gider: r.ozetVergiGider, kkeg: r.ozetVergiKkeg },
      amort: { gider: a && a.hesap ? a.hesap.gider : 0, kkeg: a && a.hesap ? a.hesap.kkeg : 0 }, cari: { gider: c ? c.gider : 0, kkeg: c ? c.kkeg : 0 },
      toplam: { gider: r.toplamOzetGider, kkeg: r.toplamOzetKkeg },
    };
    return { yil: hy, muaf, kiraya, kira: k, amort: a, cari: c, ozet, notlar: notlarYap(g, muaf, kiraya, k, a, c) };
  };
  const form = () => {
    const fail = (m, alan) => ({ sonuc: null, hata: m, hataAlan: alan });
    const n = {}; PARA.forEach((k) => { n[k] = num(f.elements[k].value); });
    const bad = PARA.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', bad);
    const neg = PARA.filter((k) => n[k] !== null && n[k] < 0);
    if (neg.length) return fail('Tutarlar negatif olamaz.', neg);
    const big = PARA.filter((k) => n[k] !== null && n[k] > 1e13);
    if (big.length) return fail('Tutar en fazla 10.000.000.000.000\u00a0TL olabilir.', big);
    const yil = tam(f.yil.value) ?? 0;
    if (!YIL.includes(yil)) return fail('Hesap dönemini listeden seçin.', ['yil']);
    const g = { yil, muaf: f.muaf.checked, kiraya: f.kiraya.checked, kira: null, amort: null, cari: null };
    if (n.kira !== null) {
      if (!TAB[yil]) { const ys = Object.keys(TAB).map(Number); return fail(yil + ' yılı kira sınırı sınır tablosunda yok; kira bölümü yalnız ' + Math.min(...ys) + '–' + Math.max(...ys) + ' hesap dönemlerinde hesaplanır. Kira bedelini boş bırakın ya da bu yıllardan birini seçin.', ['kira', 'yil']); }
      const kdv = num(f.kdv_orani.value.trim());
      if (kdv === null || Number.isNaN(kdv) || kdv < 0 || kdv > 100) return fail('KDV oranını 0 ile 100 arasında girin (ör. 20).', ['kdv_orani']);
      const tur = radio('kira_tur') === 'gunluk' ? 'gunluk' : 'aylik';
      let ay = 0, gun = 0, kiraAy = 1;
      if (tur === 'aylik') {
        ay = tam(f.ay_sayisi.value.trim()) ?? 0;
        if (ay < 1 || ay > 12) return fail('Kira ödenen ay sayısı 1 ile 12 arasında bir tam sayı olmalıdır.', ['ay_sayisi']);
      } else {
        gun = tam(f.gun.value.trim()) ?? 0;
        if (gun < 1 || gun > 366) return fail('Kiralama gün sayısı 1 ile 366 arasında bir tam sayı olmalıdır.', ['gun']);
        kiraAy = tam(f.kira_ay.value) ?? 0;
        if (kiraAy < 1 || kiraAy > 12) return fail('Kiralamanın yapıldığı ayı seçin.', ['kira_ay']);
      }
      g.kira = { tur, tutar: n.kira, ay, gun, ayGun: ayGun(yil, kiraAy), kdv, kdvIstisna: f.kdv_istisna.checked };
    }
    if (n.maliyet !== null || n.otv !== null || n.kdv !== null) {
      if (n.maliyet === null || n.maliyet <= 0) return fail('ÖTV ve KDV hariç maliyet bedelini girin (0\'dan büyük olmalı).', ['maliyet']);
      let e = f.edinim.value.trim();
      const t = /^(\d{1,2})\.(\d{1,2})\.(\d{4})$/.exec(e);
      if (t) e = t[3] + '-' + t[2].padStart(2, '0') + '-' + t[1].padStart(2, '0');
      const d = window.Calc.date(e);
      if (!d) return fail('Edinim tarihini GG.AA.YYYY biçiminde girin.', ['edinim']);
      const ey = d.getUTCFullYear();
      if (!TAB[ey]) { const ys = Object.keys(TAB).map(Number); return fail(ey + ' yılında edinilen araçlar için sınır tablosunda değer yok; tablodaki yıllar: ' + Math.min(...ys) + '–' + Math.max(...ys) + '.', ['edinim']); }
      const omur = tam(f.omur.value.trim()) ?? 0;
      if (omur < 1 || omur > 50) return fail('Faydalı ömür 1 ile 50 yıl arasında bir tam sayı olmalıdır.', ['omur']);
      g.amort = { yil: ey, ay: d.getUTCMonth() + 1, maliyet: n.maliyet, otv: n.otv ?? 0, kdv: n.kdv ?? 0, vergi: radio('vergi') === 'gider' ? 'gider' : 'maliyet',
        ikinciEl: f.ikinci_el.checked, omur, yontem: radio('yontem') === 'azalan' ? 'azalan' : 'normal' };
    }
    const c = {}; let cariVar = false;
    CARI.forEach((k) => { c[k] = n[k] ?? 0; cariVar = cariVar || n[k] !== null; });
    if (cariVar) g.cari = c;
    if (!g.kira && !g.amort && !g.cari) return { sonuc: null, hata: null, hataAlan: [] };
    try { return { sonuc: formulHesap(g, TAB, ORAN) || hesapla(g, TAB, ORAN), hata: null, hataAlan: [] }; } catch (e) {
      if (window.Formul && e instanceof window.Formul.DogrulamaHatasi) return fail(e.message, e.alan ? e.alan.split(',') : []); // panelde eklenen doğrulama
      throw e;
    }
  };
  const radio = (nm) => (f.querySelector('[name="' + nm + '"]:checked') || {}).value;
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('binekoto-hata'));
  const inv = (names) => names.forEach((nm) => { const x = f.elements[nm]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['binekoto-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const paramNot = (y, p, o) => (!p
    ? y + ' yılı sınırları sınır tablosunda yok; bu hesap döneminde kira bölümü hesaplanmaz. Cari giderlerde gider yazılabilecek oran %' + fmt(o)
      + '. Amortisman ve ÖTV-KDV sınırında aracın edinildiği yılın tutarı uygulanır.'
    : y + ' sınırları: aylık kira ' + tl(p.kira, 0) + '\u00a0TL (KDV hariç), ÖTV ve KDV gider sınırı ' + tl(p.otvkdv, 0)
    + '\u00a0TL, amortisman sınırı ' + tl(p.amort, 0) + '\u00a0TL (vergiler maliyete eklenmiş ya da ikinci el ' + tl(p.amortVergili, 0) + '\u00a0TL). Cari giderlerde gider yazılabilecek oran %'
    + fmt(o) + '. Amortisman ve ÖTV-KDV sınırında aracın edinildiği yılın tutarı uygulanır.');
  const kiraAcik = (k) => (k.tur === 'gunluk'
    ? tl(k.aylikSinir) + '\u00a0TL ÷ ' + k.ayGun + ' gün = ' + tl(k.sinirGunluk) + '\u00a0TL/gün; ' + k.adet + ' gün için ' + tl(k.sinir) + '\u00a0TL'
    : tl(k.aylikSinir) + '\u00a0TL × ' + k.adet + ' ay = ' + tl(k.sinir) + '\u00a0TL');
  const sec = (nm, on) => { root.querySelector('[data-sec="' + nm + '"]').hidden = !on; };
  const clear = () => {
    root.querySelectorAll('.tool-result td[data-o], .tool-result b[data-o]').forEach((el) => { el.textContent = '—'; });
    ['kira', 'amort', 'cari'].forEach((nm) => sec(nm, false));
    root.querySelector('[data-o-notlar]').hidden = true;
  };
  const tur = () => { const g = radio('kira_tur') === 'gunluk'; f.querySelectorAll('[data-k]').forEach((el) => { el.hidden = (el.dataset.k === 'gunluk') !== g; }); };
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } valid();
    tur();
    const y = tam(f.yil.value) ?? 0;
    if (YIL.includes(y)) { root.querySelector('[data-o-param]').textContent = paramNot(y, TAB[y] || null, ORAN); root.querySelector('[data-o-yil]').textContent = String(y); }
    if (!PARA.some((k) => f.elements[k].value.trim() !== '')) return clear();
    const r = form();
    if (r.hata) { err.textContent = r.hata; err.hidden = false; inv(r.hataAlan); return clear(); }
    if (!r.sonuc) return clear();
    const v = r.sonuc, o = v.ozet;
    set('ozetGider', M(o.toplam.gider));
    ['kira', 'vergi', 'amort', 'cari', 'toplam'].forEach((k) => { set('oz-' + k + '-gider', M(o[k].gider)); set('oz-' + k + '-kkeg', M(o[k].kkeg)); });
    const k = v.kira; sec('kira', !!k);
    if (k) {
      set('kiraBirim', f.kdv_istisna.checked ? 'KDV dahil' : 'KDV hariç'); set('kiraToplam', M(k.toplam)); set('kiraSinirAcik', v.muaf ? 'Uygulanmaz' : kiraAcik(k));
      set('kiraGider', M(k.gider)); set('kiraAsan', M(k.asan)); set('kiraIndKdv', M(k.indKdv)); set('kiraKdvKkeg', M(k.kdvKkeg)); set('kiraKkeg', M(k.kkeg));
    }
    const a = v.amort; sec('amort', !!a);
    if (a) {
      set('amEsas', M(a.esas)); set('amYil', String(a.edinimYili)); set('amSinir', v.muaf ? 'Uygulanmaz' : M(a.sinirTutar)); set('amSinirEsas', M(a.sinirEsas));
      set('amOran', '%' + fmt(a.oran)); set('amVergi', M(a.vergiTop));
      set('amVergiGider', a.maliyeteEkle ? 'Maliyete eklendi' : M(a.vergiGider)); set('amVergiKkeg', a.maliyeteEkle ? 'Maliyete eklendi' : M(a.vergiKkeg));
      set('amTopA', M(a.toplamAmortisman)); set('amTopG', M(a.toplamGider)); set('amTopK', M(a.toplamKkeg));
      root.querySelector('[data-o-plan]').replaceChildren(...a.rows.map((row) => {
        const tr = document.createElement('tr');
        [String(row.yil), M(row.amortisman), M(row.gider), M(row.kkeg)].forEach((t, i) => { const td = document.createElement('td'); if (i) td.className = 'r'; td.textContent = t; tr.appendChild(td); });
        return tr;
      }));
    }
    const c = v.cari; sec('cari', !!c);
    if (c) {
      CARI.forEach((key) => { const x = c.satirlar[key]; set('c-' + key + '-tutar', M(x.tutar)); set('c-' + key + '-gider', M(x.gider)); set('c-' + key + '-kkeg', M(x.kkeg)); });
      set('c-tutar', M(c.tutar)); set('c-gider', M(c.gider)); set('c-kkeg', M(c.kkeg));
    }
    const ul = root.querySelector('[data-o-notlar]');
    ul.replaceChildren(...v.notlar.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; })); ul.hidden = v.notlar.length === 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  tur();
  if (PARA.some((k) => f.elements[k].value.trim() !== '')) calc();
});
