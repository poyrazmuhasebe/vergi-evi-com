/* Vekâlet ücreti (AAÜT) ortak motoru — app/tools/vekalet/Calculator.php (formulGirdisi, kod) ile birebir aynı yedek hesap.
   vekalet.js (formül yolu bunun üstünde) ve icramasrafi.js (icra vekâlet ücreti) kullanır. J: { T, K, TURLER, KIRA, BIRINCI }. */
window.VekaletMotor = (J) => {
  'use strict';
  const T = J.T, K = J.K, C = window.Calc;
  const r2 = C.round2;
  const hata = (msg, alan) => { const e = new Error(msg); e.alan = alan; return e; };
  const sn = (x) => (x === null || x === undefined ? -1 : (Number.isFinite(x) && Math.abs(x) <= 1e15 ? x : -2));
  const tarifeAt = (tarih) => { let s = null; T.forEach((t) => { if (t.yururluk <= tarih) s = t; }); return s; };
  // Calculator::formulGirdisi ile aynı eşleme
  const girdi = (g, t) => ({
    tur: g.tur, kira_tur: g.kira_tur, kabul: sn(g.kabul), red: sn(g.red), aylik: sn(g.aylik), eski_kira: sn(g.eski_kira), takip: sn(g.takip),
    kesinlesen: sn(g.kesinlesen), odeme: g.odeme ? 1 : 0, tahliye_takibi: g.tahliye ? 1 : 0, erken: g.erken ? 1 : 0, maddi: g.maddi ? 1 : 0,
    maktu: Object.prototype.hasOwnProperty.call(t.maktu, g.mahkeme) ? t.maktu[g.mahkeme] : 0, sadece_maktu: J.BIRINCI.includes(g.mahkeme) ? 1 : 0,
    icra_maktu: t.maktu.icra_dairesi, tahliye_maktu: t.maktu.tahliye_takibi, icra_esik: t.icra_esik,
    erken_kat: K.erken, odeme_kat: K.odeme_suresi, ust_kat: K.ust_kat,
    dilimler: t.nispi.map(([genislik, oran]) => ({ genislik, oran })),
  });

  const nispi = (tutar, dilimler) => {
    let alt = 0, toplam = 0; const dokum = [];
    for (const d of dilimler) {
      const ust = d.genislik === null ? null : alt + d.genislik;
      const parca = Math.max(0, (ust === null ? tutar : Math.min(tutar, ust)) - alt);
      const ucret = parca * d.oran / 100;
      toplam += ucret;
      dokum.push({ alt, ust, oran: d.oran, tutar: parca, ucret });
      if (ust === null || tutar <= ust) break;
      alt = ust;
    }
    return [toplam, dokum];
  };
  const kod = (x) => {
    const tur = x.tur;
    if (!J.TURLER.includes(tur)) throw hata('Hesap türünü seçin.', 'tur');
    if (tur !== 'icra' && !(x.maktu > 0)) throw hata('Mahkemeyi veya işi seçin.', 'mahkeme');
    if (tur === 'dava') {
      if (!(x.kabul >= 0 && x.kabul <= 1e12)) throw hata('Kabul edilen tutar 0 ile 1 trilyon TL arasında olmalı.', 'kabul');
      if (!(x.red >= 0 && x.red <= 1e12)) throw hata('Reddedilen tutar 0 ile 1 trilyon TL arasında olmalı.', 'red');
      if (!(x.kabul + x.red > 0 || x.sadece_maktu === 1)) throw hata('Kabul edilen ya da reddedilen tutarı girin.', 'kabul');
    }
    if (tur === 'kira') {
      if (!J.KIRA.includes(x.kira_tur)) throw hata('Kira veya nafaka davasının türünü seçin.', 'kira_tur');
      if (!(x.aylik > 0 && x.aylik <= 1e10)) throw hata('Aylık kira veya nafaka tutarını girin (0\'dan büyük).', 'aylik');
      if (x.kira_tur === 'tespit' && !(x.eski_kira >= 0 && x.eski_kira < x.aylik)) throw hata('Tespit edilen kira, eski kiradan büyük olmalı.', 'eski_kira');
    }
    if (tur === 'icra' && x.tahliye_takibi !== 1) {
      if (!(x.takip > 0 && x.takip <= 1e12)) throw hata('Takip tutarını girin (0\'dan büyük).', 'takip');
      if (!(x.kesinlesen === -1 || (x.kesinlesen > 0 && x.kesinlesen <= x.takip))) throw hata('Kesinleşen miktar 0\'dan büyük ve takip tutarından fazla olmamalı.', 'kesinlesen');
    }
    const kiraTutari = tur === 'kira' ? (x.kira_tur === 'tespit' ? (x.aylik - x.eski_kira) * 12 : x.aylik * 12) : 0;
    const esas = tur === 'dava' ? x.kabul : (tur === 'kira' ? kiraTutari : (tur === 'icra' ? (x.tahliye_takibi === 1 ? 0 : x.takip) : 0));
    const [ham, dokum] = nispi(esas, x.dilimler);
    const n1 = r2(ham);
    const red = tur === 'dava' ? x.red : 0;
    const nRed = r2(nispi(red, x.dilimler)[0]);
    const maktu = x.maktu;
    const sadece = x.sadece_maktu === 1 || tur === 'maktu';
    const sinir = x.kesinlesen < 0 ? x.takip : x.kesinlesen;
    let davaci;
    if (tur === 'icra') davaci = x.tahliye_takibi === 1 ? x.tahliye_maktu : (x.takip <= x.icra_esik ? Math.min(x.icra_maktu, sinir) : n1);
    else if (sadece) davaci = maktu;
    else if (tur === 'kira') davaci = Math.max(n1, maktu); // md. 9/1: tavan yok
    else if (esas > 0) davaci = Math.min(Math.max(n1, maktu), esas);
    else davaci = 0;
    const davaliHam = tur === 'dava' && !sadece && red > 0 ? (x.maddi === 1 && x.kabul === 0 ? Math.min(maktu, red) : Math.min(Math.max(nRed, maktu), red)) : 0;
    const davali = x.maddi === 1 && x.kabul > 0 ? Math.min(davaliHam, davaci) : davaliHam;
    const carpan = tur === 'icra' ? (x.odeme === 1 ? x.odeme_kat : 1) : (x.erken === 1 ? x.erken_kat : 1);
    const ucret = r2(davaci * carpan);
    let uyg;
    if (tur === 'icra') uyg = x.tahliye_takibi === 1 ? 4 : (x.takip <= x.icra_esik ? (x.icra_maktu <= sinir ? 4 : 3) : 1);
    else if (sadece) uyg = 4;
    else if (n1 >= maktu) uyg = 1;
    else if (tur === 'kira' || maktu <= esas) uyg = 2;
    else uyg = 3;
    return { esas, nispi: n1, nispi_red: nRed, ucret, davali_ucret: r2(davali * carpan), ust_sinir: tur === 'icra' ? 0 : r2(ucret * x.ust_kat),
      uygulanan: uyg, dilimler: dokum };
  };
  return { tarifeAt, girdi, kod, hata };
};
